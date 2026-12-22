<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Config;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Text\Text;

/**
 * Strict reader of one configuration node: every key must be read, unknown keys are refused, values must have
 * the expected scalar type. Objects, closures and callables are never accepted.
 */
final class ConfigReader
{
    /** @var array<string, true> */
    private array $read = [];

    /** @param array<mixed> $node */
    public function __construct(private readonly array $node, private readonly string $where)
    {
        foreach (array_keys($node) as $key) {
            if (!is_string($key)) {
                throw new InvalidDefinitionException($where . ': configuration keys must be strings.');
            }
        }
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->node);
    }

    public function string(string $key, ?string $default = null): ?string
    {
        $this->read[$key] = true;
        $value = $this->node[$key] ?? $default;
        if ($value !== null && !is_string($value)) {
            throw $this->error($key, 'a string');
        }

        return $value;
    }

    public function requiredString(string $key): string
    {
        $value = $this->string($key);
        if ($value === null) {
            throw new InvalidDefinitionException($this->where . ': "' . $key . '" is required.');
        }

        return $value;
    }

    public function int(string $key, ?int $default = null): ?int
    {
        $this->read[$key] = true;
        $value = $this->node[$key] ?? $default;
        if ($value !== null && !is_int($value)) {
            throw $this->error($key, 'an integer');
        }

        return $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $this->read[$key] = true;
        $value = $this->node[$key] ?? $default;
        if (!is_bool($value)) {
            throw $this->error($key, 'a boolean');
        }

        return $value;
    }

    /** @return array<mixed>|null */
    public function array(string $key): ?array
    {
        $this->read[$key] = true;
        $value = $this->node[$key] ?? null;
        if ($value !== null && !is_array($value)) {
            throw $this->error($key, 'an array');
        }
        if ($value !== null) {
            self::assertData($value, $this->where . '.' . $key, 0);
        }

        return $value;
    }

    /** @return list<string> */
    public function strings(string $key): array
    {
        $value = $this->array($key) ?? [];
        $list = [];
        foreach ($value as $item) {
            if (!is_string($item)) {
                throw $this->error($key, 'a list of strings');
            }
            $list[] = $item;
        }

        return $list;
    }

    /** A literal text, or ["key" => "app.label", "fallback" => "...", "parameters" => [...]] for translations. */
    public function text(string $key): ?Text
    {
        $this->read[$key] = true;
        $value = $this->node[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            return Text::of($value);
        }
        if (is_array($value)) {
            $reader = new self($value, $this->where . '.' . $key);
            $text = Text::key($reader->requiredString('key'), $reader->array('parameters') ?? [], $reader->string('fallback'));
            $reader->finish();

            return $text;
        }
        throw $this->error($key, 'a text or a translation key');
    }

    /** Mark a key as handled elsewhere. */
    public function take(string $key): mixed
    {
        $this->read[$key] = true;

        return $this->node[$key] ?? null;
    }

    public function where(): string
    {
        return $this->where;
    }

    /** Refuse any key that was not read. */
    public function finish(): void
    {
        foreach (array_keys($this->node) as $key) {
            if (!isset($this->read[$key])) {
                throw new InvalidDefinitionException($this->where . ': unknown key "' . self::describe((string) $key) . '".');
            }
        }
    }

    private function error(string $key, string $expected): InvalidDefinitionException
    {
        return new InvalidDefinitionException($this->where . ': "' . $key . '" must be ' . $expected . '.');
    }

    /** Only plain data: strings, integers, booleans, null and arrays of them, at most 8 levels deep. */
    private static function assertData(mixed $value, string $where, int $depth): void
    {
        if ($depth > 8) {
            throw new InvalidDefinitionException($where . ': the configuration is nested too deeply.');
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                self::assertData($item, $where, $depth + 1);
            }

            return;
        }
        if ($value !== null && !is_string($value) && !is_int($value) && !is_bool($value)) {
            throw new InvalidDefinitionException($where . ': configuration values are plain data (no objects, closures or floats).');
        }
    }

    private static function describe(string $key): string
    {
        return preg_match('/\A[A-Za-z0-9_.-]{1,64}\z/D', $key) === 1 ? $key : '(invalid key)';
    }
}