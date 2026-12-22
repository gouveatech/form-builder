<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Absolute http or https URL, checked by the gouveatech/validator "url" rule. The value is never used as a link. */
final class UrlField extends AbstractTextField
{
    public function type(): string
    {
        return 'url';
    }

    public function inputType(): string
    {
        return 'url';
    }

    public function inputMode(): string
    {
        return 'url';
    }

    protected function defaultMaxLength(): int
    {
        return 2048;
    }

    /** @return list<string> */
    protected function baseRules(): array
    {
        return ['url'];
    }
}