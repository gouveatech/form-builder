<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/**
 * Hidden value. It is submitted by the browser and therefore controlled by the user like any other field:
 * validate it (rules(), validatorRules(Rules::in())) and never use it for authorization or to carry trusted data.
 */
final class HiddenField extends AbstractTextField
{
    public function type(): string
    {
        return 'hidden';
    }

    public function inputType(): string
    {
        return 'hidden';
    }

    protected function defaultMaxLength(): int
    {
        return 1000;
    }
}
