<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\BrazilianData\Cep;

/** CEP: value with the 8 digits, display "00000-000". No address lookup is made. */
final class CepField extends AbstractBrazilianField
{
    public function type(): string
    {
        return 'cep';
    }

    public function mask(): string
    {
        return 'cep';
    }

    protected function defaultMaxLength(): int
    {
        return 16;
    }

    protected function check(string $text): array
    {
        $cep = Cep::tryParse($text);

        return $cep === null ? [null, null] : [$cep->value(), $cep->formatted()];
    }

    protected function errorCode(): string
    {
        return 'invalid_cep';
    }
}