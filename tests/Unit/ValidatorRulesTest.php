<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Unit;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Tests\Support\FormTestCase;
use GouveaTech\Validator\Context;
use GouveaTech\Validator\Rule;
use GouveaTech\Validator\Rules;
use GouveaTech\Validator\Verdict;
use stdClass;

/**
 * Regression of finding L2 of the I1 integration (GT-FRAMEWORK-030-FIX): every kind of rule the Validator produces
 * (rule strings, Rule objects, Rules::callback() and the opaque values of Rules::in/notIn/regex/dateFormat) works
 * in Field::rules() and Form::rule(), end to end through the processor, with messages and translations.
 */
final class ValidatorRulesTest extends FormTestCase
{
    public function testTheReportedReproductionNoLongerThrows(): void
    {
        $field = Field::text('x')->rules(Rules::regex('/a/'));
        self::assertCount(2, $field->validationRules(), 'the type rule of the text field plus Rules::regex()');
    }

    public function testRulesRegexValidatesOnTheServer(): void
    {
        $form = Form::post('f')->add(Field::text('codigo')->required()->rules(Rules::regex('/^(AB|CD)-[0-9]{4}$/')))->build();
        self::assertSame('AB-1234', $this->submit($form, ['codigo' => 'AB-1234'])->data()->string('codigo'));
        $invalid = $this->submit($form, ['codigo' => 'ZZ-1']);
        self::assertFalse($invalid->isValid());
        $error = $invalid->errors()->first('codigo');
        self::assertNotNull($error);
        self::assertSame('regex', $error->code);
        self::assertNotSame('', $error->message);
        self::assertSame('ZZ-1', $invalid->state()->value('codigo'), 'a non-sensitive invalid value is redisplayed');
    }

    public function testAPatternWithPipesAndCommasWorksOnlyAsARulesValue(): void
    {
        // "|" splits a rule string, so this pattern can only be expressed with Rules::regex().
        $form = Form::post('f')->add(Field::text('sigla')->rules(Rules::regex('/^(SP|RJ|MG),[0-9]{2}$/')))->build();
        self::assertTrue($this->submit($form, ['sigla' => 'RJ,21'])->isValid());
        self::assertFalse($this->submit($form, ['sigla' => 'BA,71'])->isValid());
    }

    public function testRulesInAndNotIn(): void
    {
        $form = Form::post('f')->add(
            Field::hidden('plano')->rules(Rules::in(['basico', 'pro, anual'])),
            Field::text('apelido')->rules(Rules::notIn(['admin', 'root'])),
        )->build();
        $valid = $this->submit($form, ['plano' => 'pro, anual', 'apelido' => 'ana']);
        self::assertTrue($valid->isValid());
        self::assertSame('pro, anual', $valid->data()->string('plano'), 'a value with a comma, impossible in "in:..."');
        $invalid = $this->submit($form, ['plano' => 'enterprise', 'apelido' => 'admin']);
        self::assertSame('in', $invalid->errors()->first('plano')?->code);
        self::assertSame('not_in', $invalid->errors()->first('apelido')?->code);
    }

    public function testRulesDateFormat(): void
    {
        $form = Form::post('f')->add(Field::text('competencia')->rules(Rules::dateFormat('m/Y')))->build();
        self::assertTrue($this->submit($form, ['competencia' => '12/2026'])->isValid());
        self::assertSame('date_format', $this->submit($form, ['competencia' => '2026-12'])->errors()->first('competencia')?->code);
    }

    public function testRulesCallbackAndACustomRuleClass(): void
    {
        $even = Rules::callback('par', static fn (mixed $value, Context $context): Verdict => is_string($value) && strlen($value) % 2 === 0 ? Verdict::pass() : Verdict::fail(), ['en' => ':attribute must have an even length.', 'pt_BR' => ':attribute deve ter tamanho par.']);
        $form = Form::post('f')->add(
            Field::text('a')->label('Código A')->rules($even),
            Field::text('b')->label('Código B')->rules(new SyntheticPrefixRule()),
        )->build();
        self::assertTrue($this->submit($form, ['a' => 'ab', 'b' => 'GT-1'])->isValid());
        $invalid = $this->submit($form, ['a' => 'abc', 'b' => 'XX-1'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertSame('Código A deve ter tamanho par.', $invalid->errors()->first('a')?->message);
        self::assertSame('Código B deve começar com GT-.', $invalid->errors()->first('b')?->message);
    }

    public function testStringsRulesValuesAndObjectsMixInOneCall(): void
    {
        $form = Form::post('f')->add(Field::text('codigo')->rules('min:4', Rules::regex('/^[A-Z-]+$/'), Rules::notIn(['ABCD']), 'max:8'))->build();
        self::assertTrue($this->submit($form, ['codigo' => 'GT-AB'])->isValid());
        self::assertSame('min', $this->submit($form, ['codigo' => 'AB'])->errors()->first('codigo')?->code);
        self::assertSame('regex', $this->submit($form, ['codigo' => 'gt-ab'])->errors()->first('codigo')?->code);
        self::assertSame('not_in', $this->submit($form, ['codigo' => 'ABCD'])->errors()->first('codigo')?->code);
        self::assertSame('max', $this->submit($form, ['codigo' => 'ABCDEFGHI'])->errors()->first('codigo')?->code);
    }

    public function testMessagesTranslationsAndCustomMessagesApplyToRulesValues(): void
    {
        $form = Form::post('f')->add(
            Field::text('codigo')->label('Código')->rules(Rules::regex('/^GT$/')),
            Field::text('sigla')->label('Sigla')->rules(Rules::regex('/^SP$/'))->message('regex', 'Use a sigla SP.'),
        )->build();
        $en = $this->submit($form, ['codigo' => 'x', 'sigla' => 'x']);
        $pt = $this->submit($form, ['codigo' => 'x', 'sigla' => 'x'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertStringContainsString('Código', (string) $en->errors()->first('codigo')?->message);
        self::assertStringContainsString('Código', (string) $pt->errors()->first('codigo')?->message);
        self::assertNotSame($en->errors()->first('codigo')?->message, $pt->errors()->first('codigo')?->message, 'the built-in message is translated');
        self::assertSame('Use a sigla SP.', $pt->errors()->first('sigla')?->message);
        $validatorMessages = $this->submit($form, ['codigo' => 'x', 'sigla' => 'SP'], options: ProcessOptions::defaults()->withValidatorMessages(['codigo' => ['regex' => 'Formato inválido.']]));
        self::assertSame('Formato inválido.', $validatorMessages->errors()->first('codigo')?->message);
    }

    public function testFormRuleAcceptsRulesValuesForAPath(): void
    {
        $form = Form::post('f')->add(Field::text('uf'))->rule('uf', Rules::in(['SP', 'RJ']))->build();
        self::assertTrue($this->submit($form, ['uf' => 'SP'])->isValid());
        self::assertSame('in', $this->submit($form, ['uf' => 'BA'])->errors()->first('uf')?->code);
    }

    public function testRulesValuesNextToAMultiChoiceField(): void
    {
        $form = Form::post('f')->add(
            Field::multiSelect('cores', ['azul' => 'Azul', 'verde' => 'Verde', 'roxo' => 'Roxo'])->rules('max:2'),
            Field::text('cep')->rules(Rules::regex('/^[0-9]{5}-[0-9]{3}$/')),
        )->build();
        self::assertTrue($this->submit($form, ['cores' => ['azul'], 'cep' => '01001-000'])->isValid());
        self::assertFalse($this->submit($form, ['cores' => ['azul'], 'cep' => '01001000'])->isValid());
    }

    public function testAnyOtherObjectIsRefusedAtDefinitionTime(): void
    {
        foreach ([new stdClass(), new \ArrayObject(), new \DateTimeImmutable('2026-12-22')] as $object) {
            try {
                Field::text('x')->rules($object);
                self::fail(get_class($object) . ' was accepted as a rule');
            } catch (InvalidDefinitionException $e) {
                self::assertStringContainsString('GouveaTech\\Validator\\Rules', $e->getMessage());
            }
        }
        $this->expectException(InvalidDefinitionException::class);
        Form::post('f')->add(Field::text('uf'))->rule('uf', new stdClass())->build();
    }

    public function testPresenceStillComesFromRequiredAndTheRuleLimitStillApplies(): void
    {
        $form = Form::post('f')->add(Field::text('codigo')->rules(Rules::regex('/^GT$/')))->build();
        self::assertTrue($this->submit($form, [])->isValid(), 'a Rules value never makes an optional field required');
        $this->expectException(InvalidDefinitionException::class);
        Field::text('x')->rules(...array_fill(0, 65, Rules::regex('/a/')));
    }
}

/** A synthetic custom rule, as a consumer would write it. */
final class SyntheticPrefixRule implements Rule
{
    public function code(): string
    {
        return 'prefixo_gt';
    }

    public function check(mixed $value, Context $context): Verdict
    {
        return is_string($value) && str_starts_with($value, 'GT-') ? Verdict::pass() : Verdict::fail();
    }

    public function message(string $locale): string
    {
        return $locale === 'pt_BR' ? ':attribute deve começar com GT-.' : ':attribute must start with GT-.';
    }
}
