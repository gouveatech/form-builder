<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Group of radio buttons inside a fieldset; at most 200 options. */
final class RadioGroupField extends AbstractSingleChoiceField
{
    private bool $inline = false;

    public function type(): string
    {
        return 'radio';
    }

    public function inline(bool $inline = true): static
    {
        $copy = clone $this;
        $copy->inline = $inline;

        return $copy;
    }

    public function isInline(): bool
    {
        return $this->inline;
    }

    protected function maxOptions(): int
    {
        return 200;
    }
}