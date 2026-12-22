<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Text\Text;

/**
 * What a form shows: display values by concrete path, errors, repeater item counts and a notice.
 *
 * Built from application data (FormState::fromData(), for edit forms) or by the processor after a
 * submission. Sensitive values (passwords, fields marked sensitive()) and files are never part of a state.
 */
final class FormState
{
    /**
     * @param array<string, string|list<string>|bool|null> $values
     * @param array<string, int> $itemCounts
     */
    private function __construct(
        private readonly bool $submitted,
        private readonly array $values,
        private readonly ErrorBag $errors,
        private readonly array $itemCounts,
        private readonly bool $filesDiscarded,
        private readonly ?Text $notice,
    ) {
    }

    /** Nothing submitted, nothing supplied: every field shows its initial() value. */
    public static function empty(): self
    {
        return new self(false, [], ErrorBag::none(), [], false, null);
    }

    /**
     * Display state of application data (an edit form): $data is keyed like the validated data, with lists of
     * item arrays for repeaters. Keys not declared by the form are ignored; sensitive fields are never shown.
     *
     * @param array<mixed> $data
     */
    public static function fromData(FormDefinition $form, array $data, string $locale = 'en'): self
    {
        $values = [];
        $counts = [];
        self::collect($form, $form->elements(), '', '', $data, $locale, $values, $counts);

        return new self(false, $values, ErrorBag::none(), $counts, false, null);
    }

    /**
     * @param array<string, string|list<string>|bool|null> $values
     * @param array<string, int> $itemCounts
     *
     * @internal used by FormProcessor
     */
    public static function afterSubmission(array $values, ErrorBag $errors, array $itemCounts, bool $filesDiscarded, ?Text $notice): self
    {
        return new self(true, $values, $errors, $itemCounts, $filesDiscarded, $notice);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted;
    }

    public function has(string $path): bool
    {
        return array_key_exists($path, $this->values);
    }

    /** @return string|list<string>|bool|null */
    public function value(string $path): string|array|bool|null
    {
        return $this->values[$path] ?? null;
    }

    /** @return array<string, string|list<string>|bool|null> */
    public function values(): array
    {
        return $this->values;
    }

    public function errors(): ErrorBag
    {
        return $this->errors;
    }

    /** Items of a repeater (concrete path), or null when the state does not know it. */
    public function itemCount(string $path): ?int
    {
        return $this->itemCounts[$path] ?? null;
    }

    /** @return array<string, int> */
    public function itemCounts(): array
    {
        return $this->itemCounts;
    }

    /** True when the submission carried files that the user must select again. */
    public function filesDiscarded(): bool
    {
        return $this->filesDiscarded;
    }

    /** Message shown above the form (a rejected submission). */
    public function notice(): ?Text
    {
        return $this->notice;
    }

    /**
     * Add an error found by the application after validation (an e-mail already registered, a stock
     * shortage...). $path is a concrete field path, or "" for the whole form.
     */
    public function withError(string $path, string $message, string $code = 'invalid'): self
    {
        return new self(true, $this->values, $this->errors->with(new FieldError($path, $code, $message)), $this->itemCounts, $this->filesDiscarded, $this->notice);
    }

    /**
     * @param list<ElementInterface> $elements
     * @param array<mixed> $data
     * @param array<string, string|list<string>|bool|null> $values
     * @param array<string, int> $counts
     */
    private static function collect(FormDefinition $form, array $elements, string $level, string $prefix, array $data, string $locale, array &$values, array &$counts): void
    {
        foreach ($elements as $element) {
            if ($element instanceof FieldInterface) {
                $pattern = $level === '' ? $element->name() : $level . '.' . $element->name();
                $field = $form->resolve($pattern, $element);
                if (array_key_exists($field->name(), $data) && !$field->options()->isSensitive()) {
                    $values[self::join($prefix, $field->name())] = $field->displayValue($data[$field->name()], $locale);
                }
            } elseif ($element instanceof Repeater) {
                $pattern = $level === '' ? $element->name() : $level . '.' . $element->name();
                $path = self::join($prefix, $element->name());
                $items = $data[$element->name()] ?? null;
                if (!is_array($items)) {
                    continue;
                }
                $items = array_slice(array_values($items), 0, $element->maximum());
                $counts[$path] = count($items);
                foreach ($items as $index => $item) {
                    if (is_array($item)) {
                        self::collect($form, $element->elements(), $pattern . '.*', $path . '.' . $index, $item, $locale, $values, $counts);
                    }
                }
            } elseif ($element instanceof AbstractContainer) {
                self::collect($form, $element->elements(), $level, $prefix, $data, $locale, $values, $counts);
            }
        }
    }

    private static function join(string $prefix, string $name): string
    {
        return $prefix === '' ? $name : $prefix . '.' . $name;
    }
}