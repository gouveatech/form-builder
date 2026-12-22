<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Decimal;

/**
 * Native number control (<input type="number">): the browser always sends "." as the decimal separator, so only
 * plain numbers are accepted. The step is enforced by the server, counted from the minimum (or zero).
 */
final class NumberField extends AbstractDecimalField
{
    private ?string $step = null;

    public function type(): string
    {
        return 'number';
    }

    public function step(?string $step): static
    {
        if ($step !== null) {
            $step = Decimal::bound($step, 'step');
            if (Decimal::compare($step, '0') <= 0) {
                throw new InvalidDefinitionException('The step must be positive.');
            }
        }
        $copy = clone $this;
        $copy->step = $step;

        return $copy;
    }

    public function stepValue(): ?string
    {
        return $this->step;
    }

    public function separatorFor(string $locale): string
    {
        return '.';
    }

    /** @return array{0: ?string, 1: int} */
    protected function parse(string $text, string $locale): array
    {
        $value = Decimal::parsePlain(ltrim($text, '+'));
        $dot = strpos($text, '.');

        return [$value, $dot === false ? 0 : strlen($text) - $dot - 1];
    }

    protected function check(string $value, string $display): ?Normalized
    {
        if ($this->step !== null && !Decimal::isMultiple($value, $this->minimum() ?? '0', $this->step)) {
            return Normalized::invalid('number_step', $display, ['step' => $this->step]);
        }

        return null;
    }

    protected function display(string $canonical, string $separator): string
    {
        return $canonical;
    }

    /** Native number controls accept any number of decimals; step() narrows them. */
    protected function defaultScale(): int
    {
        return Decimal::MAX_SCALE;
    }
}