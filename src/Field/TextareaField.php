<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/** Multi-line text; line endings become "\n". Default maximum: 5000 characters. */
final class TextareaField extends AbstractTextField
{
    private int $rows = 4;
    private bool $counter = false;

    public function type(): string
    {
        return 'textarea';
    }

    public function isMultiline(): bool
    {
        return true;
    }

    public function rows(int $rows): static
    {
        if ($rows < 2 || $rows > 50) {
            throw new InvalidDefinitionException('A textarea has 2 to 50 rows.');
        }
        $copy = clone $this;
        $copy->rows = $rows;

        return $copy;
    }

    /** Show a live "characters left" counter when JavaScript is available (the limit is enforced by the server). */
    public function withCounter(bool $counter = true): static
    {
        $copy = clone $this;
        $copy->counter = $counter;

        return $copy;
    }

    public function rowCount(): int
    {
        return $this->rows;
    }

    public function hasCounter(): bool
    {
        return $this->counter;
    }

    protected function defaultMaxLength(): int
    {
        return 5000;
    }
}