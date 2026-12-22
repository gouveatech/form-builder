<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Exception\InvalidStateException;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\Validator\Rule;

/**
 * Base of every built-in field, with the fluent and immutable definition API: each call returns a modified copy.
 */
abstract class AbstractField implements FieldInterface
{
    private FieldOptions $options;

    public function __construct(private readonly string $name)
    {
        Names::assertField($name);
        $this->options = $this->defaults(FieldOptions::labelled(Text::of(ucfirst(str_replace('_', ' ', $name)))));
    }

    final public function name(): string
    {
        return $this->name;
    }

    final public function options(): FieldOptions
    {
        return $this->options;
    }

    final public function span(): int
    {
        return $this->options->span();
    }

    public function shape(): InputShape
    {
        return InputShape::Scalar;
    }

    /** @return list<string|Rule|object> */
    public function validationRules(): array
    {
        return [...$this->baseRules(), ...$this->options->rules()];
    }

    /** @return string|list<string>|bool|null */
    public function displayValue(mixed $value, string $locale): string|array|bool|null
    {
        if ($value === null || is_string($value) || is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_array($value) && array_is_list($value)) {
            $list = [];
            foreach ($value as $item) {
                if (!is_string($item) && !is_int($item)) {
                    throw new InvalidStateException('The value of "' . $this->name . '" must be a list of strings.');
                }
                $list[] = (string) $item;
            }

            return $list;
        }
        throw new InvalidStateException('The value of "' . $this->name . '" must be a string, an integer, a boolean or a list of strings (floats are refused).');
    }

    public function label(string|Text $label): static
    {
        return $this->withOptions($this->options->withLabel(Text::from($label)));
    }

    public function hint(string|Text|null $hint): static
    {
        return $this->withOptions($this->options->withHint($hint === null ? null : Text::from($hint)));
    }

    public function placeholder(string|Text|null $placeholder): static
    {
        return $this->withOptions($this->options->withPlaceholder($placeholder === null ? null : Text::from($placeholder)));
    }

    /** @param string|int|bool|array<mixed>|null $value */
    public function initial(string|int|bool|array|null $value): static
    {
        return $this->withOptions($this->options->withInitial($value));
    }

    public function required(bool $required = true): static
    {
        return $this->withOptions($this->options->withRequired($required));
    }

    /** Shown but never taken from the request: the submitted value is ignored and not returned. */
    public function readonly(bool $readonly = true): static
    {
        return $this->withOptions($this->options->withReadonly($readonly));
    }

    /** Shown disabled and never taken from the request. */
    public function disabled(bool $disabled = true): static
    {
        return $this->withOptions($this->options->withDisabled($disabled));
    }

    /** Never shown back after a submission (documents, codes, secrets). Passwords are always sensitive. */
    public function sensitive(): static
    {
        return $this->withOptions($this->options->withSensitive(true));
    }

    /** Keep the label for assistive technology only. */
    public function hideLabel(bool $hidden = true): static
    {
        return $this->withOptions($this->options->withHiddenLabel($hidden));
    }

    public function autocomplete(?string $tokens): static
    {
        return $this->withOptions($this->options->withAutocomplete($tokens));
    }

    /** @param array<mixed> $attributes */
    public function attributes(array $attributes): static
    {
        return $this->withOptions($this->options->withAttributes($attributes));
    }

    public function message(string $code, string|Text $message): static
    {
        return $this->withOptions($this->options->withMessage($code, Text::from($message)));
    }

    /**
     * Rule strings ("max:120") and Rule objects, including Rules::callback(). Presence is declared with required().
     * The parameter contract is kept compatible with Form Builder 0.1.0 custom-field overrides.
     *
     * @param string|Rule ...$rules
     */
    public function rules(string|Rule ...$rules): static
    {
        return $this->withOptions($this->options->withRules(array_values($rules)));
    }

    /**
     * Opaque rule values returned by GouveaTech\Validator\Rules (regex, in, notIn and dateFormat).
     * Each value is checked through the Validator's public Schema API; unrelated objects are refused.
     *
     * @param object ...$rules
     */
    public function validatorRules(object ...$rules): static
    {
        return $this->withOptions($this->options->withRules(array_values($rules)));
    }

    /** Columns spanned in the 12-column form grid (narrow containers stack fields automatically). */
    public function columns(int $span): static
    {
        return $this->withOptions($this->options->withSpan($span));
    }

    public function visibleWhen(Condition $condition): static
    {
        if ($condition->field === $this->name) {
            throw new InvalidDefinitionException('A field cannot depend on itself.');
        }

        return $this->withOptions($this->options->withCondition($condition));
    }

    /** @return list<string|Rule|object> */
    protected function baseRules(): array
    {
        return [];
    }

    /** Default options of the concrete field, applied once by the constructor. */
    protected function defaults(FieldOptions $options): FieldOptions
    {
        return $options;
    }

    protected function withOptions(FieldOptions $options): static
    {
        $copy = clone $this;
        $copy->options = $options;

        return $copy;
    }

    /** Error for a value that is not a string where one was expected (used by custom fields too). */
    protected static function typeError(): Normalized
    {
        return Normalized::invalid('invalid_type', null);
    }
}
