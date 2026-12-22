<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Field\AbstractBrazilianField;
use GouveaTech\FormBuilder\Field\AbstractChoiceField;
use GouveaTech\FormBuilder\Field\AbstractDecimalField;
use GouveaTech\FormBuilder\Field\AbstractFileField;
use GouveaTech\FormBuilder\Field\AbstractTemporalField;
use GouveaTech\FormBuilder\Field\AbstractTextField;
use GouveaTech\FormBuilder\Field\CheckboxField;
use GouveaTech\FormBuilder\Field\CheckboxGroupField;
use GouveaTech\FormBuilder\Field\ColorField;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\HiddenField;
use GouveaTech\FormBuilder\Field\IntegerField;
use GouveaTech\FormBuilder\Field\MoneyField;
use GouveaTech\FormBuilder\Field\MultipleFilesField;
use GouveaTech\FormBuilder\Field\MultiSelectField;
use GouveaTech\FormBuilder\Field\NumberField;
use GouveaTech\FormBuilder\Field\Option;
use GouveaTech\FormBuilder\Field\RadioGroupField;
use GouveaTech\FormBuilder\Field\RangeField;
use GouveaTech\FormBuilder\Field\SelectField;
use GouveaTech\FormBuilder\Field\SwitchField;
use GouveaTech\FormBuilder\Field\TextareaField;
use GouveaTech\FormBuilder\Field\TimeField;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;

/**
 * Renderer of every built-in field. Text, number, date, select, textarea, checkbox and radio group use the
 * gouveatech/ui components; the other controls use Markup with the same classes and accessibility wiring.
 */
final class BuiltinFieldRenderer implements FieldRendererInterface
{
    public static function supports(FieldInterface $field): bool
    {
        return $field instanceof AbstractTextField
            || $field instanceof IntegerField
            || $field instanceof AbstractDecimalField
            || $field instanceof AbstractTemporalField
            || $field instanceof AbstractChoiceField
            || $field instanceof CheckboxField
            || $field instanceof SwitchField
            || $field instanceof AbstractFileField;
    }

    public function render(FieldInterface $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        return match (true) {
            $field instanceof HiddenField => Element::render('input', Attributes::of([
                'type' => 'hidden',
                'name' => $view->name,
                'value' => is_string($view->value) ? $view->value : null,
            ])),
            $field instanceof ColorField => $this->color($view, $context),
            $field instanceof TextareaField => $this->textarea($field, $view, $context),
            $field instanceof AbstractTextField => $this->input($view, $context, [
                'type' => $field->inputType(),
                'inputmode' => $field->inputMode(),
                'maxlength' => $field->maximumLength(),
                'minlength' => $field->minimumLength() > 0 ? $field->minimumLength() : null,
            ], $field instanceof AbstractBrazilianField ? ['data-fb-mask' => $field->mask()] : []),
            $field instanceof RangeField => $this->range($field, $view, $context),
            $field instanceof IntegerField => $this->input($view, $context, [
                'type' => 'number',
                'inputmode' => 'numeric',
                'step' => '1',
                'min' => $field->minimum() === null ? null : (string) $field->minimum(),
                'max' => $field->maximum() === null ? null : (string) $field->maximum(),
            ]),
            $field instanceof NumberField => $this->input($view, $context, [
                'type' => 'number',
                'inputmode' => 'decimal',
                'step' => $field->stepValue() ?? 'any',
                'min' => $field->minimum(),
                'max' => $field->maximum(),
            ]),
            $field instanceof AbstractDecimalField => $this->input($view, $context, [
                'type' => 'text',
                'inputmode' => 'decimal',
            ], $field instanceof MoneyField ? ['data-fb-mask' => 'money', 'data-fb-currency' => $field->currency()] : []),
            $field instanceof AbstractTemporalField => $this->input($view, $context, [
                'type' => $field->inputType(),
                'min' => $field->minimum(),
                'max' => $field->maximum(),
                'step' => $field instanceof TimeField && $field->hasSeconds() ? '1' : null,
            ]),
            $field instanceof SelectField => $this->select($field, $view, $context),
            $field instanceof MultiSelectField => $this->multiSelect($field, $view, $context),
            $field instanceof RadioGroupField => $this->radioGroup($field, $view, $context),
            $field instanceof CheckboxGroupField => $this->checkboxGroup($field, $view, $context),
            $field instanceof SwitchField => $this->switch($field, $view, $context),
            $field instanceof CheckboxField => $context->component('checkbox', [
                ...$this->common($view, $context),
                'value' => $field->valueWhenChecked(),
                'checked' => $view->value === true,
                'disabled' => $view->disabled || !$view->editable,
            ]),
            $field instanceof AbstractFileField => $this->file($field, $view, $context),
            default => throw new \GouveaTech\FormBuilder\Exception\InvalidDefinitionException('Unsupported built-in field type "' . $field->type() . '".'),
        };
    }

    /** @return array<string, mixed> */
    private function common(FieldView $view, RenderContext $context): array
    {
        return [
            'id' => $view->id,
            'name' => $view->name,
            'label' => $view->label,
            'hideLabel' => $view->hideLabel,
            'hint' => $view->hint,
            'error' => $view->error,
            'errorPrefix' => $view->errorPrefix,
            'required' => $view->required,
            'disabled' => $view->disabled,
            'span' => 12,
            'attributes' => $view->controlAttributes(),
        ];
    }

    /**
     * @param array<string, string|int|null> $properties
     * @param array<string, string> $data
     */
    private function input(FieldView $view, RenderContext $context, array $properties, array $data = []): TrustedHtml
    {
        $common = $this->common($view, $context);
        $common['attributes'] = $view->controlAttributes() + $data;

        return $context->component('input', [
            ...$common,
            ...$properties,
            'value' => is_string($view->value) ? $view->value : null,
            'placeholder' => $view->placeholder,
            'readonly' => !$view->editable && !$view->disabled,
            'autocomplete' => $view->autocomplete,
        ]);
    }

    private function textarea(TextareaField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $common = $this->common($view, $context);
        if ($field->hasCounter()) {
            $common['attributes'] = $view->controlAttributes() + ['data-fb-counter' => (string) $field->maximumLength()];
        }
        $html = $context->component('textarea', [
            ...$common,
            'value' => is_string($view->value) ? $view->value : null,
            'placeholder' => $view->placeholder,
            'rows' => $field->rowCount(),
            'readonly' => !$view->editable && !$view->disabled,
            'autocomplete' => $view->autocomplete,
            'maxlength' => $field->maximumLength(),
            'minlength' => $field->minimumLength() > 0 ? $field->minimumLength() : null,
        ]);
        if (!$field->hasCounter()) {
            return $html;
        }

        // Filled in by form.mjs; hidden (and never needed) without JavaScript, where maxlength already applies.
        return TrustedHtml::join($html, Element::render('p', Attributes::of([
            'class' => 'gt-field__hint gt-fb-counter',
            'data-fb-counter-for' => $view->id,
            'data-fb-counter-text' => $context->ui('characters_left', ['count' => '{count}']),
            'aria-live' => 'polite',
            'hidden' => true,
        ])));
    }

    private function select(SelectField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $options = [];
        foreach ($field->choices() as $option) {
            $options[] = ['value' => $option->value, 'label' => $context->text($option->label), 'disabled' => $option->disabled];
        }
        $empty = $field->emptyOptionLabel();

        return $context->component('select', [
            ...$this->common($view, $context),
            'options' => $options,
            'value' => is_string($view->value) ? $view->value : null,
            'placeholder' => $empty === null ? null : $context->text($empty),
            'disabled' => $view->disabled || !$view->editable,
            'autocomplete' => $view->autocomplete,
        ]);
    }

    private function radioGroup(RadioGroupField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $options = [];
        foreach ($field->choices() as $index => $option) {
            $options[] = [
                'id' => $view->optionId($index),
                'value' => $option->value,
                'label' => $context->text($option->label),
                'hint' => $option->hint === null ? null : $context->text($option->hint),
                'disabled' => $option->disabled,
            ];
        }

        return $context->component('radio-group', [
            'id' => $view->id,
            'name' => $view->name,
            'legend' => $view->label,
            'options' => array_map(static fn (array $o): array => array_filter($o, static fn (mixed $v): bool => $v !== null), $options),
            'value' => is_string($view->value) ? $view->value : null,
            'hint' => $view->hint,
            'error' => $view->error,
            'errorPrefix' => $view->errorPrefix,
            'required' => $view->required,
            'disabled' => $view->disabled || !$view->editable,
            'inline' => $field->isInline(),
            'span' => 12,
            'attributes' => $view->controlAttributes(),
        ]);
    }

    private function multiSelect(MultiSelectField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $parts = Markup::parts($view, $context);
        $selected = is_array($view->value) ? $view->value : [];
        $options = [];
        foreach ($field->choices() as $option) {
            $options[] = Element::render('option', Attributes::of([
                'value' => $option->value,
                'selected' => in_array($option->value, $selected, true),
                'disabled' => $option->disabled,
            ]), $context->text($option->label));
        }
        $select = Markup::control('select', [
            'id' => $view->id,
            'name' => $view->name . '[]',
            'multiple' => true,
            'size' => $field->visibleRows(),
            'required' => $view->required,
            'disabled' => $view->disabled || !$view->editable,
            'aria-invalid' => $view->error !== null ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
            'class' => 'gt-select gt-fb-multiselect',
        ], $view, TrustedHtml::join(...$options));

        return Markup::field(TrustedHtml::join(Markup::label($view, $view->id), $parts['hint'], $parts['error'], $select));
    }

    private function checkboxGroup(CheckboxGroupField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $parts = Markup::parts($view, $context);
        $selected = is_array($view->value) ? $view->value : [];
        $boxes = [];
        foreach ($field->choices() as $index => $option) {
            $boxes[] = $this->choice($view, $context, $option, $index, in_array($option->value, $selected, true), $parts['describedBy']);
        }
        $legend = Element::render('legend', Attributes::of(['class' => 'gt-field__label gt-ui-fieldset__legend']), Markup::labelText($view));

        return Markup::control('fieldset', [
            'id' => $view->id,
            'class' => 'gt-ui-fieldset gt-fb-choices gt-ui-col-12',
            'disabled' => $view->disabled || !$view->editable,
            'aria-describedby' => $parts['describedBy'],
        ], $view, TrustedHtml::join(
            $legend,
            $parts['hint'],
            $parts['error'],
            Element::render('div', Attributes::of(['class' => $field->isInline() ? 'gt-ui-choices gt-ui-choices--inline' : 'gt-ui-choices']), TrustedHtml::join(...$boxes)),
        ));
    }

    private function choice(FieldView $view, RenderContext $context, Option $option, int $index, bool $checked, ?string $describedBy): TrustedHtml
    {
        $id = $view->optionId($index);
        $context->scope->claimId($id);
        $hint = TrustedHtml::empty();
        $describe = $describedBy;
        if ($option->hint !== null) {
            $hintId = $context->scope->id('hint');
            $describe = trim(($describedBy ?? '') . ' ' . $hintId);
            $hint = Element::render('p', Attributes::of(['class' => 'gt-field__hint gt-ui-check__hint', 'id' => $hintId]), $context->text($option->hint));
        }

        return Element::render('div', Attributes::of(['class' => 'gt-ui-check']), TrustedHtml::join(
            Element::render('input', Attributes::of([
                'id' => $id,
                'type' => 'checkbox',
                'name' => $view->name . '[]',
                'value' => $option->value,
                'checked' => $checked,
                'disabled' => $option->disabled,
                'aria-invalid' => $view->error !== null ? 'true' : null,
                'aria-describedby' => $describe,
                'class' => 'gt-ui-check__input',
            ])),
            Element::render('label', Attributes::of(['for' => $id, 'class' => 'gt-ui-check__label']), $context->text($option->label)),
            $hint,
        ));
    }

    private function switch(SwitchField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $parts = Markup::parts($view, $context);
        $input = Markup::control('input', [
            'id' => $view->id,
            'type' => 'checkbox',
            'role' => 'switch',
            'name' => $view->name,
            'value' => $field->valueWhenChecked(),
            'checked' => $view->value === true,
            'required' => $view->required,
            'disabled' => $view->disabled || !$view->editable,
            'aria-invalid' => $view->error !== null ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
            'class' => 'gt-ui-check__input gt-fb-switch__input',
        ], $view);
        // The state is written as text (shown by CSS from :checked), never by colour alone.
        $state = Element::render('span', Attributes::of(['class' => 'gt-fb-switch__state', 'aria-hidden' => 'true']), TrustedHtml::join(
            Element::render('span', Attributes::of(['class' => 'gt-fb-switch__on']), $context->text($field->onText())),
            Element::render('span', Attributes::of(['class' => 'gt-fb-switch__off']), $context->text($field->offText())),
        ));

        return Markup::field(TrustedHtml::join(
            Element::render('div', Attributes::of(['class' => 'gt-ui-check gt-fb-switch']), TrustedHtml::join(
                $input,
                Markup::label($view, $view->id, 'gt-ui-check__label'),
                $state,
            )),
            $parts['hint'],
            $parts['error'],
        ), 'gt-ui-field--check');
    }

    private function range(RangeField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $parts = Markup::parts($view, $context);
        $value = is_string($view->value) ? $view->value : (string) ($field->minimum() ?? 0);
        $input = Markup::control('input', [
            'id' => $view->id,
            'type' => 'range',
            'name' => $view->name,
            'min' => (string) $field->minimum(),
            'max' => (string) $field->maximum(),
            'step' => (string) $field->stepSize(),
            'value' => $value,
            'disabled' => $view->disabled || !$view->editable,
            'aria-invalid' => $view->error !== null ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
            'class' => 'gt-fb-range',
        ], $view);
        $output = Element::render('output', Attributes::of(['for' => $view->id, 'class' => 'gt-fb-range__value', 'data-fb-range-output' => $view->id]), $value);

        return Markup::field(TrustedHtml::join(
            Markup::label($view, $view->id),
            $parts['hint'],
            $parts['error'],
            Element::render('div', Attributes::of(['class' => 'gt-fb-range__row']), TrustedHtml::join($input, $output)),
        ));
    }

    private function color(FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $parts = Markup::parts($view, $context);
        $input = Markup::control('input', [
            'id' => $view->id,
            'type' => 'color',
            'name' => $view->name,
            'value' => is_string($view->value) && preg_match('/\A#[0-9a-f]{6}\z/D', $view->value) === 1 ? $view->value : null,
            'required' => $view->required,
            'disabled' => $view->disabled || !$view->editable,
            'aria-invalid' => $view->error !== null ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
            'class' => 'gt-fb-color',
        ], $view);

        return Markup::field(TrustedHtml::join(Markup::label($view, $view->id), $parts['hint'], $parts['error'], $input));
    }

    private function file(AbstractFileField $field, FieldView $view, RenderContext $context): TrustedHtml
    {
        $context->scope->claimId($view->id);
        $rules = $field->uploadRules();
        $parts = Markup::parts($view, $context, $context->ui('files_selected', ['types' => $rules->typeNames(), 'max' => $rules->sizeLabel()]));
        $multiple = $field instanceof MultipleFilesField;
        $input = Markup::control('input', [
            'id' => $view->id,
            'type' => 'file',
            'name' => $multiple ? $view->name . '[]' : $view->name,
            'multiple' => $multiple,
            'accept' => $rules->acceptAttribute(),
            'required' => $view->required,
            'disabled' => $view->disabled || !$view->editable,
            'aria-invalid' => $view->error !== null ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
            'class' => 'gt-input gt-fb-file',
        ], $view);

        return Markup::field(TrustedHtml::join(Markup::label($view, $view->id), $parts['hint'], $parts['error'], $input));
    }
}