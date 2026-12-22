<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Unit;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Exception\InvalidStateException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Field\Option;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Tests\Support\FormTestCase;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;
use PHPUnit\Framework\Attributes\DataProvider;

final class FieldsTest extends FormTestCase
{
    public function testTextIsCleanedTrimmedAndBounded(): void
    {
        $field = Field::text('nome')->maxLength(5)->minLength(2);
        self::assertSame('Ana', self::normalize($field, "  Ana \u{00A0}")->value);
        self::assertTrue(self::normalize($field, '   ')->empty);
        self::assertSame('too_long', self::normalize($field, 'Abcdef')->error);
        self::assertSame('too_short', self::normalize($field, 'A')->error);
        self::assertSame('invalid_text', self::normalize($field, "A\x00b")->error);
        self::assertSame('invalid_text', self::normalize($field, "\xC3\x28")->error);
        self::assertSame('invalid_type', self::normalize($field, ['x'])->error);
        self::assertSame('Ações', self::normalize(Field::text('t'), 'Ações')->value, 'length is counted in characters');
    }

    public function testFieldsAreImmutable(): void
    {
        $base = Field::text('nome');
        $required = $base->required();
        self::assertFalse($base->options()->isRequired());
        self::assertTrue($required->options()->isRequired());
    }

    public function testInvalidNamesAndAttributesAreRefused(): void
    {
        foreach (['', 'Nome', '_fb', 'a.b', 'a[b]', 'a-b', str_repeat('a', 65)] as $name) {
            try {
                Field::text($name);
                self::fail('Accepted the name ' . $name);
            } catch (InvalidDefinitionException) {
                self::addToAssertionCount(1);
            }
        }
        foreach ([['onclick' => 'x'], ['style' => 'x'], ['data-fb-mask' => 'x'], ['data-gt-x' => 'y'], ['id' => 'x'], ['name' => 'x'], ['href' => 'javascript:x']] as $attributes) {
            try {
                Field::text('a')->attributes($attributes);
                self::fail('Accepted attributes ' . json_encode($attributes));
            } catch (InvalidDefinitionException) {
                self::addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidDefinitionException::class);
        Field::text('a')->rules('required');
    }

    public function testEmailUrlTelephoneColorHidden(): void
    {
        self::assertSame('a@b.test', self::normalize(Field::email('e'), ' a@b.test ')->value);
        self::assertSame('invalid_phone', self::normalize(Field::telephone('t'), '12a45')->error);
        self::assertSame('+1 (555) 010-0100', self::normalize(Field::telephone('t'), '+1 (555) 010-0100')->value);
        self::assertSame('#aabbcc', self::normalize(Field::color('c'), '#AABBCC')->value);
        self::assertSame('invalid_color', self::normalize(Field::color('c'), 'red')->error);
        self::assertSame('x', self::normalize(Field::hidden('h'), 'x')->value);
    }

    public function testPasswordsAreNeverDisplayedAndNotTrimmed(): void
    {
        $normalized = self::normalize(Field::password('senha'), '  segredo  ');
        self::assertSame('  segredo  ', $normalized->value);
        self::assertNull($normalized->display);
        self::assertTrue(Field::password('senha')->options()->isSensitive());
        self::assertNull(self::normalize(Field::text('doc')->sensitive(), 'abc')->display);
    }

    /** @return iterable<string, array{string, string, ?string, ?string}> */
    public static function integers(): iterable
    {
        yield 'plain' => ['42', 'en', '42', null];
        yield 'signed' => ['-7', 'en', '-7', null];
        yield 'leading zeros' => ['007', 'en', '7', null];
        yield 'float text' => ['1.5', 'en', null, 'invalid_integer'];
        yield 'exponent' => ['1e3', 'en', null, 'invalid_integer'];
        yield 'too big' => ['9999999999999999999', 'en', null, 'invalid_integer'];
        yield 'below min' => ['-11', 'en', null, 'number_too_small'];
        yield 'above max' => ['101', 'en', null, 'number_too_large'];
    }

    #[DataProvider('integers')]
    public function testIntegers(string $raw, string $locale, ?string $value, ?string $error): void
    {
        $normalized = self::normalize(Field::integer('n')->min(-10)->max(100), $raw, $locale);
        self::assertSame($error, $normalized->error);
        if ($value !== null) {
            self::assertSame((int) $value, $normalized->value);
        }
    }

    /** @return iterable<string, array{string, string, ?string, ?string}> */
    public static function decimals(): iterable
    {
        yield 'en' => ['1,234.5', 'en', '1234.5', null];
        yield 'pt comma' => ['1.234,56', 'pt_BR', '1234.56', null];
        yield 'pt plain point' => ['12.5', 'pt_BR', '12.5', null];
        yield 'pt grouping only' => ['1.234', 'pt_BR', '1234', null];
        yield 'scale' => ['1,234', 'pt_BR', null, 'too_many_decimals'];
        yield 'garbage' => ['12abc', 'en', null, 'invalid_number'];
        yield 'two separators' => ['1,2,3', 'pt_BR', null, 'invalid_number'];
        yield 'exponent' => ['1e5', 'en', null, 'invalid_number'];
        yield 'nan' => ['NaN', 'en', null, 'invalid_number'];
        yield 'too many digits' => ['1234567890123456789', 'en', null, 'invalid_number'];
    }

    #[DataProvider('decimals')]
    public function testDecimalsNeverUseFloats(string $raw, string $locale, ?string $value, ?string $error): void
    {
        $normalized = self::normalize(Field::decimal('d')->scale(2), $raw, $locale);
        self::assertSame($error, $normalized->error);
        if ($value !== null) {
            self::assertIsString($normalized->value);
            self::assertSame($value, $normalized->value);
        }
    }

    public function testMoneyIsFixedScaleNonNegativeString(): void
    {
        $money = Field::money('valor');
        $normalized = self::normalize($money, 'R 1.234,5', 'pt_BR');
        self::assertSame('invalid_number', $normalized->error);
        self::assertSame('1234.50', self::normalize($money, '1.234,5', 'pt_BR')->value);
        self::assertSame('1.234,50', self::normalize($money, '1.234,5', 'pt_BR')->display);
        self::assertSame('0.10', self::normalize($money, '0,1', 'pt_BR')->value);
        self::assertSame('negative_not_allowed', self::normalize($money, '-1', 'pt_BR')->error);
        self::assertSame('-1.00', self::normalize($money->allowNegative(), '-1', 'pt_BR')->value);
        self::assertSame('100', self::normalize(Field::money('y', 'JPY'), '100')->value);
        self::assertSame('too_many_decimals', self::normalize(Field::money('y', 'JPY'), '1.5')->error);
        $this->expectException(InvalidStateException::class);
        $money->displayValue(1.5, 'en');
    }

    public function testNumberStepAndRange(): void
    {
        $number = Field::number('n')->step('0.25')->min('0');
        self::assertSame('0.75', self::normalize($number, '0.75')->value);
        self::assertSame('number_step', self::normalize($number, '0.3')->error);
        $range = Field::range('nota', 0, 10)->step(2);
        self::assertSame(4, self::normalize($range, '4')->value);
        self::assertSame('number_step', self::normalize($range, '5')->error);
        self::assertSame('number_too_large', self::normalize($range, '12')->error);
    }

    public function testTemporalFields(): void
    {
        self::assertSame('2026-02-28', self::normalize(Field::date('d'), '2026-02-28')->value);
        self::assertSame('invalid_date', self::normalize(Field::date('d'), '2026-02-30')->error);
        self::assertSame('invalid_date', self::normalize(Field::date('d'), '28/02/2026')->error);
        self::assertSame('date_too_early', self::normalize(Field::date('d')->min('2026-01-01'), '2025-12-31')->error);
        self::assertSame('09:30', self::normalize(Field::time('t'), '09:30')->value);
        self::assertSame('invalid_time', self::normalize(Field::time('t'), '24:00')->error);
        self::assertSame('09:30:05', self::normalize(Field::time('t')->withSeconds(), '09:30:05')->value);
        self::assertSame('2026-01-02T03:04', self::normalize(Field::dateTime('m'), '2026-01-02T03:04')->value);
        self::assertSame('2026-01-02T03:04', self::normalize(Field::dateTime('m'), '2026-01-02 03:04')->value, 'a space separator is normalized to T');
        self::assertSame('invalid_datetime', self::normalize(Field::dateTime('m'), '2026-01-02T25:04')->error);
    }

    public function testChoices(): void
    {
        $select = Field::select('uf', ['SP' => 'São Paulo', 'RJ' => 'Rio de Janeiro', 'XX' => new Option('XX', 'Fechada', true)]);
        self::assertSame('SP', self::normalize($select, 'SP')->value);
        self::assertTrue(self::normalize($select, '')->empty);
        self::assertSame('invalid_option', self::normalize($select, 'MG')->error);
        self::assertSame('invalid_option', self::normalize($select, 'XX')->error, 'disabled options are not choosable');
        self::assertSame('invalid_type', self::normalize($select, ['SP'])->error);

        $multi = Field::checkboxGroup('c', ['a' => 'A', 'b' => 'B', 'c' => 'C'])->maxSelected(2)->minSelected(1);
        self::assertSame(['a', 'c'], self::normalize($multi, ['c', 'a'])->value, 'returned in option order');
        self::assertSame('duplicate_value', self::normalize($multi, ['a', 'a'])->error);
        self::assertSame('too_many_selected', self::normalize($multi, ['a', 'b', 'c'])->error);
        self::assertSame('invalid_option', self::normalize($multi, ['z'])->error);
        self::assertSame('invalid_type', self::normalize($multi, 'a')->error);
        self::assertTrue(self::normalize($multi, [])->empty);

        $this->expectException(InvalidDefinitionException::class);
        Field::select('x', ['a' => 'A', 'b' => 'B'])->withChoices([new Option('a', 'A'), new Option('a', 'B')]);
    }

    public function testToggles(): void
    {
        self::assertTrue(self::normalize(Field::checkbox('c'), '1')->value);
        self::assertFalse(self::normalize(Field::checkbox('c'), null)->value);
        self::assertSame('invalid_option', self::normalize(Field::checkbox('c'), 'yes')->error);
        self::assertTrue(self::normalize(Field::switch('s')->checkedValue('sim'), 'sim')->value);
    }

    public function testBrazilianFields(): void
    {
        $cpf = self::normalize(Field::cpf('cpf'), '529.982.247-25');
        self::assertSame('52998224725', $cpf->value);
        self::assertSame('529.982.247-25', $cpf->display);
        self::assertSame('invalid_cpf', self::normalize(Field::cpf('cpf'), '111.111.111-11')->error);
        self::assertSame('12ABC34501DE35', self::normalize(Field::cnpj('cnpj'), '12.abc.345/01de-35')->value);
        self::assertSame('invalid_cnpj', self::normalize(Field::cnpj('cnpj'), '12.345.678/0001-00')->error);
        self::assertSame('01310100', self::normalize(Field::cep('cep'), '01310-100')->value);
        self::assertSame('invalid_cep', self::normalize(Field::cep('cep'), '0131')->error);
        $phone = self::normalize(Field::brazilianPhone('fone'), '(19) 99999-8888');
        self::assertSame('+5519999998888', $phone->value);
        self::assertSame('invalid_phone', self::normalize(Field::brazilianPhone('fone'), '(00) 9999-8888')->error);
    }

    public function testConditionsAreDeclarativeOnly(): void
    {
        self::assertTrue(Condition::equals('tipo', 'pj')->matches('pj'));
        self::assertTrue(Condition::equals('tipo', 'pj')->matches(['pf', 'pj']));
        self::assertFalse(Condition::equals('tipo', 'pj')->matches(null));
        self::assertTrue(Condition::checked('aceite')->matches(true));
        self::assertFalse(Condition::filled('x')->matches(''));
        $this->expectException(InvalidDefinitionException::class);
        Field::text('a')->visibleWhen(Condition::filled('a'));
    }

    public function testUploadsAreCheckedByContentSizeAndCount(): void
    {
        $dir = sys_get_temp_dir();
        $pdf = (string) tempnam($dir, 'fbt');
        $png = (string) tempnam($dir, 'fbt');
        $empty = (string) tempnam($dir, 'fbt');
        file_put_contents($pdf, '%PDF-1.7 synthetic');
        file_put_contents($png, "\x89PNG\r\n\x1a\n" . str_repeat('x', 100));
        try {
            $field = Field::file('doc', UploadRules::accept(FileType::pdf())->maxBytes(500));
            $ok = self::normalize($field, UploadedFile::fromTrustedPath($pdf, 'a.pdf', 'image/png'));
            self::assertInstanceOf(UploadedFile::class, $ok->value);
            self::assertSame('pdf', $ok->value->detectedType()?->id);
            self::assertNull($ok->display, 'files are never displayed back');
            self::assertSame('file_type_not_allowed', self::normalize($field, UploadedFile::fromTrustedPath($png, 'b.pdf', 'application/pdf'))->error, 'extension and browser type are not trusted');
            self::assertSame('file_type_not_allowed', self::normalize($field, UploadedFile::fromTrustedPath($pdf, 'a.exe', 'application/pdf'))->error, 'the extension must also match');
            self::assertSame('file_empty', self::normalize($field, UploadedFile::fromTrustedPath($empty, 'c.pdf'))->error);
            self::assertSame('file_too_large', self::normalize(Field::file('doc', UploadRules::accept(FileType::png())->maxBytes(50)), UploadedFile::fromTrustedPath($png, 'b.png'))->error);
            self::assertSame('png', self::normalize(Field::file('doc', UploadRules::accept(FileType::png())), UploadedFile::fromTrustedPath($png, 'B.PNG'))->value instanceof UploadedFile ? self::normalize(Field::file('doc', UploadRules::accept(FileType::png())), UploadedFile::fromTrustedPath($png, 'B.PNG'))->value->detectedType()?->id : null);
            self::assertSame('file_too_large', self::normalize($field, UploadedFile::failed(UPLOAD_ERR_INI_SIZE, 'big.pdf'))->error);
            self::assertSame('file_upload_error', self::normalize($field, UploadedFile::failed(UPLOAD_ERR_PARTIAL, 'p.pdf'))->error);
            self::assertTrue(self::normalize($field, UploadedFile::failed(UPLOAD_ERR_NO_FILE))->empty);
            self::assertSame('file_upload_error', self::normalize($field, UploadedFile::fromSapi(UPLOAD_ERR_OK, $pdf, 'a.pdf', 'application/pdf'))->error, 'a path that was not uploaded is refused');

            $many = Field::files('docs', UploadRules::accept(FileType::pdf())->maxFiles(2));
            $file = UploadedFile::fromTrustedPath($pdf, 'a.pdf');
            self::assertCount(2, (array) self::normalize($many, [$file, $file])->value);
            self::assertSame('too_many_files', self::normalize($many, [$file, $file, $file])->error);
            self::assertSame('invalid_type', self::normalize($many, $file)->error);
        } finally {
            foreach ([$pdf, $png, $empty] as $path) {
                @unlink($path);
            }
        }
    }

    public function testClientNameIsSanitised(): void
    {
        $file = UploadedFile::failed(UPLOAD_ERR_PARTIAL, "../../etc/pa\x00sswd<script>.pdf");
        self::assertStringNotContainsString('/', $file->clientName());
        self::assertStringNotContainsString("\x00", $file->clientName());
    }
}