<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Config;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Definition\HttpMethod;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field\AbstractField;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Group;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;

/**
 * Form definitions from structured configuration (arrays decoded from JSON, YAML or PHP files). Every key is
 * checked, unknown keys are refused, and only plain data is accepted: configuration can never execute code.
 * Cross-field callbacks (Form::validateWith()) are therefore available only through the PHP API.
 *
 *     FormConfig::fromArray([
 *         'name' => 'cliente', 'method' => 'post',
 *         'elements' => [
 *             ['field' => 'text', 'name' => 'nome', 'label' => 'Nome', 'required' => true, 'columns' => 8],
 *             ['field' => 'cpf', 'name' => 'cpf', 'label' => 'CPF', 'columns' => 4],
 *         ],
 *         'actions' => [['submit' => 'salvar', 'label' => 'Salvar'], ['cancel' => true, 'label' => 'Cancelar', 'href' => '/clientes']],
 *     ]);
 */
final class FormConfig
{
    private const MAX_ELEMENTS = 2_000;

    private int $elements = 0;

    private function __construct(private readonly FieldTypeRegistry $types)
    {
    }

    /** @param array<mixed> $config */
    public static function fromArray(array $config, ?FieldTypeRegistry $types = null): FormDefinition
    {
        return (new self($types ?? FieldTypeRegistry::defaults()))->form($config);
    }

    /** @param array<mixed> $config */
    private function form(array $config): FormDefinition
    {
        $c = new ConfigReader($config, 'form');
        $method = HttpMethod::tryFrom(strtoupper($c->string('method', 'post') ?? 'post'));
        if ($method === null) {
            throw new InvalidDefinitionException('form: "method" is get, post, put, patch or delete.');
        }
        $form = Form::make($c->requiredString('name'), $method)
            ->title($c->text('title'))
            ->description($c->text('description'))
            ->action($c->string('action'))
            ->browserValidation($c->bool('browserValidation'));
        $exemption = $c->string('csrfExemption');
        if ($exemption !== null) {
            $form->withoutCsrf($exemption);
        }
        $limits = $c->array('limits');
        if ($limits !== null) {
            $form->limits(Limits::defaults()->with($limits));
        }
        $form->add(...$this->elements($c->array('elements') ?? [], 'form.elements', 0));
        foreach ($c->array('actions') ?? [] as $index => $node) {
            if (!is_array($node)) {
                throw new InvalidDefinitionException('form.actions: each action is an array.');
            }
            $a = new ConfigReader($node, 'form.actions.' . $index);
            $label = $a->text('label');
            if ($label === null) {
                throw new InvalidDefinitionException($a->where() . ': "label" is required.');
            }
            match (true) {
                $a->has('submit') => $form->submit($a->requiredString('submit'), $label),
                $a->has('secondary') => $form->secondary($a->requiredString('secondary'), $label),
                $a->bool('cancel') => $form->cancel($label, $a->requiredString('href')),
                default => throw new InvalidDefinitionException($a->where() . ': an action is "submit", "secondary" or "cancel".'),
            };
            $a->finish();
        }
        $c->finish();

        return $form->build();
    }

    /**
     * @param array<mixed> $nodes
     * @return list<ElementInterface>
     */
    private function elements(array $nodes, string $where, int $depth): array
    {
        if ($depth > 8) {
            throw new InvalidDefinitionException($where . ': layout is nested too deeply.');
        }
        $elements = [];
        foreach ($nodes as $index => $node) {
            if (++$this->elements > self::MAX_ELEMENTS) {
                throw new InvalidDefinitionException('form: too many elements.');
            }
            if (!is_array($node)) {
                throw new InvalidDefinitionException($where . '.' . $index . ': each element is an array.');
            }
            $elements[] = $this->element(new ConfigReader($node, $where . '.' . $index), $depth);
        }

        return $elements;
    }

    private function element(ConfigReader $c, int $depth): ElementInterface
    {
        $children = fn (): array => $this->elements($c->array('elements') ?? [], $c->where() . '.elements', $depth + 1);
        $columns = $c->int('columns');
        $element = match (true) {
            $c->has('field') => $this->field($c),
            $c->has('section') => Section::titled($c->text('section') ?? throw new InvalidDefinitionException($c->where() . ': "section" is a title.'), ...$children())
                ->description($c->text('description')),
            $c->has('fieldset') => Fieldset::legend($c->text('fieldset') ?? throw new InvalidDefinitionException($c->where() . ': "fieldset" is a legend.'), ...$children())
                ->hint($c->text('hint')),
            $c->has('group') => $c->bool('group') ? Group::of(...$children()) : throw new InvalidDefinitionException($c->where() . ': "group" must be true.'),
            $c->has('repeater') => $this->repeater($c, $children),
            default => throw new InvalidDefinitionException($c->where() . ': an element is a "field", "section", "fieldset", "group" or "repeater".'),
        };
        if ($columns !== null) {
            $element = match (true) {
                $element instanceof AbstractField, $element instanceof Repeater => $element->columns($columns),
                $element instanceof Section, $element instanceof Fieldset, $element instanceof Group => $element->columns($columns),
                default => throw new InvalidDefinitionException($c->where() . ': "columns" is not supported by this element.'),
            };
        }
        $c->finish();

        return $element;
    }

    /** @param \Closure(): list<ElementInterface> $children */
    private function repeater(ConfigReader $c, \Closure $children): Repeater
    {
        $max = $c->int('max');
        if ($max === null) {
            throw new InvalidDefinitionException($c->where() . ': a repeater needs an explicit "max".');
        }
        $repeater = Repeater::of($c->requiredString('repeater'), $c->text('label') ?? $c->requiredString('repeater'), $max, ...$children())
            ->min($c->int('min', 0) ?? 0);
        $initial = $c->int('initialItems');
        $repeater = $initial === null ? $repeater : $repeater->initialItems($initial);
        $itemLabel = $c->text('itemLabel');

        return $itemLabel === null ? $repeater : $repeater->itemLabel($itemLabel);
    }

    private function field(ConfigReader $c): ElementInterface
    {
        $field = $this->types->create($c->requiredString('field'), $c->requiredString('name'), $c);
        if (!$field instanceof AbstractField) {
            return $field;
        }
        $label = $c->text('label');
        $field = $label === null ? $field : $field->label($label);
        $field = $field->hint($c->text('hint'))->placeholder($c->text('placeholder'));
        $initial = $c->take('initial');
        if ($initial !== null) {
            if (!is_string($initial) && !is_int($initial) && !is_bool($initial) && !is_array($initial)) {
                throw new InvalidDefinitionException($c->where() . ': "initial" is a string, integer, boolean or list.');
            }
            $field = $field->initial($initial);
        }
        $field = $field->required($c->bool('required'))->readonly($c->bool('readonly'))->disabled($c->bool('disabled'))->hideLabel($c->bool('hideLabel'));
        if ($c->bool('sensitive')) {
            $field = $field->sensitive();
        }
        $autocomplete = $c->string('autocomplete');
        if ($autocomplete !== null) {
            $field = $field->autocomplete($autocomplete);
        }
        $attributes = $c->array('attributes');
        if ($attributes !== null) {
            $field = $field->attributes($attributes);
        }
        $rules = $c->strings('rules');
        if ($rules !== []) {
            $field = $field->rules(...$rules);
        }
        foreach ($c->array('messages') ?? [] as $code => $message) {
            if (!is_string($message)) {
                throw new InvalidDefinitionException($c->where() . ': messages are code => text strings.');
            }
            $field = $field->message((string) $code, $message);
        }
        $when = $c->array('visibleWhen');
        if ($when !== null) {
            $w = new ConfigReader($when, $c->where() . '.visibleWhen');
            $target = $w->requiredString('field');
            $condition = match (true) {
                $w->has('equals') => Condition::equals($target, ...$w->strings('equals')),
                $w->bool('checked') => Condition::checked($target),
                $w->bool('filled') => Condition::filled($target),
                default => throw new InvalidDefinitionException($w->where() . ': use "equals", "checked": true or "filled": true.'),
            };
            $w->finish();
            $field = $field->visibleWhen($condition);
        }

        return $field;
    }
}