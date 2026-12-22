<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Upload\UploadRules;

/**
 * File upload. Checks the upload status, the measured size and the type detected from the content against
 * explicit UploadRules. Accepted files are returned as UploadedFile objects with detectedType() set; nothing is
 * written anywhere: storage is the application's decision. Files are never shown back after a submission.
 */
abstract class AbstractFileField extends AbstractField
{
    public function __construct(string $name, private readonly UploadRules $uploadRules)
    {
        parent::__construct($name);
    }

    public function uploadRules(): UploadRules
    {
        return $this->uploadRules;
    }

    /** One received file checked against the rules. */
    protected function check(UploadedFile $file): Normalized
    {
        if ($file->isMissing()) {
            return Normalized::empty();
        }
        if (in_array($file->error(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return Normalized::invalid('file_too_large', null, ['max' => $this->uploadRules->sizeLabel()]);
        }
        if (!$file->isOk()) {
            return Normalized::invalid('file_upload_error', null);
        }
        if ($file->size() === 0) {
            return Normalized::invalid('file_empty', null);
        }
        if ($file->size() > $this->uploadRules->maxBytes) {
            return Normalized::invalid('file_too_large', null, ['max' => $this->uploadRules->sizeLabel()]);
        }
        $type = $this->uploadRules->detect($file);
        if ($type === null) {
            return Normalized::invalid('file_type_not_allowed', null, ['types' => $this->uploadRules->typeNames()]);
        }

        return Normalized::value($file->withDetectedType($type), null);
    }

    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        return null;
    }
}