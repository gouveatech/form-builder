<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

/** One-line text. Default maximum: 255 characters. */
final class TextField extends AbstractTextField
{
    public function type(): string
    {
        return 'text';
    }
}