<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Group of checkboxes inside a fieldset; at most 200 options. */
final class CheckboxGroupField extends AbstractMultiChoiceField
{
    private bool $inline = false;

    public function type(): string
    {
        return 'checkboxes';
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