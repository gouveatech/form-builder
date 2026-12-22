<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Render;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Exception\CsrfConfigurationException;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\CheckboxGroupField;
use GouveaTech\FormBuilder\Field\HiddenField;
use GouveaTech\FormBuilder\Field\RadioGroupField;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Group;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Submission\FieldError;
use GouveaTech\FormBuilder\Submission\FormState;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Support\Strings;
use GouveaTech\FormBuilder\Text\DefaultTextResolver;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * One rendering of one form.
 *
 * @internal
 */
final class RenderRun
{
    private bool $hasRequired = false;

    public function __construct(
        private readonly FormDefinition $form,
        private readonly FormState $state,
        private readonly RenderOptions $options,
        private readonly RenderContext $context,
        private readonly FieldRendererRegistry $renderers,
    ) {
    }

    public function form(): TrustedHtml
    {
        $formId = 'fb-' . $this->form->name();
        $this->context->scope->claimId($formId);
        $grid = $this->grid($this->elements($this->form->elements(), '', '', 0));
        $method = $this->form->method();

        $hidden = [Element::render('input', Attributes::of(['type' => 'hidden', 'name' => Names::FORM_FIELD, 'value' => $this->form->name()]))];
        if ($this->form->requiresCsrf()) {
            $hidden[] = Element::render('input', Attributes::of(['type' => 'hidden', 'name' => Names::TOKEN_FIELD, 'value' => (string) $this->options->csrfToken]));
        }
        if ($method->isOverridden()) {
            $hidden[] = Element::render('input', Attributes::of(['type' => 'hidden', 'name' => Names::METHOD_FIELD, 'value' => $method->value]));
        }

        $content = [
            TrustedHtml::join(...$hidden),
            $this->options->header ? $this->header() : TrustedHtml::empty(),
            $this->notice(),
            $this->summary($formId),
            $this->hasRequired ? Element::render('p', Attributes::of(['class' => 'gt-field__hint gt-fb-required-legend']), TrustedHtml::join(
                Element::render('span', Attributes::of(['class' => 'gt-ui-required', 'aria-hidden' => 'true']), '*'),
                ' ' . $this->context->ui('required_legend'),
            )) : TrustedHtml::empty(),
            $grid,
            $this->actions(),
        ];

        return Element::render('form', Attributes::of([
            'id' => $formId,
            'class' => 'gt-fb',
            'method' => strtolower($method->transport()),
            'action' => $this->form->actionUrl(),
            'enctype' => $this->form->isMultipart() ? 'multipart/form-data' : null,
            'accept-charset' => 'UTF-8',
            'novalidate' => !$this->form->usesBrowserValidation(),
            'data-fb-form' => $this->form->name(),
        ]), TrustedHtml::join(...$content));
    }

    private function header(): TrustedHtml
    {
        $title = $this->form->title();
        $description = $this->form->description();
        if ($title === null && $description === null) {
            return TrustedHtml::empty();
        }

        return Element::render('div', Attributes::of(['class' => 'gt-fb-header']), TrustedHtml::join(
            $title === null ? TrustedHtml::empty() : Element::render('h' . $this->options->headingLevel, Attributes::of(['class' => 'gt-fb-title']), $this->context->text($title)),
            $description === null ? TrustedHtml::empty() : Element::render('p', Attributes::of(['class' => 'gt-fb-description']), $this->context->text($description)),
        ));
    }

    private function notice(): TrustedHtml
    {
        $parts = [];
        $notice = $this->state->notice();
        if ($notice !== null) {
            $parts[] = $this->context->component('alert', ['tone' => 'warning', 'message' => $this->context->text($notice), 'live' => 'assertive']);
        }
        if ($this->state->filesDiscarded() && $this->form->isMultipart()) {
            $parts[] = $this->context->component('alert', ['tone' => 'info', 'message' => $this->context->ui('file_resend')]);
        }

        return TrustedHtml::join(...$parts);
    }

    /** Error summary: focusable, announced, with one link per problem pointing at its control. */
    private function summary(string $formId): TrustedHtml
    {
        $errors = $this->state->errors()->firsts();
        if ($errors === []) {
            return TrustedHtml::empty();
        }
        $items = [];
        foreach ($errors as $error) {
            $items[] = Element::render('li', Attributes::none(), $this->summaryEntry($error));
        }
        $titleId = $formId . '-summary-title';
        $this->context->scope->claimId($titleId);
        $this->context->scope->claimId($formId . '-summary');

        return Element::render('div', Attributes::of([
            'id' => $formId . '-summary',
            'class' => 'gt-alert gt-alert--danger gt-ui-alert gt-fb-summary',
            'role' => 'alert',
            'tabindex' => '-1',
            'aria-labelledby' => $titleId,
            'data-fb-summary' => 'true',
        ]), TrustedHtml::join(
            Element::render('p', Attributes::of(['class' => 'gt-ui-alert__lead']), Element::render('strong', Attributes::of(['class' => 'gt-ui-alert__title', 'id' => $titleId]), $this->context->ui(count($errors) === 1 ? 'summary_title_one' : 'summary_title'))),
            Element::render('ul', Attributes::of(['class' => 'gt-fb-summary__list']), TrustedHtml::join(...$items)),
        ));
    }

    private function summaryEntry(FieldError $error): TrustedHtml
    {
        if ($error->path === '' || !isset($this->targets[$error->path])) {
            return TrustedHtml::text($error->message);
        }

        return Element::render('a', Attributes::of(['href' => '#' . $this->targets[$error->path]]), $error->message);
    }

    /** @var array<string, string> concrete path => id of the element to focus */
    private array $targets = [];

    /**
     * @param list<ElementInterface> $elements
     * @return list<TrustedHtml>
     */
    private function elements(array $elements, string $level, string $prefix, int $headingOffset): array
    {
        $html = [];
        foreach ($elements as $element) {
            if ($element instanceof FieldInterface) {
                $pattern = self::join($level, $element->name());
                if (!$this->options->access->canView($pattern)) {
                    continue;
                }
                $html[] = $this->field($this->form->resolve($pattern, $element), $pattern, self::join($prefix, $element->name()));
            } elseif ($element instanceof Repeater) {
                $pattern = self::join($level, $element->name());
                if (!$this->options->access->canView($pattern)) {
                    continue;
                }
                $html[] = $this->repeater($element, $pattern, self::join($prefix, $element->name()), $headingOffset);
            } elseif ($element instanceof Section) {
                $inner = $this->elements($element->elements(), $level, $prefix, $headingOffset + 1);
                if ($inner === []) {
                    continue;
                }
                $headingId = $this->context->scope->id('section');
                $levelNumber = min(6, max($element->level(), $this->options->headingLevel + 1 + $headingOffset));
                $description = $element->descriptionText();
                $html[] = Element::render('section', Attributes::of(['class' => 'gt-fb-section gt-ui-col-' . $element->span(), 'aria-labelledby' => $headingId]), TrustedHtml::join(
                    Element::render('h' . $levelNumber, Attributes::of(['class' => 'gt-fb-section__title', 'id' => $headingId]), $this->context->text($element->title())),
                    $description === null ? TrustedHtml::empty() : Element::render('p', Attributes::of(['class' => 'gt-field__hint gt-fb-section__description']), $this->context->text($description)),
                    $this->grid($inner),
                ));
            } elseif ($element instanceof Fieldset) {
                $inner = $this->elements($element->elements(), $level, $prefix, $headingOffset);
                if ($inner === []) {
                    continue;
                }
                $hint = $element->hintText();
                $hintId = $hint === null ? null : $this->context->scope->id('hint');
                $html[] = Element::render('fieldset', Attributes::of(['class' => 'gt-ui-fieldset gt-fb-fieldset gt-ui-col-' . $element->span(), 'aria-describedby' => $hintId]), TrustedHtml::join(
                    Element::render('legend', Attributes::of(['class' => 'gt-field__label gt-ui-fieldset__legend']), $this->context->text($element->legendText())),
                    $hint === null ? TrustedHtml::empty() : Element::render('p', Attributes::of(['class' => 'gt-field__hint', 'id' => $hintId]), $this->context->text($hint)),
                    $this->grid($inner),
                ));
            } elseif ($element instanceof Group || $element instanceof AbstractContainer) {
                $inner = $this->elements($element->elements(), $level, $prefix, $headingOffset);
                if ($inner !== []) {
                    $html[] = Element::render('div', Attributes::of(['class' => 'gt-fb-group gt-ui-col-' . $element->span()]), $this->grid($inner));
                }
            }
        }

        return $html;
    }

    /** @param list<TrustedHtml> $children */
    private function grid(array $children): TrustedHtml
    {
        return $this->context->component('form-grid', [], ['content' => TrustedHtml::join(...$children)]);
    }

    private function field(FieldInterface $field, string $pattern, string $path): TrustedHtml
    {
        $options = $field->options();
        $id = Names::elementId($this->form->name(), $path);
        $editable = $options->isWritable() && $this->options->access->canEdit($pattern);
        $value = null;
        if (!$options->isSensitive()) {
            $initial = $options->initial();
            $value = match (true) {
                $this->state->has($path) => $this->state->value($path),
                $initial !== null => $field->displayValue($initial, $this->options->locale),
                default => null,
            };
        }
        $error = $this->state->errors()->first($path);
        $data = ['data-fb-control' => $path];
        $condition = $options->condition();
        if ($condition !== null) {
            $data['data-fb-when'] = Names::elementId($this->form->name(), FormDefinition::sibling($path, $condition->field));
            $data['data-fb-when-mode'] = $condition->operator;
            if ($condition->values !== []) {
                $data['data-fb-when-values'] = implode('|', $condition->values);
            }
        }
        $view = new FieldView(
            $this->form->name(),
            $path,
            $pattern,
            $id,
            Names::controlName($path),
            $this->context->text($options->label()),
            $options->isLabelHidden(),
            $options->hint() === null ? null : $this->context->text($options->hint()),
            $options->placeholder() === null ? null : $this->context->text($options->placeholder()),
            $value,
            $error?->message,
            $this->context->ui('error_prefix'),
            $options->isRequired() && $editable,
            $editable,
            $options->isDisabled(),
            $options->autocomplete(),
            $options->attributes(),
            $data,
            $this->options->locale,
        );
        if ($view->required) {
            $this->hasRequired = true;
        }
        $this->targets[$path] = ($field instanceof RadioGroupField || $field instanceof CheckboxGroupField) && $field->choices() !== [] ? $view->optionId(0) : $id;
        $control = $this->renderers->for($field)->render($field, $view, $this->context);
        if ($field instanceof HiddenField) {
            return $control;
        }
        $wrapper = Attributes::of(['class' => 'gt-fb-field gt-ui-col-' . $field->span(), 'data-fb-field' => $path]);
        if ($condition !== null) {
            $wrapper = $wrapper->with('data-fb-conditional', 'true');
        }

        return Element::render('div', $wrapper, $control);
    }

    private function repeater(Repeater $repeater, string $pattern, string $path, int $headingOffset): TrustedHtml
    {
        $editable = $this->options->access->canEdit($pattern);
        $count = $this->state->itemCount($path) ?? ($this->state->isSubmitted() ? 0 : $repeater->initialItemCount());
        $count = max(0, min($count, $repeater->maximum()));
        $label = $this->context->text($repeater->label());
        $id = Names::elementId($this->form->name(), $path);
        $this->context->scope->claimId($id);
        $this->targets[$path] = $id;
        $items = [];
        for ($index = 0; $index < $count; $index++) {
            $items[] = $this->item($repeater, $pattern, $path, $index, $count, $editable, $headingOffset);
        }
        $hintId = $this->context->scope->id('hint');
        $error = $this->state->errors()->first($path);
        $errorHtml = TrustedHtml::empty();
        $describedBy = $hintId;
        if ($error !== null) {
            $errorId = $this->context->scope->id('error');
            $describedBy .= ' ' . $errorId;
            $errorHtml = Markup::error($errorId, $this->context->ui('error_prefix'), $error->message);
        }
        $add = TrustedHtml::empty();
        if ($editable) {
            $add = $this->button(
                'add:' . $path,
                $this->addLabel($repeater, $count + 1),
                $count >= $repeater->maximum(),
                ['data-fb-repeater-add' => $path],
            );
        }

        return Element::render('fieldset', Attributes::of([
            'id' => $id,
            'class' => 'gt-ui-fieldset gt-fb-repeater gt-ui-col-' . $repeater->span(),
            'aria-describedby' => $describedBy,
            'data-fb-repeater' => $path,
            'data-fb-min' => (string) $repeater->minimum(),
            'data-fb-max' => (string) $repeater->maximum(),
            'data-fb-item-template' => $this->itemLabel($repeater, '{n}'),
            'data-fb-remove-template' => $this->removeLabel($repeater, $this->itemLabel($repeater, '{n}')),
            'data-fb-add-template' => $this->addLabel($repeater, '{n}'),
        ]), TrustedHtml::join(
            Element::render('legend', Attributes::of(['class' => 'gt-field__label gt-ui-fieldset__legend']), $label),
            Element::render('p', Attributes::of(['class' => 'gt-field__hint', 'id' => $hintId]), $this->context->ui('items_left', ['max' => $repeater->maximum()])),
            $errorHtml,
            Element::render('div', Attributes::of(['class' => 'gt-fb-repeater__items', 'data-fb-items' => $path]), TrustedHtml::join(...$items)),
            $count === 0 ? Element::render('p', Attributes::of(['class' => 'gt-field__hint gt-fb-repeater__empty']), $this->context->ui('no_items')) : TrustedHtml::empty(),
            $add,
        ));
    }

    private function item(Repeater $repeater, string $pattern, string $path, int $index, int $count, bool $editable, int $headingOffset): TrustedHtml
    {
        $itemPath = $path . '.' . $index;
        $itemLabel = $this->itemLabel($repeater, $index + 1);
        $inner = $this->elements($repeater->elements(), $pattern . '.*', $itemPath, $headingOffset);
        $remove = TrustedHtml::empty();
        if ($editable) {
            $remove = $this->button(
                'remove:' . $itemPath,
                $this->removeLabel($repeater, $itemLabel),
                $count <= $repeater->minimum(),
                ['data-fb-repeater-remove' => $itemPath],
            );
        }

        return Element::render('fieldset', Attributes::of(['class' => 'gt-ui-fieldset gt-fb-item', 'data-fb-item' => $itemPath]), TrustedHtml::join(
            Element::render('legend', Attributes::of(['class' => 'gt-field__label gt-ui-fieldset__legend gt-fb-item__legend']), $itemLabel),
            Element::render('input', Attributes::of(['type' => 'hidden', 'name' => Names::controlName($itemPath) . '[_fb_item]', 'value' => '1'])),
            $this->grid($inner),
            $remove,
        ));
    }

    private function itemLabel(Repeater $repeater, int|string $number): string
    {
        return $this->context->text($repeater->itemLabelText()->withParameters(['number' => $number]));
    }

    private function addLabel(Repeater $repeater, int|string $number): string
    {
        $custom = $repeater->addLabelText();

        return $custom === null
            ? $this->context->ui('add_item', ['item' => Strings::lower($this->itemLabel($repeater, $number))])
            : $this->context->text($custom);
    }

    private function removeLabel(Repeater $repeater, string $itemLabel): string
    {
        $custom = $repeater->removeLabelText();

        return $custom === null
            ? $this->context->ui('remove_item', ['item' => Strings::lower($itemLabel)])
            : $this->context->text($custom) . ' (' . $itemLabel . ')';
    }

    /** @param array<string, string> $data */
    private function button(string $value, string $label, bool $disabled, array $data): TrustedHtml
    {
        return Element::render('button', Attributes::of([
            'type' => 'submit',
            'name' => Names::ACTION_FIELD,
            'value' => $value,
            'formnovalidate' => true,
            'disabled' => $disabled,
            'class' => 'gt-button gt-button--secondary gt-fb-repeater__button',
        ] + $data), $label);
    }

    private function actions(): TrustedHtml
    {
        $buttons = [];
        foreach ($this->form->actions() as $action) {
            if ($action->isSubmit()) {
                $buttons[] = $this->context->component('button', [
                    'label' => $this->context->text($action->label),
                    'type' => 'submit',
                    'variant' => $action->primary ? 'primary' : 'secondary',
                    'name' => Names::SUBMIT_FIELD,
                    'value' => $action->name,
                ]);
            } else {
                $buttons[] = $this->context->component('link', [
                    'href' => (string) $action->href,
                    'label' => $this->context->text($action->label),
                    'variant' => 'button-secondary',
                ]);
            }
        }

        return Element::render('div', Attributes::of(['class' => 'gt-cluster gt-fb-actions']), TrustedHtml::join(...$buttons));
    }

    private static function join(string $prefix, string $name): string
    {
        return $prefix === '' ? $name : $prefix . '.' . $name;
    }
}