<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Yes/no control. The value is a bool: true only when the submitted value is exactly the control value. Any other
 * submitted text is a forged request ("invalid_option"). required() means the box must be checked ("accepted").
 */
abstract class AbstractToggleField extends AbstractField
{
    private string $value = '1';

    /** Value sent by the browser when checked (default "1"). */
    public function checkedValue(string $value): static
    {
        if ($value === '' || strlen($value) > 100 || preg_match('/\A[\x21-\x7e]+\z/D', $value) !== 1) {
            throw new InvalidDefinitionException('The checked value is 1-100 visible ASCII characters.');
        }
        $copy = clone $this;
        $copy->value = $value;

        return $copy;
    }

    public function valueWhenChecked(): string
    {
        return $this->value;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null) {
            return Normalized::value(false, false);
        }
        if (!is_string($raw)) {
            return self::typeError();
        }
        if ($raw !== $this->value) {
            return Normalized::invalid('invalid_option', false);
        }

        return Normalized::value(true, true);
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if (is_bool($value) || $value === null) {
            return $value === true;
        }
        if ($value === $this->value || $value === 1) {
            return true;
        }
        if ($value === 0 || $value === '' || $value === '0') {
            return false;
        }

        return parent::displayValue($value, $locale);
    }

    /**
     * Type rule given to the Validator, so that consumer rules such as min/max know what they measure.
     *
     * @return list<string>
     */
    protected function baseRules(): array
    {
        return ['boolean'];
    }
}
