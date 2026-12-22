<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Unit;

use GouveaTech\FormBuilder\Config\FieldTypeRegistry;
use GouveaTech\FormBuilder\Config\FormConfig;
use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Definition\Limits;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\CpfField;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DefinitionTest extends TestCase
{
    public function testDefinitionIndexesNestedFields(): void
    {
        $form = Form::post('pedido')
            ->add(
                Section::titled('Dados', Field::text('cliente')),
                Repeater::of('itens', 'Itens', 5, Field::text('produto'), Repeater::of('lotes', 'Lotes', 3, Field::text('codigo'))),
            )
            ->rule('cliente', 'max:20')
            ->build();
        self::assertSame(['cliente', 'itens.*.produto', 'itens.*.lotes.*.codigo'], array_keys($form->fields()));
        self::assertSame(['itens', 'itens.*.lotes'], array_keys($form->repeaters()));
        self::assertTrue($form->requiresCsrf());
        self::assertContains('max:20', $form->field('cliente')->validationRules());
        self::assertSame('submit', $form->defaultSubmitAction()->name);
    }

    /** @return iterable<string, array{\Closure(): mixed}> */
    public static function invalidDefinitions(): iterable
    {
        yield 'duplicate name' => [static fn () => Form::post('f')->add(Field::text('a'), Fieldset::legend('x', Field::text('a')))->build()];
        yield 'name shared by repeater' => [static fn () => Form::post('f')->add(Field::text('a'), Repeater::of('a', 'A', 2, Field::text('b')))->build()];
        yield 'empty form' => [static fn () => Form::post('f')->build()];
        yield 'files in GET' => [static fn () => Form::get('f')->add(Field::file('a', UploadRules::accept(FileType::pdf())))->build()];
        yield 'csrf exemption on GET' => [static fn () => Form::get('f')->add(Field::text('a'))->withoutCsrf('reason long enough')->build()];
        yield 'short csrf reason' => [static fn () => Form::post('f')->add(Field::text('a'))->withoutCsrf('no')];
        yield 'repeater too deep' => [static fn () => Form::post('f')->add(Repeater::of('a', 'A', 2, Repeater::of('b', 'B', 2, Repeater::of('c', 'C', 2, Field::text('d')))))->build()];
        yield 'repeater over limit' => [static fn () => Form::post('f')->limits(Limits::defaults()->with(['maxRepeaterItems' => 3]))->add(Repeater::of('a', 'A', 4, Field::text('b')))->build()];
        yield 'repeater without max' => [static fn () => Repeater::of('a', 'A', 0, Field::text('b'))];
        yield 'condition on unknown field' => [static fn () => Form::post('f')->add(Field::text('a')->visibleWhen(Condition::filled('b')))->build()];
        yield 'condition cycle' => [static fn () => Form::post('f')->add(Field::text('a')->visibleWhen(Condition::filled('b')), Field::text('b')->visibleWhen(Condition::filled('a')))->build()];
        yield 'condition across levels' => [static fn () => Form::post('f')->add(Field::text('a'), Repeater::of('r', 'R', 2, Field::text('b')->visibleWhen(Condition::filled('a'))))->build()];
        yield 'confirmation missing' => [static fn () => Form::post('f')->add(Field::password('senha')->confirmed())->build()];
        yield 'rule on unknown field' => [static fn () => Form::post('f')->add(Field::text('a'))->rule('b', 'max:3')->build()];
        yield 'too many fields' => [static fn () => Form::post('f')->limits(Limits::defaults()->with(['maxFields' => 1]))->add(Field::text('a'), Field::text('b'))->build()];
        yield 'duplicate action' => [static fn () => Form::post('f')->add(Field::text('a'))->submit('s', 'S')->secondary('s', 'T')->build()];
        yield 'javascript link' => [static fn () => Form::post('f')->add(Field::text('a'))->cancel('Cancelar', 'javascript:alert(1)')->build()];
        yield 'javascript action' => [static fn () => Form::post('f')->action('javascript:alert(1)')->add(Field::text('a'))->build()];
        yield 'unknown limit' => [static fn () => Limits::defaults()->with(['maxEverything' => 1])];
        yield 'limit out of range' => [static fn () => Limits::defaults()->with(['maxInputVars' => 0])];
        yield 'bad form name' => [static fn () => Form::post('Form 1')];
    }

    #[DataProvider('invalidDefinitions')]
    public function testInvalidDefinitionsAreRefused(\Closure $build): void
    {
        $this->expectException(InvalidDefinitionException::class);
        $build();
    }

    public function testStructuredConfiguration(): void
    {
        $form = FormConfig::fromArray([
            'name' => 'cliente',
            'method' => 'patch',
            'title' => ['key' => 'app.cliente.titulo', 'fallback' => 'Cliente'],
            'elements' => [
                ['section' => 'Dados', 'elements' => [
                    ['field' => 'text', 'name' => 'nome', 'label' => 'Nome', 'required' => true, 'columns' => 8, 'maxLength' => 80, 'messages' => ['required' => 'Informe o nome.']],
                    ['field' => 'cpf', 'name' => 'cpf', 'label' => 'CPF', 'columns' => 4],
                ]],
                ['field' => 'radio_group', 'name' => 'tipo', 'options' => ['pf' => 'PF', 'pj' => 'PJ']],
                ['field' => 'cnpj', 'name' => 'cnpj', 'visibleWhen' => ['field' => 'tipo', 'equals' => ['pj']]],
                ['field' => 'money', 'name' => 'limite', 'currency' => 'BRL', 'max' => '1000'],
                ['field' => 'file', 'name' => 'doc', 'upload' => ['types' => ['pdf'], 'maxBytes' => 1000]],
                ['repeater' => 'contatos', 'label' => 'Contatos', 'max' => 3, 'elements' => [['field' => 'email', 'name' => 'email', 'required' => true]]],
            ],
            'actions' => [['submit' => 'salvar', 'label' => 'Salvar'], ['cancel' => true, 'label' => 'Cancelar', 'href' => '/clientes']],
        ]);
        self::assertSame('PATCH', $form->method()->value);
        self::assertInstanceOf(CpfField::class, $form->field('cpf'));
        self::assertSame(4, $form->field('cpf')->span());
        self::assertTrue($form->field('contatos.*.email')->options()->isRequired());
        self::assertTrue($form->isMultipart());
        self::assertSame('Informe o nome.', $form->field('nome')->options()->messages()['required']->literal());
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function invalidConfigurations(): iterable
    {
        $base = ['name' => 'f', 'elements' => [['field' => 'text', 'name' => 'a']]];
        yield 'unknown key' => [$base + ['onSubmit' => 'x']];
        yield 'unknown field key' => [['name' => 'f', 'elements' => [['field' => 'text', 'name' => 'a', 'callback' => 'system']]]];
        yield 'unknown type' => [['name' => 'f', 'elements' => [['field' => 'php', 'name' => 'a']]]];
        yield 'object value' => [['name' => 'f', 'elements' => [['field' => 'text', 'name' => 'a', 'attributes' => ['class' => new \stdClass()]]]]];
        yield 'closure value' => [['name' => 'f', 'elements' => [['field' => 'text', 'name' => 'a', 'rules' => [static fn () => true]]]]];
        yield 'float value' => [['name' => 'f', 'elements' => [['field' => 'integer', 'name' => 'a', 'min' => 1.5]]]];
        yield 'class name as type' => [['name' => 'f', 'elements' => [['field' => 'GouveaTech\\FormBuilder\\Field\\TextField', 'name' => 'a']]]];
        yield 'repeater without max' => [['name' => 'f', 'elements' => [['repeater' => 'r', 'elements' => [['field' => 'text', 'name' => 'a']]]]]];
        yield 'bad method' => [['name' => 'f', 'method' => 'trace', 'elements' => [['field' => 'text', 'name' => 'a']]]];
        yield 'file without rules' => [['name' => 'f', 'elements' => [['field' => 'file', 'name' => 'a']]]];
        yield 'svg upload' => [['name' => 'f', 'elements' => [['field' => 'file', 'name' => 'a', 'upload' => ['types' => ['svg']]]]]];
        yield 'event attribute' => [['name' => 'f', 'elements' => [['field' => 'text', 'name' => 'a', 'attributes' => ['onfocus' => 'x']]]]];
    }

    /** @param array<mixed> $config */
    #[DataProvider('invalidConfigurations')]
    public function testConfigurationIsStrictAndInert(array $config): void
    {
        $this->expectException(InvalidDefinitionException::class);
        FormConfig::fromArray($config);
    }

    public function testCustomTypesAreRegisteredInCode(): void
    {
        $types = FieldTypeRegistry::defaults()->with('nota', static fn (string $name, \GouveaTech\FormBuilder\Config\ConfigReader $c) => Field::range($name, 1, $c->int('max') ?? 5));
        $form = FormConfig::fromArray(['name' => 'f', 'elements' => [['field' => 'nota', 'name' => 'n', 'max' => 10]]], $types);
        self::assertSame('range', $form->field('n')->type());
    }
}