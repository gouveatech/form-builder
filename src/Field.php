<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder;

use GouveaTech\FormBuilder\Field\BrazilianPhoneField;
use GouveaTech\FormBuilder\Field\CepField;
use GouveaTech\FormBuilder\Field\CheckboxField;
use GouveaTech\FormBuilder\Field\CheckboxGroupField;
use GouveaTech\FormBuilder\Field\CnpjField;
use GouveaTech\FormBuilder\Field\ColorField;
use GouveaTech\FormBuilder\Field\CpfField;
use GouveaTech\FormBuilder\Field\DateField;
use GouveaTech\FormBuilder\Field\DateTimeField;
use GouveaTech\FormBuilder\Field\DecimalField;
use GouveaTech\FormBuilder\Field\EmailField;
use GouveaTech\FormBuilder\Field\FileField;
use GouveaTech\FormBuilder\Field\HiddenField;
use GouveaTech\FormBuilder\Field\IntegerField;
use GouveaTech\FormBuilder\Field\MoneyField;
use GouveaTech\FormBuilder\Field\MultipleFilesField;
use GouveaTech\FormBuilder\Field\MultiSelectField;
use GouveaTech\FormBuilder\Field\NumberField;
use GouveaTech\FormBuilder\Field\Option;
use GouveaTech\FormBuilder\Field\PasswordField;
use GouveaTech\FormBuilder\Field\RadioGroupField;
use GouveaTech\FormBuilder\Field\RangeField;
use GouveaTech\FormBuilder\Field\SelectField;
use GouveaTech\FormBuilder\Field\SwitchField;
use GouveaTech\FormBuilder\Field\TelephoneField;
use GouveaTech\FormBuilder\Field\TextareaField;
use GouveaTech\FormBuilder\Field\TextField;
use GouveaTech\FormBuilder\Field\TimeField;
use GouveaTech\FormBuilder\Field\UrlField;
use GouveaTech\FormBuilder\Text\Text;
use GouveaTech\FormBuilder\Upload\UploadRules;

/** Short constructors of the built-in fields: Field::text('nome')->required(). */
final class Field
{
    private function __construct()
    {
    }

    public static function text(string $name): TextField
    {
        return new TextField($name);
    }

    public static function email(string $name): EmailField
    {
        return new EmailField($name);
    }

    public static function password(string $name): PasswordField
    {
        return new PasswordField($name);
    }

    public static function telephone(string $name): TelephoneField
    {
        return new TelephoneField($name);
    }

    public static function url(string $name): UrlField
    {
        return new UrlField($name);
    }

    public static function number(string $name): NumberField
    {
        return new NumberField($name);
    }

    public static function integer(string $name): IntegerField
    {
        return new IntegerField($name);
    }

    public static function decimal(string $name): DecimalField
    {
        return new DecimalField($name);
    }

    public static function money(string $name, string $currency = 'BRL'): MoneyField
    {
        return new MoneyField($name, $currency);
    }

    public static function date(string $name): DateField
    {
        return new DateField($name);
    }

    public static function time(string $name): TimeField
    {
        return new TimeField($name);
    }

    public static function dateTime(string $name): DateTimeField
    {
        return new DateTimeField($name);
    }

    public static function textarea(string $name): TextareaField
    {
        return new TextareaField($name);
    }

    /** @param array<int|string, string|Text|Option> $options value => label, or Option objects */
    public static function select(string $name, array $options): SelectField
    {
        return new SelectField($name, $options);
    }

    /** @param array<int|string, string|Text|Option> $options */
    public static function multiSelect(string $name, array $options): MultiSelectField
    {
        return new MultiSelectField($name, $options);
    }

    public static function checkbox(string $name): CheckboxField
    {
        return new CheckboxField($name);
    }

    /** @param array<int|string, string|Text|Option> $options */
    public static function checkboxGroup(string $name, array $options): CheckboxGroupField
    {
        return new CheckboxGroupField($name, $options);
    }

    /** @param array<int|string, string|Text|Option> $options */
    public static function radioGroup(string $name, array $options): RadioGroupField
    {
        return new RadioGroupField($name, $options);
    }

    public static function switch(string $name): SwitchField
    {
        return new SwitchField($name);
    }

    /** A value carried by the page. Never a security control: the user can change it like any other field. */
    public static function hidden(string $name): HiddenField
    {
        return new HiddenField($name);
    }

    public static function file(string $name, UploadRules $rules): FileField
    {
        return new FileField($name, $rules);
    }

    public static function files(string $name, UploadRules $rules): MultipleFilesField
    {
        return new MultipleFilesField($name, $rules);
    }

    public static function range(string $name, int $min, int $max): RangeField
    {
        return (new RangeField($name))->min($min)->max($max);
    }

    public static function color(string $name): ColorField
    {
        return new ColorField($name);
    }

    public static function cpf(string $name): CpfField
    {
        return new CpfField($name);
    }

    public static function cnpj(string $name): CnpjField
    {
        return new CnpjField($name);
    }

    public static function cep(string $name): CepField
    {
        return new CepField($name);
    }

    public static function brazilianPhone(string $name): BrazilianPhoneField
    {
        return new BrazilianPhoneField($name);
    }
}