<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Decimal;
use GouveaTech\FormBuilder\Support\Strings;
use GouveaTech\FormBuilder\Text\Messages;

/**
 * Exact decimal number. The value is a canonical decimal string ("1234.5"); floats are never used. Typing more
 * decimals than the scale is an error, never a silent rounding.
 */
abstract class AbstractDecimalField extends AbstractField
{
    private int $scale;
    private ?string $min = null;
    private ?string $max = null;
    private bool $negative = true;
    private ?string $separator = null;

    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->scale = $this->defaultScale();
        $this->negative = $this->defaultNegative();
    }

    public function scale(int $decimals): static
    {
        if ($decimals < 0 || $decimals > Decimal::MAX_SCALE) {
            throw new InvalidDefinitionException(sprintf('The scale is between 0 and %d decimals.', Decimal::MAX_SCALE));
        }
        $copy = clone $this;
        $copy->scale = $decimals;

        return $copy;
    }

    /** Lower bound as a decimal string written with "." ("0.01"). */
    public function min(?string $min): static
    {
        $copy = clone $this;
        $copy->min = $min === null ? null : Decimal::bound($min, 'minimum');
        $copy->assertBounds();

        return $copy;
    }

    /** Upper bound as a decimal string written with "." ("99999.99"). */
    public function max(?string $max): static
    {
        $copy = clone $this;
        $copy->max = $max === null ? null : Decimal::bound($max, 'maximum');
        $copy->assertBounds();

        return $copy;
    }

    /** Refuse negative numbers. */
    public function unsigned(bool $unsigned = true): static
    {
        $copy = clone $this;
        $copy->negative = !$unsigned;

        return $copy;
    }

    /** Fix the decimal separator ("," or ".") instead of deriving it from the request locale. */
    public function decimalSeparator(string $separator): static
    {
        if ($separator !== ',' && $separator !== '.') {
            throw new InvalidDefinitionException('The decimal separator is "," or ".".');
        }
        $copy = clone $this;
        $copy->separator = $separator;

        return $copy;
    }

    public function scaleDigits(): int
    {
        return $this->scale;
    }

    public function minimum(): ?string
    {
        return $this->min;
    }

    public function maximum(): ?string
    {
        return $this->max;
    }

    public function allowsNegative(): bool
    {
        return $this->negative;
    }

    public function separatorFor(string $locale): string
    {
        return $this->separator ?? (Messages::isPortuguese($locale) ? ',' : '.');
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
        [$value, $decimals] = $this->parse($clean, $context->locale);
        if ($value === null) {
            return Normalized::invalid('invalid_number', $display);
        }
        if ($decimals > $this->scale && Decimal::scaleOf($value) > $this->scale) {
            return Normalized::invalid('too_many_decimals', $display, ['scale' => $this->scale]);
        }
        if (!$this->negative && Decimal::isNegative($value)) {
            return Normalized::invalid('negative_not_allowed', $display);
        }
        $separator = $this->separatorFor($context->locale);
        if ($this->min !== null && Decimal::compare($value, $this->min) < 0) {
            return Normalized::invalid('number_too_small', $display, ['min' => Decimal::format($this->min, Decimal::scaleOf($this->min), $separator)]);
        }
        if ($this->max !== null && Decimal::compare($value, $this->max) > 0) {
            return Normalized::invalid('number_too_large', $display, ['max' => Decimal::format($this->max, Decimal::scaleOf($this->max), $separator)]);
        }
        $extra = $this->check($value, $display);
        if ($extra !== null) {
            return $extra;
        }

        return Normalized::value($this->serverValue($value), $this->display($value, $separator));
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if (is_int($value)) {
            $value = (string) $value;
        }
        if (is_string($value) && ($canonical = Decimal::parsePlain($value)) !== null) {
            return $this->display($canonical, $this->separatorFor($locale));
        }

        return parent::displayValue($value, $locale);
    }

    /** @return array{0: ?string, 1: int} */
    protected function parse(string $text, string $locale): array
    {
        return Decimal::parseLocalized($text, $this->separatorFor($locale));
    }

    /** Extra field-specific check of an in-range value. */
    protected function check(string $value, string $display): ?Normalized
    {
        return null;
    }

    protected function serverValue(string $canonical): string
    {
        return $canonical;
    }

    protected function display(string $canonical, string $separator): string
    {
        return Decimal::format($canonical, Decimal::scaleOf($canonical), $separator);
    }

    protected function defaultScale(): int
    {
        return 2;
    }

    protected function defaultNegative(): bool
    {
        return true;
    }

    private function assertBounds(): void
    {
        if ($this->min !== null && $this->max !== null && Decimal::compare($this->min, $this->max) > 0) {
            throw new InvalidDefinitionException('The minimum cannot be greater than the maximum.');
        }
    }

    /**
     * Type rule given to the Validator, so that consumer rules such as min/max know what they measure.
     *
     * @return list<string>
     */
    protected function baseRules(): array
    {
        return ['numeric'];
    }
}
