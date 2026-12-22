<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Http;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * The request data a form processor reads: method, query parameters, body parameters and uploaded files.
 *
 * Only the part matching the form transport is read (query for GET forms, body for the others), so a POST
 * form never takes values from the URL. Files are UploadedFile objects in the same tree as the body.
 */
final class Input
{
    /**
     * @param array<mixed> $query
     * @param array<mixed> $body
     * @param array<mixed> $files tree of UploadedFile
     */
    private function __construct(
        private readonly string $method,
        private readonly array $query,
        private readonly array $body,
        private readonly array $files,
        private readonly bool $pollution,
    ) {
    }

    /**
     * Build from PHP arrays (tests, frameworks with their own request objects).
     *
     * @param array<mixed> $query
     * @param array<mixed> $body
     * @param array<mixed> $files tree of UploadedFile (anything else is refused later as malformed input)
     */
    public static function fromArrays(string $method, array $query = [], array $body = [], array $files = []): self
    {
        return new self(strtoupper($method), $query, $body, $files, false);
    }

    /**
     * Build from the PHP superglobals. $_FILES is transposed into a tree and every file is checked with
     * is_uploaded_file(): a path that was not uploaded in this request becomes an upload error.
     */
    public static function fromGlobals(): self
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

        return new self(strtoupper($method), $_GET, $_POST, self::transposeSapiFiles($_FILES), false);
    }

    /**
     * Build from raw "application/x-www-form-urlencoded" strings with strict parsing: a scalar key sent twice
     * ("role=user&role=admin") or sent both as a scalar and an array is parameter pollution, and the processor
     * rejects the submission instead of silently keeping the last value as parse_str() does.
     */
    public static function fromUrlEncoded(string $method, string $queryString, string $body = ''): self
    {
        [$query, $pollutedQuery] = self::parseStrict($queryString);
        [$parsed, $pollutedBody] = self::parseStrict($body);

        return new self(strtoupper($method), $query, $parsed, [], $pollutedQuery || $pollutedBody);
    }

    /** Build from a PSR-7 request (psr/http-message, optional). A parsed body that is not an array is ignored. */
    public static function fromServerRequest(ServerRequestInterface $request): self
    {
        $body = $request->getParsedBody();

        return new self(
            strtoupper($request->getMethod()),
            $request->getQueryParams(),
            is_array($body) ? $body : [],
            self::convertPsrFiles($request->getUploadedFiles()),
            false,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    /** @return array<mixed> */
    public function query(): array
    {
        return $this->query;
    }

    /** @return array<mixed> */
    public function body(): array
    {
        return $this->body;
    }

    /** @return array<mixed> */
    public function files(): array
    {
        return $this->files;
    }

    /** True when strict parsing found repeated scalar keys. */
    public function hasParameterPollution(): bool
    {
        return $this->pollution;
    }

    /**
     * @param array<mixed> $files
     * @return array<mixed>
     */
    private static function transposeSapiFiles(array $files): array
    {
        $tree = [];
        foreach ($files as $name => $spec) {
            if (!is_array($spec) || !array_key_exists('error', $spec)) {
                continue;
            }
            $tree[$name] = self::transposeNode($spec['error'], $spec['tmp_name'] ?? null, $spec['name'] ?? null, $spec['type'] ?? null, 0);
        }

        return $tree;
    }

    private static function transposeNode(mixed $error, mixed $tmp, mixed $name, mixed $type, int $depth): mixed
    {
        if (is_array($error)) {
            if ($depth > 16) {
                return null;
            }
            $node = [];
            foreach ($error as $key => $child) {
                $node[$key] = self::transposeNode(
                    $child,
                    is_array($tmp) ? ($tmp[$key] ?? null) : null,
                    is_array($name) ? ($name[$key] ?? null) : null,
                    is_array($type) ? ($type[$key] ?? null) : null,
                    $depth + 1,
                );
            }

            return $node;
        }
        $code = is_int($error) ? $error : (is_string($error) && ctype_digit($error) ? (int) $error : UPLOAD_ERR_NO_FILE);
        $clientName = is_string($name) ? $name : '';
        if ($code !== UPLOAD_ERR_OK) {
            return UploadedFile::failed($code, $clientName);
        }

        return UploadedFile::fromSapi($code, is_string($tmp) ? $tmp : '', $clientName, is_string($type) ? $type : '');
    }

    /**
     * @param array<mixed> $files
     * @return array<mixed>
     */
    private static function convertPsrFiles(array $files, int $depth = 0): array
    {
        $tree = [];
        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFileInterface) {
                $tree[$key] = UploadedFile::fromPsr($file);
            } elseif (is_array($file) && $depth < 16) {
                $tree[$key] = self::convertPsrFiles($file, $depth + 1);
            }
        }

        return $tree;
    }

    /** @return array{0: array<mixed>, 1: bool} */
    private static function parseStrict(string $encoded): array
    {
        $data = [];
        $polluted = false;
        $seen = [];
        if ($encoded === '') {
            return [$data, false];
        }
        foreach (explode('&', $encoded) as $pair) {
            if ($pair === '') {
                continue;
            }
            $eq = strpos($pair, '=');
            $rawKey = urldecode($eq === false ? $pair : substr($pair, 0, $eq));
            $rawValue = $eq === false ? '' : urldecode(substr($pair, $eq + 1));
            if (preg_match('/\A([^\[\]]+)((?:\[[^\[\]]*\])*)\z/D', $rawKey, $match) !== 1) {
                $polluted = true;
                continue;
            }
            $segments = [$match[1]];
            if ($match[2] !== '') {
                preg_match_all('/\[([^\[\]]*)\]/', $match[2], $parts);
                $segments = [...$segments, ...$parts[1]];
            }
            if (in_array('', array_slice($segments, 0, -1), true)) {
                // "a[][b]" mixes appends and keys: ambiguous, refused.
                $polluted = true;
                continue;
            }
            $signature = implode("\0", $segments);
            if (end($segments) !== '' && isset($seen[$signature])) {
                $polluted = true;
                continue;
            }
            $seen[$signature] = true;
            if (!self::assign($data, $segments, $rawValue)) {
                $polluted = true;
            }
        }

        return [$data, $polluted];
    }

    /**
     * @param array<mixed> $data
     * @param list<string> $segments
     */
    private static function assign(array &$data, array $segments, string $value): bool
    {
        $node = &$data;
        $last = count($segments) - 1;
        foreach ($segments as $index => $segment) {
            if ($index === $last) {
                if ($segment === '') {
                    $node[] = $value;

                    return true;
                }
                if (array_key_exists($segment, $node)) {
                    return false;
                }
                $node[$segment] = $value;

                return true;
            }
            if (!array_key_exists($segment, $node)) {
                $node[$segment] = [];
            } elseif (!is_array($node[$segment])) {
                return false;
            }
            $node = &$node[$segment];
        }

        return false;
    }
}