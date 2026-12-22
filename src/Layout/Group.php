<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

/** Fields kept together in a nested grid row, without semantics of their own. */
final class Group extends AbstractContainer
{
    public static function of(ElementInterface ...$elements): self
    {
        return new self(array_values($elements));
    }
}