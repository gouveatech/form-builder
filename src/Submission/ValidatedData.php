<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use DateTimeImmutable;
use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Exception\InvalidStateException;
use GouveaTech\FormBuilder\Exception\MissingIntegrationException;
use GouveaTech\FormBuilder\Exception\UnknownFieldException;
use GouveaTech\FormBuilder\Field\DateField;
use GouveaTech\FormBuilder\Field\DateTimeField;
use GouveaTech\FormBuilder\Field\MoneyField;
use GouveaTech\FormBuilder\Field\TimeField;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Support\Names;
use GouveaTech\Money\Money;

/**
 * The validated result: only declared fields that the user could see and edit, with server values (strings,
 * ints, bools, lists, canonical decimal strings, ISO dates, UploadedFile objects), never raw request data.
 *
 * Read-only, disabled, hidden-by-access, hidden-by-condition and confirmation fields are not part of it, so
 * passing toArray() to a model can never mass-assign anything the form did not offer.
 */
final class ValidatedData
{
    /** @param array<string, mixed> $data */
    public function __construct(
        private readonly FormDefinition $form,
        private readonly array $data,
        private readonly string $level = '',
    ) {
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->data);
    }

    public function get(string $name): mixed
    {
        $this->assertDeclared($name);

        return $this->data[$name] ?? null;
    }

    public function string(string $name): ?string
    {
        $value = $this->get($name);
        if ($value !== null && !is_string($value)) {
            throw new InvalidStateException('The field "' . $name . '" does not hold a string.');
        }

        return $value;
    }

    public function int(string $name): ?int
    {
        $value = $this->get($name);
        if ($value !== null && !is_int($value)) {
            throw new InvalidStateException('The field "' . $name . '" does not hold an integer.');
        }

        return $value;
    }

    public function bool(string $name): bool
    {
        $value = $this->get($name);
        if ($value !== null && !is_bool($value)) {
            throw new InvalidStateException('The field "' . $name . '" does not hold a boolean.');
        }

        return $value === true;
    }

    /** @return list<string> */
    public function list(string $name): array
    {
        $value = $this->get($name) ?? [];
        if (!is_array($value)) {
            throw new InvalidStateException('The field "' . $name . '" does not hold a list.');
        }
        $list = [];
        foreach ($value as $item) {
            if (!is_string($item)) {
                throw new InvalidStateException('The field "' . $name . '" does not hold a list of strings.');
            }
            $list[] = $item;
        }

        return $list;
    }

    /** Canonical decimal string ("1234.50") of a decimal, number or money field. */
    public function decimal(string $name): ?string
    {
        return $this->string($name);
    }

    /** Money object of a money field (needs gouveatech/money). */
    public function money(string $name): ?Money
    {
        $field = $this->form->field($this->pattern($name));
        if (!$field instanceof MoneyField) {
            throw new InvalidStateException('The field "' . $name . '" is not a money field.');
        }
        if (!class_exists(Money::class)) {
            throw new MissingIntegrationException('ValidatedData::money() needs gouveatech/money: composer require gouveatech/money.');
        }
        $amount = $this->string($name);

        return $amount === null ? null : Money::of($amount, $field->currency());
    }

    /** Date, date-time or time field as an immutable date (time fields use 1970-01-01). */
    public function date(string $name): ?DateTimeImmutable
    {
        $value = $this->string($name);
        if ($value === null) {
            return null;
        }
        $field = $this->form->field($this->pattern($name));
        $format = match (true) {
            $field instanceof DateField => '!Y-m-d',
            $field instanceof DateTimeField => '!Y-m-d\TH:i',
            $field instanceof TimeField => $field->hasSeconds() ? '!H:i:s' : '!H:i',
            default => throw new InvalidStateException('The field "' . $name . '" is not a date, date-time or time field.'),
        };
        $date = DateTimeImmutable::createFromFormat($format, $value);
        if ($date === false) {
            throw new InvalidStateException('The field "' . $name . '" does not hold a valid date.');
        }

        return $date;
    }

    public function file(string $name): ?UploadedFile
    {
        $value = $this->get($name);
        if ($value !== null && !$value instanceof UploadedFile) {
            throw new InvalidStateException('The field "' . $name . '" does not hold a file.');
        }

        return $value;
    }

    /** @return list<UploadedFile> */
    public function files(string $name): array
    {
        $value = $this->get($name) ?? [];
        if (!is_array($value)) {
            throw new InvalidStateException('The field "' . $name . '" does not hold files.');
        }
        $files = [];
        foreach ($value as $file) {
            if (!$file instanceof UploadedFile) {
                throw new InvalidStateException('The field "' . $name . '" does not hold files.');
            }
            $files[] = $file;
        }

        return $files;
    }

    /**
     * Items of a repeater, each as ValidatedData.
     *
     * @return list<self>
     */
    public function items(string $name): array
    {
        $pattern = $this->pattern($name);
        if ($this->form->repeater($pattern) === null) {
            throw new UnknownFieldException('"' . Names::describe($name) . '" is not a repeater of this form.');
        }
        $items = $this->data[$name] ?? [];
        $list = [];
        if (!is_array($items)) {
            return [];
        }
        foreach ($items as $item) {
            $list[] = new self($this->form, self::stringKeys($item), $pattern . '.*');
        }

        return $list;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    /** @return array<string, mixed> */
    private static function stringKeys(mixed $item): array
    {
        $data = [];
        foreach (is_array($item) ? $item : [] as $key => $value) {
            $data[(string) $key] = $value;
        }

        return $data;
    }

    private function pattern(string $name): string
    {
        return $this->level === '' ? $name : $this->level . '.' . $name;
    }

    private function assertDeclared(string $name): void
    {
        $pattern = $this->pattern($name);
        if (!$this->form->hasField($pattern) && $this->form->repeater($pattern) === null) {
            throw new UnknownFieldException('The form "' . $this->form->name() . '" has no field "' . Names::describe($pattern) . '".');
        }
    }
}