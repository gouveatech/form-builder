<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Exception\CsrfConfigurationException;
use GouveaTech\FormBuilder\Field\AbstractToggleField;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\InputShape;
use GouveaTech\FormBuilder\Field\NormalizationContext;
use GouveaTech\FormBuilder\Field\Normalized;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Layout\AbstractContainer;
use GouveaTech\FormBuilder\Layout\ElementInterface;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\FormBuilder\Text\DefaultTextResolver;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Text\TextResolverInterface;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Validator\Options;
use GouveaTech\Validator\Schema;

/**
 * One processing run: walks the definition against the request once and keeps what the processor needs.
 *
 * @internal
 */
final class Run
{
    /** @var array<string, mixed> */
    private array $data = [];
    /** @var array<mixed> */
    private array $validatorData = [];
    /** @var array<string, FieldInterface> */
    private array $validatable = [];
    /** @var list<array{0: string, 1: FieldInterface|Repeater, 2: string, 3: array<string, string|int>}> */
    private array $problems = [];
    /** @var array<string, string|list<string>|bool|null> */
    private array $values = [];
    /** @var array<string, int> */
    private array $counts = [];
    /** @var list<string> */
    private array $order = [];
    /** @var array<string, true> */
    private array $paths = [];
    private bool $filesReceived = false;

    public function __construct(
        private readonly FormDefinition $form,
        private readonly ProcessOptions $options,
        private readonly NormalizationContext $context,
    ) {
    }

    /**
     * @param list<ElementInterface> $elements
     * @param array<mixed> $source
     * @param array<mixed> $files
     */
    public function walk(array $elements, string $level, string $prefix, array $source, array $files): void
    {
        $this->data = $this->level($elements, $level, $prefix, $source, $files, $this->options->initial, $this->validatorData);
    }

    /**
     * @param list<ElementInterface> $elements
     * @param array<mixed> $source
     * @param array<mixed> $files
     * @param array<mixed> $initial
     * @param array<mixed> $validator
     * @return array<string, mixed>
     */
    private function level(array $elements, string $level, string $prefix, array $source, array $files, array $initial, array &$validator): array
    {
        $entries = [];
        foreach (self::flatten($elements) as $element) {
            $name = $element instanceof Repeater ? $element->name() : $element->name();
            $pattern = $level === '' ? $name : $level . '.' . $name;
            $path = $prefix === '' ? $name : $prefix . '.' . $name;
            if (!$this->options->access->canView($pattern)) {
                continue;
            }
            if ($element instanceof Repeater) {
                $entries[$name] = ['repeater', $element, $pattern, $path, null, $this->options->access->canEdit($pattern)];
                continue;
            }
            $field = $this->form->resolve($pattern, $element);
            $editable = $field->options()->isWritable() && $this->options->access->canEdit($pattern);
            $normalized = $editable ? $this->normalize($field, $source, $files) : null;
            $entries[$name] = ['field', $field, $pattern, $path, $normalized, $editable];
        }

        $data = [];
        $visible = [];
        foreach ($entries as $name => $entry) {
            [$kind, $element, $pattern, $path, $normalized, $editable] = $entry;
            $this->order[] = $path;
            $this->paths[$path] = true;
            if ($kind === 'repeater') {
                /** @var Repeater $element */
                if ($editable) {
                    $items = $this->repeater($element, $pattern, $path, $source[$name] ?? null, is_array($files[$name] ?? null) ? $files[$name] : [], is_array($initial[$name] ?? null) ? $initial[$name] : [], $validator);
                    $data[$name] = $items;
                } else {
                    $this->counts[$path] = is_array($initial[$name] ?? null) ? min(count($initial[$name]), $element->maximum()) : 0;
                }
                continue;
            }
            /** @var FieldInterface $element */
            if (!$this->isVisible($name, $entries, $initial, $visible, 0)) {
                if ($normalized !== null && !$element->options()->isSensitive()) {
                    $this->values[$path] = $normalized->display;
                }
                continue;
            }
            if (!$editable || $normalized === null) {
                if (array_key_exists($name, $initial) && !$element->options()->isSensitive()) {
                    $this->values[$path] = $element->displayValue($initial[$name], $this->options->locale);
                }
                continue;
            }
            if (!$element->options()->isSensitive()) {
                $this->values[$path] = $normalized->display;
            }
            if (!$normalized->isValid()) {
                $this->problems[] = [$path, $element, (string) $normalized->error, $normalized->parameters];
                continue;
            }
            $required = $element->options()->isRequired();
            if ($normalized->empty || ($element instanceof AbstractToggleField && $normalized->value === false)) {
                if ($required) {
                    $this->problems[] = [$path, $element, $element instanceof AbstractToggleField ? 'accepted' : 'required', []];
                    continue;
                }
            }
            $value = $normalized->empty ? self::emptyValue($element) : $normalized->value;
            if ($this->form->isConfirmation($pattern)) {
                if ($value !== null) {
                    $validator[$name] = $value;
                }
                continue;
            }
            $data[$name] = $value;
            if ($value !== null && $value !== [] && !$value instanceof UploadedFile && !(is_array($value) && ($value[0] ?? null) instanceof UploadedFile)) {
                $validator[$name] = $value;
                $this->validatable[$pattern] = $element;
            }
        }

        return $data;
    }

    /**
     * @param array<mixed> $files
     * @param array<mixed> $initial
     * @param array<mixed> $validator
     * @return list<array<string, mixed>>
     */
    private function repeater(Repeater $repeater, string $pattern, string $path, mixed $raw, array $files, array $initial, array &$validator): array
    {
        if ($raw === null) {
            $raw = [];
        }
        if (!is_array($raw)) {
            $this->problems[] = [$path, $repeater, 'invalid_type', []];
            $this->counts[$path] = 0;

            return [];
        }
        $keys = [];
        foreach (array_keys($raw) as $key) {
            if (!is_int($key) || $key < 0 || $key >= Limits::ABSOLUTE_MAX_REPEATER_ITEMS || !is_array($raw[$key])) {
                $this->problems[] = [$path, $repeater, 'invalid_type', []];
                $this->counts[$path] = 0;

                return [];
            }
            $keys[] = $key;
        }
        sort($keys);
        $count = count($keys);
        if ($count > $repeater->maximum()) {
            $this->problems[] = [$path, $repeater, 'too_many_items', ['max' => $repeater->maximum()]];
            $keys = array_slice($keys, 0, $repeater->maximum());
        } elseif ($count < $repeater->minimum()) {
            $this->problems[] = [$path, $repeater, 'too_few_items', ['min' => $repeater->minimum()]];
        }
        $this->counts[$path] = count($keys);
        $items = [];
        $validator[$repeater->name()] = [];
        foreach ($keys as $index => $key) {
            /** @var array<mixed> $item */
            $item = $raw[$key];
            $itemFiles = is_array($files[$key] ?? null) ? $files[$key] : [];
            $itemInitial = is_array($initial[$key] ?? null) ? $initial[$key] : [];
            $itemValidator = [];
            $items[] = $this->level($repeater->elements(), $pattern . '.*', $path . '.' . $index, $item, $itemFiles, $itemInitial, $itemValidator);
            $validator[$repeater->name()][$index] = $itemValidator;
        }

        return $items;
    }

    /**
     * @param array<mixed> $source
     * @param array<mixed> $files
     */
    private function normalize(FieldInterface $field, array $source, array $files): Normalized
    {
        $name = $field->name();
        $raw = match ($field->shape()) {
            InputShape::Scalar => $source[$name] ?? null,
            InputShape::List => $source[$name] ?? null,
            InputShape::File, InputShape::Files => $files[$name] ?? null,
        };
        $valid = match ($field->shape()) {
            InputShape::Scalar => $raw === null || is_string($raw),
            InputShape::List => $raw === null || (is_array($raw) && self::allStrings($raw)),
            InputShape::File => $raw === null || $raw instanceof UploadedFile,
            InputShape::Files => $raw === null || (is_array($raw) && self::allFiles($raw)),
        };
        if (!$valid) {
            return Normalized::invalid('invalid_type', null);
        }
        if ($field->shape() === InputShape::List && is_array($raw)) {
            $raw = array_values($raw);
        }
        if ($field->shape() === InputShape::Files && is_array($raw)) {
            $raw = array_values($raw);
        }
        if ($raw instanceof UploadedFile && !$raw->isMissing()) {
            $this->filesReceived = true;
        }
        if (is_array($raw) && $field->shape() === InputShape::Files) {
            foreach ($raw as $file) {
                if ($file instanceof UploadedFile && !$file->isMissing()) {
                    $this->filesReceived = true;
                }
            }
        }

        return $field->normalize($raw, $this->context);
    }

    /**
     * @param array<string, array{0: string, 1: FieldInterface|Repeater, 2: string, 3: string, 4: ?Normalized, 5: bool}> $entries
     * @param array<mixed> $initial
     * @param array<string, bool> $memo
     */
    private function isVisible(string $name, array $entries, array $initial, array &$memo, int $depth): bool
    {
        if (isset($memo[$name])) {
            return $memo[$name];
        }
        $entry = $entries[$name] ?? null;
        if ($entry === null || $entry[0] !== 'field' || $depth > 64) {
            return false;
        }
        /** @var FieldInterface $field */
        $field = $entry[1];
        $condition = $field->options()->condition();
        if ($condition === null) {
            return $memo[$name] = true;
        }
        $sibling = $entries[$condition->field] ?? null;
        if ($sibling === null || $sibling[0] !== 'field' || !$this->isVisible($condition->field, $entries, $initial, $memo, $depth + 1)) {
            return $memo[$name] = false;
        }
        if ($sibling[5]) {
            $normalized = $sibling[4];
            $value = $normalized !== null && $normalized->isValid() && !$normalized->empty ? $normalized->value : null;
        } else {
            $siblingField = $sibling[1];
            $value = $initial[$condition->field] ?? ($siblingField instanceof FieldInterface ? $siblingField->options()->initial() : null);
            if (is_string($value) && $siblingField instanceof AbstractToggleField) {
                $value = $value === $siblingField->valueWhenChecked();
            }
        }

        return $memo[$name] = $condition->matches($value);
    }

    public function repeaterAction(string $raw): ?RepeaterAction
    {
        if (preg_match('/\A(add|remove):([a-z][a-z0-9_]{0,63}(?:\.[0-9]{1,3}\.[a-z][a-z0-9_]{0,63})*)(?:\.([0-9]{1,3}))?\z/D', $raw, $m) !== 1) {
            return null;
        }
        $operation = $m[1];
        $path = $m[2];
        $index = isset($m[3]) ? (int) $m[3] : null;
        $pattern = Names::pattern($path);
        $repeater = $this->form->repeater($pattern);
        if ($repeater === null || !$this->options->access->canEdit($pattern) || !isset($this->counts[$path])) {
            return null;
        }
        $count = $this->counts[$path];
        if ($operation === RepeaterAction::ADD) {
            if ($index !== null || $count >= $repeater->maximum()) {
                return null;
            }
            $this->counts[$path] = $count + 1;

            return new RepeaterAction(RepeaterAction::ADD, $path, null);
        }
        if ($index === null || $index >= $count || $count <= $repeater->minimum()) {
            return null;
        }
        $this->removeItem($path, $index);

        return new RepeaterAction(RepeaterAction::REMOVE, $path, $index);
    }

    private function removeItem(string $path, int $index): void
    {
        $this->values = self::shift($this->values, $path . '.', $index);
        $this->counts = self::shift($this->counts, $path . '.', $index);
        $this->counts[$path] = max(0, ($this->counts[$path] ?? 1) - 1);
    }

    /**
     * Drop item $index of a repeater and renumber the following items in a map keyed by concrete path.
     *
     * @template T
     * @param array<string, T> $map
     * @return array<string, T>
     */
    private static function shift(array $map, string $base, int $index): array
    {
        $moved = [];
        foreach ($map as $key => $value) {
            if (!str_starts_with($key, $base)) {
                $moved[$key] = $value;
                continue;
            }
            $rest = substr($key, strlen($base));
            $dot = strpos($rest, '.');
            $itemIndex = (int) ($dot === false ? $rest : substr($rest, 0, $dot));
            $tail = $dot === false ? '' : substr($rest, $dot);
            if ($itemIndex === $index) {
                continue;
            }
            $moved[$base . ($itemIndex > $index ? $itemIndex - 1 : $itemIndex) . $tail] = $value;
        }

        return $moved;
    }

    public function state(ErrorBag $errors, bool $filesDiscarded, ?Text $notice): FormState
    {
        /** @var array<string, int> $counts */
        $counts = $this->counts;

        return FormState::afterSubmission($this->values, $errors, $counts, $filesDiscarded, $notice);
    }

    public function filesReceived(): bool
    {
        return $this->filesReceived;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    /** @return array<mixed> */
    public function validatorData(): array
    {
        return $this->validatorData;
    }

    /** @return array<string, FieldInterface> */
    public function validatable(): array
    {
        return $this->validatable;
    }

    /** @return list<array{0: string, 1: FieldInterface|Repeater, 2: string, 3: array<string, string|int>}> */
    public function problems(): array
    {
        return $this->problems;
    }

    /** @return list<string> */
    public function order(): array
    {
        return $this->order;
    }

    public function hasConcretePath(string $path): bool
    {
        return isset($this->paths[$path]);
    }

    private static function emptyValue(FieldInterface $field): mixed
    {
        return match ($field->shape()) {
            InputShape::List, InputShape::Files => [],
            default => $field instanceof AbstractToggleField ? false : null,
        };
    }

    /**
     * @param list<ElementInterface> $elements
     * @return list<FieldInterface|Repeater>
     */
    private static function flatten(array $elements): array
    {
        $flat = [];
        foreach ($elements as $element) {
            if ($element instanceof FieldInterface || $element instanceof Repeater) {
                $flat[] = $element;
            } elseif ($element instanceof AbstractContainer) {
                $flat = [...$flat, ...self::flatten($element->elements())];
            }
        }

        return $flat;
    }

    /** @param array<mixed> $values */
    private static function allStrings(array $values): bool
    {
        foreach ($values as $value) {
            if (!is_string($value)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<mixed> $values */
    private static function allFiles(array $values): bool
    {
        foreach ($values as $value) {
            if (!$value instanceof UploadedFile) {
                return false;
            }
        }

        return true;
    }
}