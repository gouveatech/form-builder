<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\Text;

/**
 * A repeatable group of fields ("contatos[0][email]", "contatos[1][email]"...), with explicit bounds: the
 * maximum is mandatory and capped by Limits::maxRepeaterItems; nesting is capped by Limits::maxRepeaterDepth.
 *
 * Items are added and removed without JavaScript by submit buttons handled by the processor (the result is an
 * Action, never a validated submission); JavaScript only does the same in the page.
 */
final class Repeater implements ElementInterface
{
    /** @var list<ElementInterface> */
    private array $elements;
    private int $min = 0;
    private int $initialItems = 1;
    private int $span = 12;
    private Text $itemLabel;
    private ?Text $addLabel = null;
    private ?Text $removeLabel = null;

    private function __construct(
        private readonly string $name,
        private readonly Text $label,
        private readonly int $max,
        ElementInterface ...$elements,
    ) {
        Names::assertField($name);
        if ($max < 1 || $max > \GouveaTech\FormBuilder\Definition\Limits::ABSOLUTE_MAX_REPEATER_ITEMS) {
            throw new InvalidDefinitionException('A repeater needs an explicit maximum between 1 and 200 items.');
        }
        if ($elements === []) {
            throw new InvalidDefinitionException('A repeater needs at least one field.');
        }
        $this->elements = array_values($elements);
        $this->itemLabel = Text::key('fb.ui.item_label', [], 'Item :number');
        $this->initialItems = min(1, $max);
    }

    /** A repeater named $name, labelled $label, with at most $max items of the given elements. */
    public static function of(string $name, string|Text $label, int $max, ElementInterface ...$elements): self
    {
        return new self($name, Text::from($label), $max, ...$elements);
    }

    public function min(int $min): self
    {
        if ($min < 0 || $min > $this->max) {
            throw new InvalidDefinitionException('The repeater minimum must be between 0 and its maximum.');
        }
        $copy = clone $this;
        $copy->min = $min;
        $copy->initialItems = max($copy->initialItems, $min);

        return $copy;
    }

    /** Items shown when the form is first displayed without data (between min and max). */
    public function initialItems(int $items): self
    {
        if ($items < $this->min || $items > $this->max) {
            throw new InvalidDefinitionException('The initial item count must be between the repeater minimum and maximum.');
        }
        $copy = clone $this;
        $copy->initialItems = $items;

        return $copy;
    }

    /** Label of each item; ":number" is replaced by the item position (1, 2...). */
    public function itemLabel(string|Text $label): self
    {
        $copy = clone $this;
        $copy->itemLabel = Text::from($label);

        return $copy;
    }

    public function buttonLabels(string|Text $add, string|Text $remove): self
    {
        $copy = clone $this;
        $copy->addLabel = Text::from($add);
        $copy->removeLabel = Text::from($remove);

        return $copy;
    }

    public function columns(int $span): self
    {
        if ($span < 1 || $span > 12) {
            throw new InvalidDefinitionException('A layout element spans 1 to 12 columns.');
        }
        $copy = clone $this;
        $copy->span = $span;

        return $copy;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function label(): Text
    {
        return $this->label;
    }

    /** @return list<ElementInterface> */
    public function elements(): array
    {
        return $this->elements;
    }

    public function minimum(): int
    {
        return $this->min;
    }

    public function maximum(): int
    {
        return $this->max;
    }

    public function initialItemCount(): int
    {
        return $this->initialItems;
    }

    public function itemLabelText(): Text
    {
        return $this->itemLabel;
    }

    public function addLabelText(): ?Text
    {
        return $this->addLabel;
    }

    public function removeLabelText(): ?Text
    {
        return $this->removeLabel;
    }

    public function span(): int
    {
        return $this->span;
    }
}