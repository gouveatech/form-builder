<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\Ui\Exception\UiException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Validator\Exception\InvalidSchemaException;
use GouveaTech\Validator\Rule;
use GouveaTech\Validator\Schema;

/**
 * Options shared by every field. Immutable: each with*() returns a copy, so one field definition can be reused
 * by several forms without one form changing another.
 */
final class FieldOptions
{
    /** Presence is declared with required(); these rules are refused in withRules() to keep one source of truth. */
    private const PRESENCE_RULES = ['required', 'present', 'nullable', 'optional'];

    private ?Text $hint = null;
    private ?Text $placeholder = null;
    /** @var string|int|bool|list<string>|null */
    private string|int|bool|array|null $initial = null;
    private bool $required = false;
    private bool $readonly = false;
    private bool $disabled = false;
    private bool $sensitive = false;
    private bool $hideLabel = false;
    private ?string $autocomplete = null;
    /** @var array<string, string|bool> */
    private array $attributes = [];
    /** @var array<string, Text> */
    private array $messages = [];
    /** @var list<string|Rule|object> */
    private array $rules = [];
    private int $span = 12;
    private ?Condition $condition = null;

    private function __construct(private Text $label)
    {
    }

    public static function labelled(Text $label): self
    {
        return new self($label);
    }

    public function label(): Text
    {
        return $this->label;
    }

    public function hint(): ?Text
    {
        return $this->hint;
    }

    public function placeholder(): ?Text
    {
        return $this->placeholder;
    }

    /** @return string|int|bool|list<string>|null */
    public function initial(): string|int|bool|array|null
    {
        return $this->initial;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function isReadonly(): bool
    {
        return $this->readonly;
    }

    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /** Sensitive values (passwords, tokens) are never shown back in the control, whatever happens. */
    public function isSensitive(): bool
    {
        return $this->sensitive;
    }

    public function isLabelHidden(): bool
    {
        return $this->hideLabel;
    }

    public function autocomplete(): ?string
    {
        return $this->autocomplete;
    }

    /** @return array<string, string|bool> */
    public function attributes(): array
    {
        return $this->attributes;
    }

    /** @return array<string, Text> */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return list<string|Rule|object> */
    public function rules(): array
    {
        return $this->rules;
    }

    public function span(): int
    {
        return $this->span;
    }

    public function condition(): ?Condition
    {
        return $this->condition;
    }

    /** True when submitted input may change the value: not read-only, not disabled. */
    public function isWritable(): bool
    {
        return !$this->readonly && !$this->disabled;
    }

    public function withLabel(Text $label): self
    {
        $copy = clone $this;
        $copy->label = $label;

        return $copy;
    }

    public function withHint(?Text $hint): self
    {
        $copy = clone $this;
        $copy->hint = $hint;

        return $copy;
    }

    public function withPlaceholder(?Text $placeholder): self
    {
        $copy = clone $this;
        $copy->placeholder = $placeholder;

        return $copy;
    }

    /** @param string|int|bool|array<mixed>|null $initial */
    public function withInitial(string|int|bool|array|null $initial): self
    {
        if (is_array($initial)) {
            if (!array_is_list($initial) || count($initial) > 2000) {
                throw new InvalidDefinitionException('A list initial value must be a list of at most 2000 strings.');
            }
            $strings = [];
            foreach ($initial as $item) {
                if (!is_string($item)) {
                    throw new InvalidDefinitionException('A list initial value must contain only strings.');
                }
                $strings[] = $item;
            }
            $initial = $strings;
        }
        $copy = clone $this;
        $copy->initial = $initial;

        return $copy;
    }

    public function withRequired(bool $required): self
    {
        $copy = clone $this;
        $copy->required = $required;

        return $copy;
    }

    public function withReadonly(bool $readonly): self
    {
        $copy = clone $this;
        $copy->readonly = $readonly;

        return $copy;
    }

    public function withDisabled(bool $disabled): self
    {
        $copy = clone $this;
        $copy->disabled = $disabled;

        return $copy;
    }

    public function withSensitive(bool $sensitive): self
    {
        $copy = clone $this;
        $copy->sensitive = $sensitive;

        return $copy;
    }

    public function withHiddenLabel(bool $hidden): self
    {
        $copy = clone $this;
        $copy->hideLabel = $hidden;

        return $copy;
    }

    public function withAutocomplete(?string $autocomplete): self
    {
        if ($autocomplete !== null && preg_match('/\A[a-z0-9-]{1,40}(?: [a-z0-9-]{1,40}){0,5}\z/D', $autocomplete) !== 1) {
            throw new InvalidDefinitionException('autocomplete must be a list of autofill tokens such as "email" or "shipping postal-code".');
        }
        $copy = clone $this;
        $copy->autocomplete = $autocomplete;

        return $copy;
    }

    /**
     * Extra attributes for the control, checked with the gouveatech/ui allowlist (class, title, lang, dir,
     * translate, hidden, data-* and descriptive aria-*). Event handlers, style, URLs and data-gt-* are refused.
     *
     * @param array<mixed> $attributes
     */
    public function withAttributes(array $attributes): self
    {
        foreach (array_keys($attributes) as $name) {
            if (is_string($name) && (str_starts_with($name, 'data-fb-') || str_starts_with($name, 'data-gt-'))) {
                throw new InvalidDefinitionException('The data-fb-* and data-gt-* attributes are reserved for the form builder and the UI.');
            }
        }
        try {
            $checked = Attributes::fromUser($attributes)->all();
        } catch (UiException $failure) {
            throw new InvalidDefinitionException($failure->getMessage(), 0, $failure);
        }
        $copy = clone $this;
        $copy->attributes = $checked;

        return $copy;
    }

    /** Custom message for an error code ("required", "invalid_cpf", a Validator rule such as "email"...). */
    public function withMessage(string $code, Text $message): self
    {
        if (preg_match('/\A[a-z][a-z0-9_.]{0,63}\z/D', $code) !== 1) {
            throw new InvalidDefinitionException('Message codes are lowercase rule or error codes.');
        }
        $copy = clone $this;
        $copy->messages[$code] = $message;

        return $copy;
    }

    /**
     * Extra gouveatech/validator rules applied to the normalized value: rule strings ("max:120"), Rule objects and
     * the opaque values of GouveaTech\Validator\Rules (in, notIn, regex, dateFormat). Presence rules are declared
     * with withRequired().
     *
     * @param array<mixed> $rules
     */
    public function withRules(array $rules): self
    {
        $all = $this->rules;
        foreach ($rules as $rule) {
            if (is_string($rule)) {
                foreach (explode('|', $rule) as $part) {
                    if ($part === '' || strlen($part) > 2000) {
                        throw new InvalidDefinitionException('Validation rules must be non-empty strings of at most 2000 bytes.');
                    }
                    $name = strtolower(explode(':', $part, 2)[0]);
                    if (in_array($name, self::PRESENCE_RULES, true)) {
                        throw new InvalidDefinitionException('Declare presence with required(), not with the "' . $name . '" rule.');
                    }
                }
                $all[] = $rule;
                continue;
            }
            if (!$rule instanceof Rule && !self::isValidatorRuleValue($rule)) {
                throw new InvalidDefinitionException('Rules must be rule strings, GouveaTech\\Validator\\Rule objects or values from GouveaTech\\Validator\\Rules.');
            }
            $all[] = $rule;
        }
        if (count($all) > 64) {
            throw new InvalidDefinitionException('A field accepts at most 64 rules.');
        }
        $copy = clone $this;
        $copy->rules = $all;

        return $copy;
    }

    /**
     * Rules::in(), notIn(), regex() and dateFormat() return opaque objects (the Validator types them as "object").
     * They are recognised through the Validator's public contract, by compiling a one-field schema with the value,
     * so no internal class of the Validator is referenced and any other object is refused at definition time.
     *
     * @phpstan-assert-if-true object $rule
     */
    private static function isValidatorRuleValue(mixed $rule): bool
    {
        if (!is_object($rule)) {
            return false;
        }
        try {
            Schema::make(['value' => [$rule]]);
        } catch (InvalidSchemaException) {
            return false;
        }

        return true;
    }

    public function withSpan(int $span): self
    {
        if ($span < 1 || $span > 12) {
            throw new InvalidDefinitionException('A field spans 1 to 12 columns.');
        }
        $copy = clone $this;
        $copy->span = $span;

        return $copy;
    }

    public function withCondition(?Condition $condition): self
    {
        $copy = clone $this;
        $copy->condition = $condition;

        return $copy;
    }
}
