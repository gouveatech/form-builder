<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Unit;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Exception\CsrfConfigurationException;
use GouveaTech\FormBuilder\Exception\NotValidException;
use GouveaTech\FormBuilder\Exception\UnknownFieldException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Security\FieldAccess;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Submission\Rejection;
use GouveaTech\FormBuilder\Submission\SubmissionStatus;
use GouveaTech\FormBuilder\Submission\ValidatedData;
use GouveaTech\FormBuilder\Tests\Support\FormTestCase;

final class ProcessorTest extends FormTestCase
{
    private function cliente(): \GouveaTech\FormBuilder\Definition\FormDefinition
    {
        return Form::post('cliente')->add(
            Field::text('nome')->required()->rules('max:40'),
            Field::email('email')->required(),
            Field::integer('idade')->min(18)->max(120),
            Field::password('senha')->required(),
            Field::hidden('origem')->initial('site'),
            Field::select('plano', ['basico' => 'Básico', 'pro' => 'Pro'])->required(),
        )->build();
    }

    public function testNotSubmittedWithoutMarker(): void
    {
        $result = (new FormProcessor($this->csrf))->process($this->cliente(), Input::fromArrays('POST', [], ['nome' => 'Ana']));
        self::assertSame(SubmissionStatus::NotSubmitted, $result->status());
        self::assertFalse($result->isSubmitted());
        $this->expectException(NotValidException::class);
        $result->data();
    }

    public function testValidSubmissionReturnsOnlyDeclaredFields(): void
    {
        $result = $this->submit($this->cliente(), [
            'nome' => '  Ana Teste ', 'email' => 'ana@example.test', 'idade' => '30', 'senha' => 's3gredo!',
            'origem' => 'site', 'plano' => 'pro', 'is_admin' => '1', 'role' => 'owner', 'tenant_id' => '9',
        ]);
        self::assertTrue($result->isValid(), json_encode($result->errors()->messages()) ?: '');
        $data = $result->data();
        self::assertSame('Ana Teste', $data->string('nome'));
        self::assertSame(30, $data->int('idade'));
        self::assertSame('pro', $data->string('plano'));
        self::assertFalse($data->has('is_admin'));
        self::assertArrayNotHasKey('role', $data->toArray());
        self::assertArrayNotHasKey('tenant_id', $data->toArray());
        self::assertSame('submit', $result->action());
        $this->expectException(UnknownFieldException::class);
        $data->get('role');
    }

    public function testInvalidSubmissionKeepsSafeValuesAndDropsSecrets(): void
    {
        $result = $this->submit($this->cliente(), ['nome' => str_repeat('x', 41), 'email' => 'nope', 'idade' => '12', 'senha' => 'segredo-vazado', 'plano' => 'enterprise']);
        self::assertSame(SubmissionStatus::Invalid, $result->status());
        foreach (['nome', 'email', 'idade', 'plano'] as $path) {
            self::assertTrue($result->errors()->has($path), $path);
        }
        self::assertSame('nope', $result->state()->value('email'));
        self::assertNull($result->state()->value('senha'));
        $html = $this->render($this->cliente(), $result->state());
        self::assertStringNotContainsString('segredo-vazado', $html);
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    public function testPortugueseMessages(): void
    {
        $result = $this->submit($this->cliente(), [], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertMatchesRegularExpression('/Preencha Nome/', (string) $result->errors()->first('nome')?->message);
    }

    public function testCustomMessagesAndValidatorMessages(): void
    {
        $form = Form::post('f')->add(Field::text('nome')->required()->message('required', 'Diga seu nome.'), Field::text('apelido')->rules('min:3'))->build();
        $result = $this->submit($form, ['apelido' => 'ab'], options: ProcessOptions::defaults()->withValidatorMessages(['apelido' => ['min' => 'Apelido curto.']]));
        self::assertSame('Diga seu nome.', $result->errors()->first('nome')?->message);
        self::assertSame('Apelido curto.', $result->errors()->first('apelido')?->message);
    }

    public function testCsrfIsRequiredAndVerified(): void
    {
        $result = $this->submit($this->cliente(), ['nome' => 'Ana'], withToken: false);
        self::assertSame(SubmissionStatus::Rejected, $result->status());
        self::assertSame(Rejection::CsrfTokenInvalid, $result->rejection());
        self::assertSame(403, $result->rejection()->httpStatus());

        $forged = $this->submit($this->cliente(), ['nome' => 'Ana', '_token' => str_repeat('a', 64)]);
        self::assertSame(Rejection::CsrfTokenInvalid, $forged->rejection());
        self::assertSame('Ana', $forged->state()->value('nome'));
        self::assertNull($forged->state()->value('senha'));

        $array = $this->submit($this->cliente(), ['nome' => 'Ana', '_token' => ['x']]);
        self::assertSame(SubmissionStatus::Rejected, $array->status());
    }

    public function testProcessorWithoutCsrfRefusesProtectedForm(): void
    {
        $this->expectException(CsrfConfigurationException::class);
        (new FormProcessor())->process($this->cliente(), Input::fromArrays('POST', [], ['_fb' => 'cliente']));
    }

    public function testCsrfExemptionAndGetForms(): void
    {
        $exempt = Form::post('busca')->add(Field::text('q'))->withoutCsrf('Formulário público de busca sem efeito colateral.')->build();
        $result = (new FormProcessor())->process($exempt, Input::fromArrays('POST', [], ['_fb' => 'busca', 'q' => 'x']));
        self::assertTrue($result->isValid());

        $get = Form::get('filtro')->add(Field::text('q'))->build();
        self::assertFalse($get->requiresCsrf());
        $result = (new FormProcessor())->process($get, Input::fromArrays('GET', ['_fb' => 'filtro', 'q' => 'abc']));
        self::assertSame('abc', $result->data()->string('q'));
        $wrong = (new FormProcessor())->process($get, Input::fromArrays('POST', [], ['_fb' => 'filtro', 'q' => 'abc']));
        self::assertSame(SubmissionStatus::NotSubmitted, $wrong->status());
    }

    public function testMethodOverride(): void
    {
        $form = Form::patch('conta')->add(Field::text('nome'))->build();
        self::assertTrue($this->submit($form, ['_method' => 'PATCH', 'nome' => 'A'])->isValid());
        self::assertSame(Rejection::MethodNotAllowed, $this->submit($form, ['_method' => 'DELETE', 'nome' => 'A'])->rejection());
        self::assertSame(Rejection::MethodNotAllowed, $this->submit($form, ['nome' => 'A'])->rejection());
        $post = Form::post('p')->add(Field::text('nome'))->build();
        self::assertSame(Rejection::MethodNotAllowed, $this->submit($post, ['_method' => 'PUT', 'nome' => 'A'])->rejection());
    }

    public function testParameterPollutionIsRejected(): void
    {
        $form = Form::post('f')->add(Field::text('nome'), Field::checkboxGroup('tags', ['a' => 'A', 'b' => 'B']))->withoutCsrf('Somente para testar o analisador de entrada.')->build();
        $processor = new FormProcessor();
        foreach (['_fb=f&nome=a&nome=b', '_fb=f&nome=a&nome[]=b', '_fb=f&tags[]=a&tags=b', '_fb=f&_fb=g&nome=x'] as $body) {
            $result = $processor->process($form, Input::fromUrlEncoded('POST', '', $body));
            self::assertSame(Rejection::MalformedInput, $result->rejection(), $body);
        }
        $ok = $processor->process($form, Input::fromUrlEncoded('POST', '', '_fb=f&nome=a&tags[]=a&tags[]=b'));
        self::assertSame(['a', 'b'], $ok->data()->list('tags'));
    }

    public function testScalarArrayConfusion(): void
    {
        $form = Form::post('f')->add(Field::text('nome')->required(), Field::multiSelect('tags', ['a' => 'A']))->build();
        $result = $this->submit($form, ['nome' => ['injetado'], 'tags' => 'a']);
        self::assertSame(SubmissionStatus::Invalid, $result->status());
        self::assertTrue($result->errors()->has('nome'));
        self::assertTrue($result->errors()->has('tags'));
        self::assertNull($result->state()->value('nome'));
    }

    public function testOversizedInputIsRejected(): void
    {
        $form = Form::post('f')->limits(Limits::defaults()->with(['maxInputVars' => 5, 'maxStringBytes' => 100]))->add(Field::text('nome'), Field::textarea('obs'))->build();
        $many = [];
        for ($i = 0; $i < 20; ++$i) {
            $many['x' . $i] = 'y';
        }
        self::assertSame(Rejection::InputTooLarge, $this->submit($form, $many)->rejection());
        self::assertSame(413, Rejection::InputTooLarge->httpStatus());
        $long = $this->submit($form, ['obs' => str_repeat('z', 500)]);
        self::assertFalse($long->isValid());
        $deep = $this->submit($form, ['nome' => [[[[[[[[['x']]]]]]]]]]);
        self::assertContains($deep->status(), [SubmissionStatus::Rejected, SubmissionStatus::Invalid]);
        self::assertFalse($deep->isValid());
    }

    public function testReadonlyDisabledAndHiddenAccessAreIgnored(): void
    {
        $form = Form::post('perfil')->add(
            Field::email('email')->readonly(),
            Field::text('cargo')->disabled(),
            Field::text('salario'),
            Field::text('nome'),
        )->build();
        $options = ProcessOptions::defaults()
            ->withInitialData(['email' => 'dono@example.test', 'cargo' => 'Analista', 'salario' => '1000'])
            ->withFieldAccess(FieldAccess::allowAll()->hide('salario'));
        $result = $this->submit($form, ['email' => 'atacante@example.test', 'cargo' => 'Diretor', 'salario' => '999999', 'nome' => 'Ana'], options: $options);
        self::assertTrue($result->isValid());
        self::assertSame(['nome' => 'Ana'], $result->data()->toArray());
        self::assertSame('dono@example.test', $result->state()->value('email'));
        self::assertFalse($result->state()->has('salario'));
        $html = $this->render($form, $result->state(), \GouveaTech\FormBuilder\Render\RenderOptions::defaults()->withFieldAccess(FieldAccess::allowAll()->hide('salario')));
        self::assertStringNotContainsString('salario', $html);
        self::assertStringNotContainsString('999999', $html);
    }

    public function testHiddenFieldTamperingIsValidated(): void
    {
        $form = Form::post('f')->add(Field::hidden('plano')->rules('in:basico,pro'))->build();
        self::assertFalse($this->submit($form, ['plano' => 'enterprise'])->isValid());
        self::assertSame('pro', $this->submit($form, ['plano' => 'pro'])->data()->string('plano'));
    }

    public function testConditionalFieldsAreReevaluatedOnServer(): void
    {
        $form = Form::post('f')->add(
            Field::radioGroup('tipo', ['pf' => 'PF', 'pj' => 'PJ'])->required(),
            Field::text('razao')->required()->visibleWhen(Condition::equals('tipo', 'pj')),
            Field::checkbox('newsletter'),
            Field::email('email')->required()->visibleWhen(Condition::checked('newsletter')),
        )->build();
        $pf = $this->submit($form, ['tipo' => 'pf', 'razao' => 'Injetada', 'email' => 'x']);
        self::assertTrue($pf->isValid());
        self::assertFalse($pf->data()->has('razao'));
        self::assertFalse($pf->data()->has('email'));
        $pj = $this->submit($form, ['tipo' => 'pj', 'newsletter' => '1']);
        self::assertTrue($pj->errors()->has('razao'));
        self::assertTrue($pj->errors()->has('email'));
    }

    public function testRepeatersAddRemoveAndLimits(): void
    {
        $form = Form::post('pedido')->add(Repeater::of('itens', 'Itens', 3, Field::text('produto')->required(), Field::integer('qtd')->min(1))->min(1))->build();
        $add = $this->submit($form, ['itens' => [['produto' => 'A', 'qtd' => '1']], '_fb_action' => 'add:itens']);
        self::assertSame(SubmissionStatus::Action, $add->status());
        self::assertSame(2, $add->state()->itemCount('itens'));
        self::assertSame('add', $add->repeaterActionPerformed()?->operation);

        $remove = $this->submit($form, ['itens' => [['produto' => 'A'], ['produto' => 'B'], ['produto' => 'C']], '_fb_action' => 'remove:itens.1']);
        self::assertSame(2, $remove->state()->itemCount('itens'));
        self::assertSame('C', $remove->state()->value('itens.1.produto'));

        $full = $this->submit($form, ['itens' => [['produto' => 'A'], ['produto' => 'B'], ['produto' => 'C']], '_fb_action' => 'add:itens']);
        self::assertSame(3, $full->state()->itemCount('itens'));

        $tooMany = $this->submit($form, ['itens' => array_fill(0, 4, ['produto' => 'X', 'qtd' => '1'])]);
        self::assertFalse($tooMany->isValid());
        self::assertTrue($tooMany->errors()->has('itens'));

        $none = $this->submit($form, []);
        self::assertTrue($none->errors()->has('itens'));

        $badKeys = $this->submit($form, ['itens' => ['x' => ['produto' => 'A']]]);
        self::assertFalse($badKeys->isValid());

        $ok = $this->submit($form, ['itens' => [5 => ['produto' => 'A', 'qtd' => '2'], 2 => ['produto' => 'B', 'qtd' => '1', 'preco' => '0']]]);
        self::assertTrue($ok->isValid(), json_encode($ok->errors()->messages()) ?: '');
        $items = $ok->data()->items('itens');
        self::assertCount(2, $items);
        self::assertInstanceOf(ValidatedData::class, $items[0]);
        self::assertSame('B', $items[0]->string('produto'));
        self::assertFalse($items[1]->has('preco'));

        self::assertSame(Rejection::UnknownAction, $this->submit($form, ['_fb_action' => 'add:outro'])->rejection());
        self::assertSame(Rejection::UnknownAction, $this->submit($form, ['_fb_action' => 'remove:itens.9'])->rejection());
    }

    public function testActionsAndFormValidators(): void
    {
        $form = Form::post('produto')
            ->add(Field::money('custo', 'BRL'), Field::money('preco', 'BRL'))
            ->submit('salvar', 'Salvar')
            ->secondary('rascunho', 'Rascunho')
            ->validateWith(static function (ValidatedData $data): array {
                $custo = $data->money('custo');
                $preco = $data->money('preco');

                return $custo !== null && $preco !== null && $custo->compare($preco) > 0 ? ['custo' => 'Custo acima do preço.'] : [];
            })
            ->build();
        $invalid = $this->submit($form, ['custo' => '20,00', 'preco' => '10,00', '_fb_submit' => 'salvar'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertSame('Custo acima do preço.', $invalid->errors()->first('custo')?->message);
        $draft = $this->submit($form, ['custo' => '1,00', 'preco' => '10,50', '_fb_submit' => 'rascunho'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertSame('rascunho', $draft->action());
        self::assertSame('10.50', $draft->data()->decimal('preco'));
        self::assertSame(Rejection::UnknownAction, $this->submit($form, ['_fb_submit' => 'apagar'])->rejection());
    }
}
