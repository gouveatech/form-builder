<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\BrazilianData\Cnpj;

/**
 * CNPJ, numeric or alphanumeric (IN RFB 2.229/2024): value with the 14 uppercase characters, display
 * "00.000.000/0000-00". Lowercase letters are accepted and uppercased.
 */
final class CnpjField extends AbstractBrazilianField
{
    public function type(): string
    {
        return 'cnpj';
    }

    public function mask(): string
    {
        return 'cnpj';
    }

    public function inputMode(): ?string
    {
        return null;
    }

    protected function check(string $text): array
    {
        $cnpj = Cnpj::tryParse($text, true);

        return $cnpj === null ? [null, null] : [$cnpj->value(), $cnpj->formatted()];
    }

    protected function errorCode(): string
    {
        return 'invalid_cnpj';
    }
}