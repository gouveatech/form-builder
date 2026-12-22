<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Definition;

use Closure;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Exception\UnknownFieldException;
use GouveaTech\FormBuilder\Field\AbstractFileField;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\PasswordField;
use GouveaTech\FormBuilder\Field\RangeField;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\Ui\Html\UrlPolicy;
use GouveaTech\Validator\Rule;

/**
 * Immutable, checked definition of a form. Created by Form::build(); shared by the renderer and the processor,
 * so the fields rendered are exactly the fields accepted.
 *
 * Field paths use "." between levels and "*" for repeater items: "nome", "contatos.*.email".
 */
final class FormDefinition
{
    /** @var array<string, FieldInterface> */
    private array $fields = [];
    /** @var array<string, Repeater> */
    private array $repeaters = [];
    /** @var array<string, list<string>> level pattern ("" or "contatos.*") => names declared at that level */
    private array $levels = [];
    /** @var array<string, true> confirmation fields, used by validation and left out of the validated data */
    private array $confirmations = [];
    private bool $multipart = false;

    /**
     * @param list<ElementInterface> $elements
     * @param list<Action> $actions
     * @param array<string, list<string|Rule|object>> $rules
     * @param list<Closure> $validators
     *
     * @internal use Form::build()
     */
    public function __construct(
        private readonly string $name,
        private readonly HttpMethod $method,
        private readonly ?Text $title,
        private readonly ?Text $description,
        private readonly ?string $action,
        private readonly array $elements,
        private readonly array $actions,
        private readonly ?string $csrfExemption,
        private readonly Limits $limits,
        private readonly array $rules,
        private readonly array $validators,
        private readonly bool $browserValidation,
    ) {
        Names::assertForm($name);
        if ($action !== null && !UrlPolicy::isAllowed($action)) {
            throw new InvalidDefinitionException('The form action URL is not allowed by the gouveatech/ui URL policy.');
        }
        if ($elements === []) {
            throw new InvalidDefinitionException('A form needs at least one field.');
        }
        if ($method->isSafe() && $csrfExemption !== null) {
            throw new InvalidDefinitionException('GET forms never carry CSRF tokens: withoutCsrf() is meaningless for them.');
        }
        $this->index($elements, '', 0);
        if ($this->fields === []) {
            throw new InvalidDefinitionException('A form needs at least one field.');
        }
        $actionNames = [];
        foreach ($actions as $item) {
            if (isset($actionNames[$item->name])) {
                throw new InvalidDefinitionException('Action names must be unique: "' . $item->name . '".');
            }
            $actionNames[$item->name] = true;
        }
        foreach ($rules as $path => $list) {
            if (!isset($this->fields[$path])) {
                throw new InvalidDefinitionException('rule() names an undeclared field: "' . Names::describe($path) . '".');
            }
            $field = $this->fields[$path];
            if (!$field instanceof \GouveaTech\FormBuilder\Field\AbstractField) {
                throw new InvalidDefinitionException('rule() needs a field extending AbstractField: "' . $path . '".');
            }
            /** @var list<string|Rule> $ordinaryRules */
            $ordinaryRules = [];
            foreach ($list as $rule) {
                if (is_string($rule) || $rule instanceof Rule) {
                    $ordinaryRules[] = $rule;
                    continue;
                }
                if ($ordinaryRules !== []) {
                    $field = $field->rules(...$ordinaryRules);
                    $ordinaryRules = [];
                }
                $field = $field->validatorRules($rule);
            }
            if ($ordinaryRules !== []) {
                $field = $field->rules(...$ordinaryRules);
            }
            $this->fields[$path] = $field;
        }
        $this->checkConditions();
    }

    public function name(): string
    {
        return $this->name;
    }

    public function method(): HttpMethod
    {
        return $this->method;
    }

    public function title(): ?Text
    {
        return $this->title;
    }

    public function description(): ?Text
    {
        return $this->description;
    }

    public function actionUrl(): ?string
    {
        return $this->action;
    }

    /** @return list<ElementInterface> */
    public function elements(): array
    {
        return $this->elements;
    }

    /** @return list<Action> */
    public function actions(): array
    {
        return $this->actions;
    }

    public function submitAction(string $name): ?Action
    {
        foreach ($this->actions as $action) {
            if ($action->isSubmit() && $action->name === $name) {
                return $action;
            }
        }

        return null;
    }

    public function defaultSubmitAction(): Action
    {
        foreach ($this->actions as $action) {
            if ($action->isSubmit()) {
                return $action;
            }
        }
        throw new InvalidDefinitionException('A form always has a submit action.');
    }

    /** CSRF is required by every state-changing form unless withoutCsrf() documented why not. */
    public function requiresCsrf(): bool
    {
        return !$this->method->isSafe() && $this->csrfExemption === null;
    }

    public function csrfExemption(): ?string
    {
        return $this->csrfExemption;
    }

    public function limits(): Limits
    {
        return $this->limits;
    }

    /** @return list<Closure> */
    public function validators(): array
    {
        return $this->validators;
    }

    public function usesBrowserValidation(): bool
    {
        return $this->browserValidation;
    }

    /** True when the form has file fields: multipart/form-data encoding. */
    public function isMultipart(): bool
    {
        return $this->multipart;
    }

    /** @return array<string, FieldInterface> path pattern => field, in declaration order */
    public function fields(): array
    {
        return $this->fields;
    }

    public function hasField(string $pattern): bool
    {
        return isset($this->fields[$pattern]);
    }

    public function field(string $pattern): FieldInterface
    {
        if (!isset($this->fields[$pattern])) {
            throw new UnknownFieldException('The form "' . $this->name . '" has no field "' . Names::describe($pattern) . '".');
        }

        return $this->fields[$pattern];
    }

    /** The field as finally declared (with rule() rules applied), for renderers walking elements(). */
    public function resolve(string $pattern, FieldInterface $declared): FieldInterface
    {
        return $this->fields[$pattern] ?? $declared;
    }

    /** @return array<string, Repeater> */
    public function repeaters(): array
    {
        return $this->repeaters;
    }

    public function repeater(string $pattern): ?Repeater
    {
        return $this->repeaters[$pattern] ?? null;
    }

    public function isConfirmation(string $pattern): bool
    {
        return isset($this->confirmations[$pattern]);
    }

    /** @param list<ElementInterface> $elements */
    private function index(array $elements, string $level, int $depth): void
    {
        foreach ($elements as $element) {
            if ($element instanceof FieldInterface) {
                $this->declare($level, $element->name());
                $pattern = self::join($level, $element->name());
                if (count($this->fields) >= $this->limits->maxFields) {
                    throw new InvalidDefinitionException(sprintf('A form accepts at most %d fields (Limits::maxFields).', $this->limits->maxFields));
                }
                if ($element instanceof AbstractFileField) {
                    if ($this->method->isSafe()) {
                        throw new InvalidDefinitionException('GET forms cannot have file fields.');
                    }
                    $this->multipart = true;
                }
                if ($element instanceof RangeField && ($element->minimum() === null || $element->maximum() === null)) {
                    throw new InvalidDefinitionException('The range field "' . $pattern . '" needs min() and max().');
                }
                $this->fields[$pattern] = $element;
                continue;
            }
            if ($element instanceof Repeater) {
                $this->declare($level, $element->name());
                if ($depth + 1 > $this->limits->maxRepeaterDepth) {
                    throw new InvalidDefinitionException(sprintf('Repeaters can be nested at most %d levels deep (Limits::maxRepeaterDepth).', $this->limits->maxRepeaterDepth));
                }
                if ($element->maximum() > $this->limits->maxRepeaterItems) {
                    throw new InvalidDefinitionException(sprintf('The repeater "%s" allows more than %d items (Limits::maxRepeaterItems).', $element->name(), $this->limits->maxRepeaterItems));
                }
                $pattern = self::join($level, $element->name());
                $this->repeaters[$pattern] = $element;
                $this->levels[$pattern . '.*'] ??= [];
                $this->index($element->elements(), $pattern . '.*', $depth + 1);
                continue;
            }
            if ($element instanceof AbstractContainer) {
                $this->index($element->elements(), $level, $depth);
                continue;
            }
            throw new InvalidDefinitionException('Unsupported form element: ' . get_debug_type($element) . '.');
        }
    }

    private function declare(string $level, string $name): void
    {
        $this->levels[$level] ??= [];
        if (in_array($name, $this->levels[$level], true)) {
            throw new InvalidDefinitionException('The name "' . self::join($level, $name) . '" is declared twice.');
        }
        $this->levels[$level][] = $name;
    }

    private function checkConditions(): void
    {
        foreach ($this->fields as $pattern => $field) {
            if ($field instanceof PasswordField && $field->confirmationName() !== null) {
                $sibling = self::sibling($pattern, $field->confirmationName());
                if (!isset($this->fields[$sibling]) || !$this->fields[$sibling] instanceof PasswordField) {
                    throw new InvalidDefinitionException('The confirmed password "' . $pattern . '" needs a password field "' . $sibling . '" next to it.');
                }
                $this->confirmations[$sibling] = true;
            }
            $condition = $field->options()->condition();
            if ($condition === null) {
                continue;
            }
            $seen = [$pattern => true];
            $current = $field;
            $currentPattern = $pattern;
            while (($next = $current->options()->condition()) !== null) {
                $target = self::sibling($currentPattern, $next->field);
                if (!isset($this->fields[$target])) {
                    throw new InvalidDefinitionException('The condition of "' . $currentPattern . '" names "' . $next->field . '", which is not a field of the same level.');
                }
                if (isset($seen[$target])) {
                    throw new InvalidDefinitionException('The conditions of "' . $pattern . '" form a cycle.');
                }
                $seen[$target] = true;
                $currentPattern = $target;
                $current = $this->fields[$target];
            }
        }
    }

    /** Pattern of a sibling field ("contatos.*.tipo" + "numero" -> "contatos.*.numero"). */
    public static function sibling(string $pattern, string $name): string
    {
        $cut = strrpos($pattern, '.');

        return $cut === false ? $name : substr($pattern, 0, $cut) . '.' . $name;
    }

    private static function join(string $level, string $name): string
    {
        return $level === '' ? $name : $level . '.' . $name;
    }
}
