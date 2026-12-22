<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Strings;

/**
 * Whole number between optional bounds. Accepts an optional sign and leading zeros ("007"); refuses grouping,
 * decimals and exponents. The value is a PHP int (at most 18 digits).
 */
class IntegerField extends AbstractField
{
    private ?int $min = null;
    private ?int $max = null;

    public function type(): string
    {
        return 'integer';
    }

    public function min(?int $min): static
    {
        if ($min !== null && $this->max !== null && $min > $this->max) {
            throw new InvalidDefinitionException('The minimum cannot be greater than the maximum.');
        }
        $copy = clone $this;
        $copy->min = $min;

        return $copy;
    }

    public function max(?int $max): static
    {
        if ($max !== null && $this->min !== null && $max < $this->min) {
            throw new InvalidDefinitionException('The maximum cannot be lower than the minimum.');
        }
        $copy = clone $this;
        $copy->max = $max;

        return $copy;
    }

    public function minimum(): ?int
    {
        return $this->min;
    }

    public function maximum(): ?int
    {
        return $this->max;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null) {
            return Normalized::empty();
        }
        if (!is_string($raw)) {
            return self::typeError();
        }
        [$clean, $error] = Strings::clean($raw);
        $display = Strings::truncate($clean, 40);
        if ($error !== null) {
            return Normalized::invalid($error, $display);
        }
        if ($clean === '') {
            return Normalized::empty('');
        }
        if (preg_match('/\A([+-]?)0*([0-9]{1,18})\z/D', $clean, $match) !== 1) {
            return Normalized::invalid('invalid_integer', $display);
        }
        $value = (int) ($match[1] === '-' ? '-' . $match[2] : $match[2]);

        return $this->checkRange($value, $display);
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        return is_int($value) ? (string) $value : parent::displayValue($value, $locale);
    }

    protected function checkRange(int $value, string $display): Normalized
    {
        if ($this->min !== null && $value < $this->min) {
            return Normalized::invalid('number_too_small', $display, ['min' => $this->min]);
        }
        if ($this->max !== null && $value > $this->max) {
            return Normalized::invalid('number_too_large', $display, ['max' => $this->max]);
        }

        return Normalized::value($value, (string) $value);
    }

    /**
     * Type rule given to the Validator, so that consumer rules such as min/max know what they measure.
     *
     * @return list<string>
     */
    protected function baseRules(): array
    {
        return ['integer'];
    }
}
