<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\BrazilianData\Phone;

/**
 * Brazilian landline or mobile number with area code (Anatel rules): value in E.164 ("+5519999998888"),
 * display "(19) 99999-8888". The number may not be in service: validation is structural.
 */
final class BrazilianPhoneField extends AbstractBrazilianField
{
    public function type(): string
    {
        return 'phone_br';
    }

    public function mask(): string
    {
        return 'phone-br';
    }

    public function inputType(): string
    {
        return 'tel';
    }

    public function inputMode(): string
    {
        return 'tel';
    }

    protected function check(string $text): array
    {
        $phone = Phone::tryParse($text);

        return $phone === null ? [null, null] : [$phone->e164(), $phone->formatted()];
    }

    protected function errorCode(): string
    {
        return 'invalid_phone';
    }
}