<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

use GouveaTech\FormBuilder\Text\Text;

/** Related controls grouped by <fieldset> and <legend> (an address, a period, a contact). */
final class Fieldset extends AbstractContainer
{
    private ?Text $hint = null;

    private function __construct(private readonly Text $legend, ElementInterface ...$elements)
    {
        parent::__construct(array_values($elements));
    }

    public static function legend(string|Text $legend, ElementInterface ...$elements): self
    {
        return new self(Text::from($legend), ...$elements);
    }

    public function hint(string|Text|null $hint): self
    {
        $copy = clone $this;
        $copy->hint = $hint === null ? null : Text::from($hint);

        return $copy;
    }

    public function legendText(): Text
    {
        return $this->legend;
    }

    public function hintText(): ?Text
    {
        return $this->hint;
    }
}