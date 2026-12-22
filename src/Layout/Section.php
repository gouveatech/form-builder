<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Layout;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Text\Text;

/** A titled part of a long form, rendered as <section> with a heading (level 2 to 6, default 2). */
final class Section extends AbstractContainer
{
    private ?Text $description = null;
    private int $headingLevel = 2;

    private function __construct(private readonly Text $title, ElementInterface ...$elements)
    {
        parent::__construct(array_values($elements));
    }

    public static function titled(string|Text $title, ElementInterface ...$elements): self
    {
        return new self(Text::from($title), ...$elements);
    }

    public function description(string|Text|null $description): self
    {
        $copy = clone $this;
        $copy->description = $description === null ? null : Text::from($description);

        return $copy;
    }

    public function headingLevel(int $level): self
    {
        if ($level < 2 || $level > 6) {
            throw new InvalidDefinitionException('Section headings use levels 2 to 6.');
        }
        $copy = clone $this;
        $copy->headingLevel = $level;

        return $copy;
    }

    public function title(): Text
    {
        return $this->title;
    }

    public function descriptionText(): ?Text
    {
        return $this->description;
    }

    public function level(): int
    {
        return $this->headingLevel;
    }
}