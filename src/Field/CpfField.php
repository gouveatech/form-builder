<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\BrazilianData\Cpf;

/** CPF: value with the 11 digits, display "000.000.000-00". */
final class CpfField extends AbstractBrazilianField
{
    public function type(): string
    {
        return 'cpf';
    }

    public function mask(): string
    {
        return 'cpf';
    }

    protected function check(string $text): array
    {
        $cpf = Cpf::tryParse($text);

        return $cpf === null ? [null, null] : [$cpf->value(), $cpf->formatted()];
    }

    protected function errorCode(): string
    {
        return 'invalid_cpf';
    }
}