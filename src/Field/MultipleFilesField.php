<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Http\UploadedFile;

/** Several files in one control ("name[]" with multiple); at most UploadRules::maxFiles(). */
final class MultipleFilesField extends AbstractFileField
{
    public function type(): string
    {
        return 'files';
    }

    public function shape(): InputShape
    {
        return InputShape::Files;
    }

    public function normalize(mixed $raw, NormalizationContext $context): Normalized
    {
        if ($raw === null || $raw === []) {
            return Normalized::empty();
        }
        if (!is_array($raw) || !array_is_list($raw)) {
            return self::typeError();
        }
        $files = [];
        foreach ($raw as $file) {
            if (!$file instanceof UploadedFile) {
                return self::typeError();
            }
            if (!$file->isMissing()) {
                $files[] = $file;
            }
        }
        if ($files === []) {
            return Normalized::empty();
        }
        if (count($files) > $this->uploadRules()->maxFiles) {
            return Normalized::invalid('too_many_files', null, ['max' => $this->uploadRules()->maxFiles]);
        }
        $accepted = [];
        foreach ($files as $file) {
            $checked = $this->check($file);
            if (!$checked->isValid()) {
                return $checked;
            }
            $accepted[] = $checked->value;
        }

        return Normalized::value($accepted, null);
    }
}