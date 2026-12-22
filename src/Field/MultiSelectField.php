<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/** List box allowing several choices (<select multiple>). */
final class MultiSelectField extends AbstractMultiChoiceField
{
    private int $size = 6;

    public function type(): string
    {
        return 'multiselect';
    }

    /** Visible rows of the list box. */
    public function size(int $rows): static
    {
        if ($rows < 2 || $rows > 30) {
            throw new InvalidDefinitionException('A multi-select shows 2 to 30 rows.');
        }
        $copy = clone $this;
        $copy->size = $rows;

        return $copy;
    }

    public function visibleRows(): int
    {
        return $this->size;
    }
}