<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\Validator\Rule;

/**
 * Public contract of a field. Built-in fields extend AbstractField; a custom field implements this interface
 * (usually by extending AbstractField) and registers a renderer for its type() in the FieldRendererRegistry.
 *
 * Definition, normalization and validation live here; rendering lives in the Render namespace.
 */
interface FieldInterface extends ElementInterface
{
    /** Data name of the field: also its HTML control name inside its form level. */
    public function name(): string;

    /** Renderer key, such as "text", "cpf" or a custom "rating". */
    public function type(): string;

    /** Request shape accepted by the field; enforced by the processor before normalize() is called. */
    public function shape(): InputShape;

    public function options(): FieldOptions;

    /**
     * Turn the raw submitted value into the server value. $raw is, by shape: Scalar -> ?string, List ->
     * list<string>|null, File -> ?UploadedFile, Files -> list<UploadedFile>|null. Never throws because of the
     * submitted data: problems are returned as Normalized::invalid().
     */
    public function normalize(mixed $raw, NormalizationContext $context): Normalized;

    /**
     * gouveatech/validator rules applied to the normalized value; the processor adds "required" or "optional".
     *
     * @return list<string|Rule|object>
     */
    public function validationRules(): array;

    /**
     * Display value of an application-supplied value (initial values, FormState::initial()).
     *
     * @return string|list<string>|bool|null
     */
    public function displayValue(mixed $value, string $locale): string|array|bool|null;
}
