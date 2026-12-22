<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Strings;

/**
 * Date, time or date-time in the ISO formats sent by native controls ("2026-12-22", "14:30", "2026-12-22T14:30").
 * The value is the canonical ISO string, which also orders correctly as text; ValidatedData::date() returns a
 * DateTimeImmutable. Locale display formats are left to the browser control.
 */
abstract class AbstractTemporalField extends AbstractField
{
    private ?string $min = null;
    private ?string $max = null;

    public function min(?string $min): static
    {
        $copy = clone $this;
        $copy->min = $min === null ? null : $this->bound($min);
        $copy->assertBounds();

        return $copy;
    }

    public function max(?string $max): static
    {
        $copy = clone $this;
        $copy->max = $max === null ? null : $this->bound($max);
        $copy->assertBounds();

        return $copy;
    }

    public function minimum(): ?string
    {
        return $this->min;
    }

    public function maximum(): ?string
    {
        return $this->max;
    }

    /** HTML input type of the control. */
    abstract public function inputType(): string;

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
        $value = $this->parse($clean);
        if ($value === null) {
            return Normalized::invalid($this->errorCode(), $display);
        }
        if ($this->min !== null && strcmp($value, $this->min) < 0) {
            return Normalized::invalid('date_too_early', $display, ['min' => $this->min]);
        }
        if ($this->max !== null && strcmp($value, $this->max) > 0) {
            return Normalized::invalid('date_too_late', $display, ['max' => $this->max]);
        }

        return Normalized::value($value, $value);
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if ($value instanceof \DateTimeInterface) {
            return $this->fromDateTime($value);
        }

        return parent::displayValue($value, $locale);
    }

    /** Canonical value of a well-formed, existing date/time, or null. */
    abstract protected function parse(string $text): ?string;

    abstract protected function errorCode(): string;

    abstract protected function fromDateTime(\DateTimeInterface $value): string;

    protected static function validDate(string $year, string $month, string $day): bool
    {
        return (int) $year >= 1 && checkdate((int) $month, (int) $day, (int) $year);
    }

    protected static function validTime(string $hour, string $minute, ?string $second): bool
    {
        return (int) $hour <= 23 && (int) $minute <= 59 && ($second === null || $second === '' || (int) $second <= 59);
    }

    private function bound(string $value): string
    {
        $parsed = $this->parse($value);
        if ($parsed === null) {
            throw new InvalidDefinitionException('The bound "' . preg_replace('/[^0-9:T-]/', '', $value) . '" is not a valid ' . $this->type() . '.');
        }

        return $parsed;
    }

    private function assertBounds(): void
    {
        if ($this->min !== null && $this->max !== null && strcmp($this->min, $this->max) > 0) {
            throw new InvalidDefinitionException('The minimum cannot be after the maximum.');
        }
    }

    /**
     * Type rule given to the Validator, so that consumer rules such as min/max know what they measure.
     *
     * @return list<string>
     */
    protected function baseRules(): array
    {
        return ['string'];
    }
}
