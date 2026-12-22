<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** Single checkbox. */
final class CheckboxField extends AbstractToggleField
{
    public function type(): string
    {
        return 'checkbox';
    }
}