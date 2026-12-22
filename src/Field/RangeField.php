<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Slider over whole numbers. The submitted value must be within [min, max] and a multiple of the step counted
 * from the minimum: a slider cannot send anything else, so any other value is a forged request.
 */
final class RangeField extends IntegerField
{
    private int $step = 1;

    public function type(): string
    {
        return 'range';
    }

    public function step(int $step): static
    {
        if ($step < 1) {
            throw new InvalidDefinitionException('The step of a range is a positive integer.');
        }
        $copy = clone $this;
        $copy->step = $step;

        return $copy;
    }

    public function stepSize(): int
    {
        return $this->step;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        $min = $this->minimum();
        $max = $this->maximum();
        if ($min === null || $max === null) {
            throw new InvalidDefinitionException('A range field needs min() and max().');
        }
        $normalized = parent::normalize($raw, $context);
        if ($normalized->isValid() && is_int($normalized->value) && ($normalized->value - $min) % $this->step !== 0) {
            return Normalized::invalid('number_step', $normalized->display, ['step' => $this->step]);
        }

        return $normalized;
    }
}