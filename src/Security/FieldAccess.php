<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Security;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/** Simple FieldAccessInterface: everything allowed except the listed hidden and read-only patterns. */
final class FieldAccess implements FieldAccessInterface
{
    /**
     * @param array<string, true> $hidden
     * @param array<string, true> $readOnly
     */
    private function __construct(private readonly array $hidden, private readonly array $readOnly)
    {
    }

    public static function allowAll(): self
    {
        return new self([], []);
    }

    /** These patterns (fields or repeaters) are neither rendered nor accepted. */
    public function hide(string ...$patterns): self
    {
        return new self($this->hidden + self::set($patterns), $this->readOnly);
    }

    /** These patterns are rendered read-only and their submitted values are ignored. */
    public function readOnly(string ...$patterns): self
    {
        return new self($this->hidden, $this->readOnly + self::set($patterns));
    }

    public function canView(string $pattern): bool
    {
        return !self::covered($this->hidden, $pattern);
    }

    public function canEdit(string $pattern): bool
    {
        return $this->canView($pattern) && !self::covered($this->readOnly, $pattern);
    }

    /** @param array<string, true> $set */
    private static function covered(array $set, string $pattern): bool
    {
        // A rule on a repeater ("contatos") also covers its children ("contatos.*.email").
        $prefix = $pattern;
        while (true) {
            if (isset($set[$prefix])) {
                return true;
            }
            $cut = strrpos($prefix, '.');
            if ($cut === false) {
                return false;
            }
            $prefix = substr($prefix, 0, $cut);
        }
    }

    /**
     * @param array<string> $patterns
     * @return array<string, true>
     */
    private static function set(array $patterns): array
    {
        $set = [];
        foreach ($patterns as $pattern) {
            if (preg_match('/\A[a-z][a-z0-9_]{0,63}(?:\.(?:\*|[a-z][a-z0-9_]{0,63}))*\z/D', $pattern) !== 1) {
                throw new InvalidDefinitionException('Field access patterns look like "nome" or "contatos.*.email".');
            }
            $set[$pattern] = true;
        }

        return $set;
    }
}