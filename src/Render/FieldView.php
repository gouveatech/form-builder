<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

/**
 * Everything a field renderer needs, already resolved for the request: ids, control name, texts in the
 * request locale, the display value and the error. Custom renderers receive the same object.
 */
final class FieldView
{
    /**
     * @param string|list<string>|bool|null $value display value; always null for sensitive fields
     * @param array<string, string|bool> $attributes safe user attributes of the field (FieldOptions::attributes)
     * @param array<string, string> $data data-fb-* attributes the renderer must put on the control
     */
    public function __construct(
        public readonly string $form,
        public readonly string $path,
        public readonly string $pattern,
        public readonly string $id,
        public readonly string $name,
        public readonly string $label,
        public readonly bool $hideLabel,
        public readonly ?string $hint,
        public readonly ?string $placeholder,
        public readonly string|array|bool|null $value,
        public readonly ?string $error,
        public readonly string $errorPrefix,
        public readonly bool $required,
        public readonly bool $editable,
        public readonly bool $disabled,
        public readonly ?string $autocomplete,
        public readonly array $attributes,
        public readonly array $data,
        public readonly string $locale,
    ) {
    }

    /** Id of option $index of a group (radio, checkbox group). */
    public function optionId(int $index): string
    {
        return $this->id . '-' . $index;
    }

    /**
     * User attributes plus data-fb-* attributes, ready for a component "attributes" property.
     *
     * @return array<string, string|bool>
     */
    public function controlAttributes(): array
    {
        return $this->attributes + $this->data;
    }
}