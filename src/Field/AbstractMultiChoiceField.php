<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\Validator\Rule;

/**
 * Several choices among options ("name[]"). Repeated values are refused (parameter pollution), as are values
 * that are not enabled options. The value is the list of chosen values in the order of the options.
 */
abstract class AbstractMultiChoiceField extends AbstractChoiceField
{
    private int $minSelected = 0;
    private ?int $maxSelected = null;

    public function shape(): InputShape
    {
        return InputShape::List;
    }

    public function minSelected(int $min): static
    {
        if ($min < 0 || $min > count($this->choices()) || ($this->maxSelected !== null && $min > $this->maxSelected)) {
            throw new InvalidDefinitionException('minSelected must be between 0 and the number of options, and not above maxSelected.');
        }
        $copy = clone $this;
        $copy->minSelected = $min;

        return $copy;
    }

    public function maxSelected(?int $max): static
    {
        if ($max !== null && ($max < 1 || $max < $this->minSelected)) {
            throw new InvalidDefinitionException('maxSelected must be positive and not below minSelected.');
        }
        $copy = clone $this;
        $copy->maxSelected = $max;

        return $copy;
    }

    public function minimumSelected(): int
    {
        return $this->minSelected;
    }

    public function maximumSelected(): int
    {
        return $this->maxSelected ?? count($this->choices());
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        // Nothing chosen is "empty" (refused by required()); minSelected applies once something is chosen.
        if ($raw === null || $raw === []) {
            return Normalized::empty([]);
        }
        if (!is_array($raw) || !array_is_list($raw)) {
            return self::typeError();
        }
        $chosen = [];
        foreach ($raw as $value) {
            if (!is_string($value)) {
                return self::typeError();
            }
            if ($value === '') {
                continue;
            }
            if (isset($chosen[$value])) {
                return Normalized::invalid('duplicate_value', $this->known($raw));
            }
            if (!$this->hasEnabledOption($value)) {
                return Normalized::invalid('invalid_option', $this->known($raw));
            }
            $chosen[$value] = true;
        }
        $ordered = [];
        foreach ($this->choices() as $option) {
            if (isset($chosen[$option->value])) {
                $ordered[] = $option->value;
            }
        }
        if ($ordered === []) {
            return Normalized::empty([]);
        }
        if (count($ordered) > $this->maximumSelected()) {
            return Normalized::invalid('too_many_selected', $ordered, ['max' => $this->maximumSelected()]);
        }
        if (count($ordered) < $this->minSelected) {
            return Normalized::invalid('too_few_selected', $ordered, ['min' => $this->minSelected]);
        }

        return Normalized::value($ordered, $ordered);
    }

    /** @return list<string|Rule|object> */
    protected function baseRules(): array
    {
        return ['array:list'];
    }

    /**
     * The submitted values that are real options, to redisplay without echoing forged values.
     *
     * @param list<mixed> $raw
     * @return list<string>
     */
    private function known(array $raw): array
    {
        $known = [];
        foreach ($this->choices() as $option) {
            if (in_array($option->value, $raw, true) && !$option->disabled) {
                $known[] = $option->value;
            }
        }

        return $known;
    }
}