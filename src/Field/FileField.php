<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Http\UploadedFile;

/** One file. */
final class FileField extends AbstractFileField
{
    public function type(): string
    {
        return 'file';
    }

    public function shape(): InputShape
    {
        return InputShape::File;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null) {
            return Normalized::empty();
        }
        if (!$raw instanceof UploadedFile) {
            return self::typeError();
        }

        return $this->check($raw);
    }
}