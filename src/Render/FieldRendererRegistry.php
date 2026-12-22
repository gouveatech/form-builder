<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field\FieldInterface;

/** Renderers by field type. Built-in types use BuiltinFieldRenderer unless replaced. Immutable. */
final class FieldRendererRegistry
{
    /** @param array<string, FieldRendererInterface> $renderers */
    private function __construct(private readonly array $renderers, private readonly FieldRendererInterface $builtin)
    {
    }

    public static function defaults(): self
    {
        return new self([], new BuiltinFieldRenderer());
    }

    public function with(string $type, FieldRendererInterface $renderer): self
    {
        if (preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $type) !== 1) {
            throw new InvalidDefinitionException('Field types are lowercase words.');
        }
        $renderers = $this->renderers;
        $renderers[$type] = $renderer;

        return new self($renderers, $this->builtin);
    }

    public function for(FieldInterface $field): FieldRendererInterface
    {
        if (isset($this->renderers[$field->type()])) {
            return $this->renderers[$field->type()];
        }
        if (!BuiltinFieldRenderer::supports($field)) {
            throw new InvalidDefinitionException('No renderer is registered for the field type "' . $field->type() . '".');
        }

        return $this->builtin;
    }
}