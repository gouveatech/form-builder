<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Colour as "#rrggbb", normalized to lowercase. */
final class ColorField extends AbstractTextField
{
    public function type(): string
    {
        return 'color';
    }

    public function inputType(): string
    {
        return 'color';
    }

    protected function defaultMaxLength(): int
    {
        return 7;
    }

    protected function interpret(string $text): Normalized
    {
        if (preg_match('/\A#[0-9a-fA-F]{6}\z/D', $text) !== 1) {
            return Normalized::invalid('invalid_color', $this->displayable($text));
        }
        $color = strtolower($text);

        return Normalized::value($color, $this->displayable($color));
    }
}