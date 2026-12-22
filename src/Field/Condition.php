<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Names;

/**
 * Declarative visibility of a field, evaluated on the server against the normalized value of a sibling field
 * (same form level or same repeater item). JavaScript only mirrors it for usability.
 *
 * A field whose condition is false is ignored by the processor: it is neither validated nor returned, whatever
 * the request contains. There is no callback form: configuration can never execute code.
 */
final class Condition
{
    public const EQUALS = 'equals';
    public const CHECKED = 'checked';
    public const FILLED = 'filled';

    /** @param list<string> $values */
    private function __construct(
        public readonly string $field,
        public readonly string $operator,
        public readonly array $values,
    ) {
        Names::assertField($field);
    }

    /** The sibling equals one of the values (a multi-value sibling contains one of them). */
    public static function equals(string $field, string ...$values): self
    {
        if ($values === [] || count($values) > 50) {
            throw new InvalidDefinitionException('A condition compares with 1 to 50 values.');
        }
        foreach ($values as $value) {
            if ($value === '' || strlen($value) > 200 || preg_match('/\A[^\x00-\x1f\x7f|]+\z/u', $value) !== 1) {
                throw new InvalidDefinitionException('Condition values are non-empty texts of at most 200 bytes, without "|" or control characters.');
            }
        }

        return new self($field, self::EQUALS, array_values(array_unique($values)));
    }

    /** The sibling checkbox or switch is checked. */
    public static function checked(string $field): self
    {
        return new self($field, self::CHECKED, []);
    }

    /** The sibling has any non-empty value. */
    public static function filled(string $field): self
    {
        return new self($field, self::FILLED, []);
    }

    /** @param mixed $value the normalized value of the sibling, or null when it is empty or invalid */
    public function matches(mixed $value): bool
    {
        return match ($this->operator) {
            self::CHECKED => $value === true,
            self::FILLED => $value !== null && $value !== '' && $value !== [] && $value !== false,
            default => $this->equalsAny($value),
        };
    }

    private function equalsAny(mixed $value): bool
    {
        $candidates = is_array($value) ? $value : [$value];
        foreach ($candidates as $candidate) {
            if ((is_string($candidate) || is_int($candidate)) && in_array((string) $candidate, $this->values, true)) {
                return true;
            }
            if ($candidate === true && in_array('1', $this->values, true)) {
                return true;
            }
        }

        return false;
    }
}
