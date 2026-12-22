<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Layout container without a data level of its own: its fields belong to the enclosing form level (or
 * repeater item). Each container renders a nested 12-column grid.
 */
abstract class AbstractContainer implements ElementInterface
{
    /** @var list<ElementInterface> */
    private array $elements = [];
    private int $span = 12;

    /** @param list<ElementInterface> $elements */
    protected function __construct(array $elements)
    {
        $this->elements = $elements;
    }

    /** @return list<ElementInterface> */
    final public function elements(): array
    {
        return $this->elements;
    }

    final public function add(ElementInterface ...$elements): static
    {
        $copy = clone $this;
        $copy->elements = [...$this->elements, ...array_values($elements)];

        return $copy;
    }

    final public function columns(int $span): static
    {
        if ($span < 1 || $span > 12) {
            throw new InvalidDefinitionException('A layout element spans 1 to 12 columns.');
        }
        $copy = clone $this;
        $copy->span = $span;

        return $copy;
    }

    final public function span(): int
    {
        return $this->span;
    }
}