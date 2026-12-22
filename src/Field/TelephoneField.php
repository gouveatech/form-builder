<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * International or local telephone number written with digits, spaces, "+", "(", ")", "." and "-" (6 to 20
 * digits). Use Field::brazilianPhone() for numbers checked against Brazilian area codes.
 */
final class TelephoneField extends AbstractTextField
{
    public function type(): string
    {
        return 'telephone';
    }

    public function inputType(): string
    {
        return 'tel';
    }

    public function inputMode(): string
    {
        return 'tel';
    }

    protected function defaultMaxLength(): int
    {
        return 32;
    }

    protected function interpret(string $text): Normalized
    {
        $digits = (string) preg_replace('/[^0-9]/', '', $text);
        if (preg_match('/\A\+?[0-9 ().-]+\z/D', $text) !== 1 || strlen($digits) < 6 || strlen($digits) > 20) {
            return Normalized::invalid('invalid_phone', $this->displayable($text));
        }

        return Normalized::value($text, $this->displayable($text));
    }
}