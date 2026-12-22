<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** E-mail address, checked by the gouveatech/validator "email" rule (no IP literals, no quoted local parts). */
final class EmailField extends AbstractTextField
{
    public function type(): string
    {
        return 'email';
    }

    public function inputType(): string
    {
        return 'email';
    }

    public function inputMode(): string
    {
        return 'email';
    }

    protected function defaultMaxLength(): int
    {
        return 254;
    }

    /** @return list<string> */
    protected function baseRules(): array
    {
        return ['email'];
    }
}