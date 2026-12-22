<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\Ui\Html\TrustedHtml;

/**
 * Renders the control of one field type. Register implementations for custom field types in a
 * FieldRendererRegistry. Build markup with gouveatech/ui components or GouveaTech\Ui\Html\Element only: never
 * concatenate unescaped strings.
 */
interface FieldRendererInterface
{
    public function render(FieldInterface $field, FieldView $view, RenderContext $context): TrustedHtml;
}