<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Upload;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * A file type a file field accepts, recognised from the content ("magic bytes") and never from the client media
 * type. The client file extension must also belong to the type, so a renamed file is refused too.
 *
 * SVG and HTML are deliberately not offered: they can carry scripts when served back.
 */
final class FileType
{
    /**
     * @param list<string> $extensions
     * @param list<array{0: int, 1: string}> $signatures offset and bytes, all must match
     */
    private function __construct(
        public readonly string $id,
        public readonly string $mediaType,
        public readonly array $extensions,
        private readonly array $signatures,
        private readonly bool $text,
    ) {
    }

    public static function pdf(): self
    {
        return new self('pdf', 'application/pdf', ['pdf'], [[0, '%PDF-']], false);
    }

    public static function png(): self
    {
        return new self('png', 'image/png', ['png'], [[0, "\x89PNG\r\n\x1a\n"]], false);
    }

    public static function jpeg(): self
    {
        return new self('jpeg', 'image/jpeg', ['jpg', 'jpeg'], [[0, "\xFF\xD8\xFF"]], false);
    }

    public static function gif(): self
    {
        return new self('gif', 'image/gif', ['gif'], [[0, 'GIF8']], false);
    }

    public static function webp(): self
    {
        return new self('webp', 'image/webp', ['webp'], [[0, 'RIFF'], [8, 'WEBP']], false);
    }

    /** UTF-8 plain text without NUL bytes or binary control characters. */
    public static function text(): self
    {
        return new self('text', 'text/plain', ['txt'], [], true);
    }

    /** Comma-separated values: UTF-8 text with the .csv extension. */
    public static function csv(): self
    {
        return new self('csv', 'text/csv', ['csv'], [], true);
    }

    /**
     * A binary type recognised by fixed bytes at offsets, e.g. custom('zip', 'application/zip', ['zip'], [0 => "PK\x03\x04"]).
     *
     * @param list<string> $extensions
     * @param array<int, string> $signature offset => bytes
     */
    public static function custom(string $id, string $mediaType, array $extensions, array $signature): self
    {
        if (preg_match('/\A[a-z][a-z0-9-]{0,31}\z/D', $id) !== 1 || preg_match('/\A[a-z0-9.+-]+\/[a-z0-9.+-]+\z/D', $mediaType) !== 1) {
            throw new InvalidDefinitionException('A file type has a lowercase id and a media type.');
        }
        if ($extensions === [] || $signature === []) {
            throw new InvalidDefinitionException('A custom file type needs extensions and a content signature.');
        }
        foreach ($extensions as $extension) {
            if (preg_match('/\A[a-z0-9]{1,10}\z/D', $extension) !== 1) {
                throw new InvalidDefinitionException('Extensions are 1-10 lowercase letters or digits, without the dot.');
            }
        }
        $signatures = [];
        foreach ($signature as $offset => $bytes) {
            if ($offset < 0 || $offset > 4096 || $bytes === '' || strlen($bytes) > 64) {
                throw new InvalidDefinitionException('Signatures are 1-64 bytes within the first 4 KiB.');
            }
            $signatures[] = [$offset, $bytes];
        }

        return new self($id, $mediaType, $extensions, $signatures, false);
    }

    public function isText(): bool
    {
        return $this->text;
    }

    /** True when the start of the content has this type's signature (or, for text types, is clean UTF-8 text). */
    public function matches(string $head): bool
    {
        if ($this->text) {
            return self::looksLikeText($head);
        }
        foreach ($this->signatures as [$offset, $bytes]) {
            if (substr($head, $offset, strlen($bytes)) !== $bytes) {
                return false;
            }
        }

        return true;
    }

    /** Value for the accept attribute: extensions and media type. */
    public function acceptTokens(): string
    {
        return implode(',', array_map(static fn (string $extension): string => '.' . $extension, $this->extensions)) . ',' . $this->mediaType;
    }

    private static function looksLikeText(string $head): bool
    {
        if ($head === '' || str_contains($head, "\0")) {
            return false;
        }
        // A multi-byte character may be cut at the end of the sample: drop an incomplete trailing sequence.
        $trimmed = (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*\z/', '', $head);
        if ($trimmed !== '' && preg_match('//u', $trimmed) !== 1) {
            return false;
        }
        if (str_starts_with($trimmed, "\xEF\xBB\xBF")) {
            $trimmed = substr($trimmed, 3);
        }

        return preg_match('/[\x00-\x08\x0b\x0e-\x1f\x7f]/', $trimmed) !== 1;
    }
}
