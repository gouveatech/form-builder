<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Config;

use Closure;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\AbstractDecimalField;
use GouveaTech\FormBuilder\Field\AbstractMultiChoiceField;
use GouveaTech\FormBuilder\Field\AbstractTemporalField;
use GouveaTech\FormBuilder\Field\AbstractTextField;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\FormBuilder\Field\IntegerField;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;

/**
 * Field types usable from structured configuration ("field": "cpf"). The factories are PHP code registered by
 * the application; configuration only names a registered type and passes plain data to it.
 */
final class FieldTypeRegistry
{
    /** @param array<string, Closure(string, ConfigReader): FieldInterface> $factories */
    private function __construct(private readonly array $factories)
    {
    }

    public static function defaults(): self
    {
        return new self([
            'text' => static fn (string $n, ConfigReader $c): FieldInterface => self::lengths(Field::text($n), $c),
            'email' => static fn (string $n, ConfigReader $c): FieldInterface => self::lengths(Field::email($n), $c),
            'password' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = self::lengths(Field::password($n), $c);
                $field = $c->bool('newPassword') ? $field->newPassword() : $field;

                return $c->bool('confirmed') ? $field->confirmed() : $field;
            },
            'telephone' => static fn (string $n, ConfigReader $c): FieldInterface => self::lengths(Field::telephone($n), $c),
            'url' => static fn (string $n, ConfigReader $c): FieldInterface => self::lengths(Field::url($n), $c),
            'textarea' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = self::lengths(Field::textarea($n), $c);
                $rows = $c->int('rows');
                $field = $rows === null ? $field : $field->rows($rows);

                return $c->bool('counter') ? $field->withCounter() : $field;
            },
            'hidden' => static fn (string $n, ConfigReader $c): FieldInterface => self::lengths(Field::hidden($n), $c),
            'color' => static fn (string $n, ConfigReader $c): FieldInterface => Field::color($n),
            'integer' => static fn (string $n, ConfigReader $c): FieldInterface => self::integerBounds(Field::integer($n), $c),
            'range' => static function (string $n, ConfigReader $c): FieldInterface {
                $min = $c->int('min');
                $max = $c->int('max');
                if ($min === null || $max === null) {
                    throw new InvalidDefinitionException($c->where() . ': a range needs "min" and "max".');
                }
                $field = Field::range($n, $min, $max);
                $step = $c->int('step');

                return $step === null ? $field : $field->step($step);
            },
            'number' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = self::decimal(Field::number($n), $c);
                $step = $c->string('step');

                return $step === null ? $field : $field->step($step);
            },
            'decimal' => static fn (string $n, ConfigReader $c): FieldInterface => self::decimal(Field::decimal($n), $c),
            'money' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = self::decimal(Field::money($n, $c->string('currency', 'BRL') ?? 'BRL'), $c);

                return $c->bool('allowNegative') ? $field->allowNegative() : $field;
            },
            'date' => static fn (string $n, ConfigReader $c): FieldInterface => self::temporal(Field::date($n), $c),
            'datetime' => static fn (string $n, ConfigReader $c): FieldInterface => self::temporal(Field::dateTime($n), $c),
            'time' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = Field::time($n);
                $field = $c->bool('withSeconds') ? $field->withSeconds() : $field;

                return self::temporal($field, $c);
            },
            'select' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = Field::select($n, self::options($c));
                $empty = $c->text('emptyOption');

                return $empty === null ? $field : $field->emptyOption($empty);
            },
            'multiselect' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = self::selection(Field::multiSelect($n, self::options($c)), $c);
                $size = $c->int('size');

                return $size === null ? $field : $field->size($size);
            },
            'radio_group' => static fn (string $n, ConfigReader $c): FieldInterface => Field::radioGroup($n, self::options($c))->inline($c->bool('inline')),
            'checkbox_group' => static fn (string $n, ConfigReader $c): FieldInterface => self::selection(Field::checkboxGroup($n, self::options($c))->inline($c->bool('inline')), $c),
            'checkbox' => static function (string $n, ConfigReader $c): FieldInterface {
                $value = $c->string('checkedValue');

                return $value === null ? Field::checkbox($n) : Field::checkbox($n)->checkedValue($value);
            },
            'switch' => static function (string $n, ConfigReader $c): FieldInterface {
                $field = Field::switch($n);
                $on = $c->text('onText');
                $off = $c->text('offText');

                return $on !== null && $off !== null ? $field->stateTexts($on, $off) : $field;
            },
            'file' => static fn (string $n, ConfigReader $c): FieldInterface => Field::file($n, self::upload($c)),
            'files' => static fn (string $n, ConfigReader $c): FieldInterface => Field::files($n, self::upload($c)),
            'cpf' => static fn (string $n, ConfigReader $c): FieldInterface => Field::cpf($n),
            'cnpj' => static fn (string $n, ConfigReader $c): FieldInterface => Field::cnpj($n),
            'cep' => static fn (string $n, ConfigReader $c): FieldInterface => Field::cep($n),
            'phone_br' => static fn (string $n, ConfigReader $c): FieldInterface => Field::brazilianPhone($n),
        ]);
    }

    /**
     * Register a custom type. The factory receives the field name and a reader of the remaining keys of the
     * node; it must read every type-specific key it accepts.
     *
     * @param Closure(string, ConfigReader): FieldInterface $factory
     */
    public function with(string $type, Closure $factory): self
    {
        if (preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $type) !== 1) {
            throw new InvalidDefinitionException('Field types are lowercase words.');
        }
        $factories = $this->factories;
        $factories[$type] = $factory;

        return new self($factories);
    }

    public function create(string $type, string $name, ConfigReader $config): FieldInterface
    {
        if (!isset($this->factories[$type])) {
            throw new InvalidDefinitionException($config->where() . ': unknown field type "' . (preg_match('/\A[a-z0-9_]{1,32}\z/D', $type) === 1 ? $type : '?') . '".');
        }

        return ($this->factories[$type])($name, $config);
    }

    /**
     * @template T of AbstractTextField
     * @param T $field
     * @return T
     */
    private static function lengths(AbstractTextField $field, ConfigReader $c): AbstractTextField
    {
        $max = $c->int('maxLength');
        $min = $c->int('minLength');
        $field = $max === null ? $field : $field->maxLength($max);

        return $min === null ? $field : $field->minLength($min);
    }

    private static function integerBounds(IntegerField $field, ConfigReader $c): IntegerField
    {
        return $field->min($c->int('min'))->max($c->int('max'));
    }

    /**
     * @template T of AbstractDecimalField
     * @param T $field
     * @return T
     */
    private static function decimal(AbstractDecimalField $field, ConfigReader $c): AbstractDecimalField
    {
        $scale = $c->int('scale');
        $field = $scale === null ? $field : $field->scale($scale);
        $field = $field->min($c->string('min'))->max($c->string('max'));

        return $c->bool('unsigned') ? $field->unsigned() : $field;
    }

    /**
     * @template T of AbstractTemporalField
     * @param T $field
     * @return T
     */
    private static function temporal(AbstractTemporalField $field, ConfigReader $c): AbstractTemporalField
    {
        return $field->min($c->string('min'))->max($c->string('max'));
    }

    /**
     * @template T of AbstractMultiChoiceField
     * @param T $field
     * @return T
     */
    private static function selection(AbstractMultiChoiceField $field, ConfigReader $c): AbstractMultiChoiceField
    {
        $min = $c->int('minSelected');
        $field = $min === null ? $field : $field->minSelected($min);

        return $field->maxSelected($c->int('maxSelected'));
    }

    /** @return array<string, string> */
    private static function options(ConfigReader $c): array
    {
        $options = [];
        foreach ($c->array('options') ?? [] as $value => $label) {
            if (!is_string($label)) {
                throw new InvalidDefinitionException($c->where() . ': options are value => label strings.');
            }
            $options[(string) $value] = $label;
        }

        return $options;
    }

    private static function upload(ConfigReader $c): UploadRules
    {
        $node = $c->array('upload');
        if ($node === null) {
            throw new InvalidDefinitionException($c->where() . ': file fields need "upload" rules.');
        }
        $reader = new ConfigReader($node, $c->where() . '.upload');
        $types = [];
        foreach ($reader->strings('types') as $type) {
            $types[] = match ($type) {
                'pdf' => FileType::pdf(),
                'png' => FileType::png(),
                'jpeg' => FileType::jpeg(),
                'gif' => FileType::gif(),
                'webp' => FileType::webp(),
                'text' => FileType::text(),
                'csv' => FileType::csv(),
                default => throw new InvalidDefinitionException($reader->where() . ': unknown file type "' . (preg_match('/\A[a-z]{1,10}\z/D', $type) === 1 ? $type : '?') . '".'),
            };
        }
        if ($types === []) {
            throw new InvalidDefinitionException($reader->where() . ': list the accepted "types".');
        }
        $rules = UploadRules::accept(...$types);
        $maxBytes = $reader->int('maxBytes');
        $maxFiles = $reader->int('maxFiles');
        $reader->finish();
        $rules = $maxBytes === null ? $rules : $rules->maxBytes($maxBytes);

        return $maxFiles === null ? $rules : $rules->maxFiles($maxFiles);
    }
}