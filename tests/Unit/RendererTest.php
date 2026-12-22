<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Unit;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Render\FieldRendererInterface;
use GouveaTech\FormBuilder\Render\FieldRendererRegistry;
use GouveaTech\FormBuilder\Render\FieldView;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderContext;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormState;
use GouveaTech\FormBuilder\Tests\Support\FormTestCase;
use GouveaTech\Ui\Exception\DuplicateIdException;
use GouveaTech\FormBuilder\Field\FieldInterface;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;

final class RendererTest extends FormTestCase
{
    private const XSS = '"><script>alert(1)</script><img src=x onerror=alert(2)>';

    private static function dom(string $html): \DOMDocument
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<!DOCTYPE html><html><body>' . $html . '</body></html>', LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private static function domCount(\DOMXPath $xpath, string $expression): int
    {
        return count(self::nodes($xpath, $expression));
    }

    /** @return list<\DOMElement> */
    private static function nodes(\DOMXPath $xpath, string $expression): array
    {
        $found = $xpath->query($expression);
        self::assertInstanceOf(\DOMNodeList::class, $found, $expression);
        $elements = [];
        foreach ($found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function everything(): \GouveaTech\FormBuilder\Definition\FormDefinition
    {
        return Form::post('tudo')->title('Tudo')->add(
            Section::titled('Texto', Field::text('nome')->required()->hint('Seu nome'), Field::email('email'), Field::password('senha'), Field::telephone('fone'), Field::url('site'), Field::textarea('obs')->maxLength(200)),
            Fieldset::legend('Números', Field::number('n'), Field::integer('i'), Field::decimal('d'), Field::money('m', 'BRL'), Field::range('r', 0, 10), Field::color('c')),
            Field::date('data'), Field::time('hora'), Field::dateTime('quando'),
            Field::select('s', ['a' => 'A', 'b' => 'B']), Field::multiSelect('ms', ['a' => 'A', 'b' => 'B']),
            Field::checkbox('aceite')->required(), Field::checkboxGroup('cg', ['a' => 'A', 'b' => 'B']), Field::radioGroup('rg', ['a' => 'A', 'b' => 'B']), Field::switch('ativo'),
            Field::hidden('h')->initial('1'),
            Field::file('arquivo', \GouveaTech\FormBuilder\Upload\UploadRules::accept(\GouveaTech\FormBuilder\Upload\FileType::pdf())),
            Field::files('anexos', \GouveaTech\FormBuilder\Upload\UploadRules::accept(\GouveaTech\FormBuilder\Upload\FileType::png())->maxFiles(3)),
            Field::cpf('cpf'), Field::cnpj('cnpj'), Field::cep('cep'), Field::brazilianPhone('cel'),
            Repeater::of('contatos', 'Contatos', 3, Field::text('nome'), Field::email('email')),
        )->build();
    }

    public function testRendersEveryFieldWithAccessibleStructure(): void
    {
        $html = $this->render($this->everything());
        $dom = self::dom($html);
        $xpath = new \DOMXPath($dom);
        self::assertSame(1, self::domCount($xpath, '//form[@id="fb-tudo" and @method="post" and @enctype="multipart/form-data" and @novalidate]'));
        // Every id is unique.
        $ids = [];
        foreach (self::nodes($xpath, '//*[@id]') as $node) {
            $ids[] = $node->getAttribute('id');
        }
        self::assertSame(array_unique($ids), $ids);
        // Every visible control has an associated label or is inside a labelled group.
        foreach (self::nodes($xpath, '//input[not(@type="hidden") and not(ancestor::template)] | //select | //textarea') as $control) {
            $id = $control->getAttribute('id');
            self::assertNotSame('', $id, $control->getAttribute('name'));
            $labelled = self::domCount($xpath, '//label[@for="' . $id . '"]') > 0 || $control->hasAttribute('aria-labelledby') || $control->hasAttribute('aria-label');
            self::assertTrue($labelled, 'Unlabelled control ' . $id);
        }
        // aria-describedby points at existing elements.
        foreach (self::nodes($xpath, '//*[@aria-describedby]') as $node) {
            foreach (explode(' ', $node->getAttribute('aria-describedby')) as $ref) {
                self::assertContains($ref, $ids, 'Dangling aria-describedby ' . $ref);
            }
        }
        self::assertGreaterThan(0, self::domCount($xpath, '//fieldset/legend'));
        self::assertSame(1, self::domCount($xpath, '//input[@name="_token"]'));
        self::assertSame(1, self::domCount($xpath, '//input[@name="_fb" and @value="tudo"]'));
        self::assertSame(1, self::domCount($xpath, '//*[@role="switch"]'));
        self::assertSame(1, self::domCount($xpath, '//select[@name="ms[]" and @multiple]'));
        self::assertGreaterThan(0, self::domCount($xpath, '//*[contains(@class,"gt-ui-form-grid")]'));
        self::assertStringContainsString('required', $html);
    }

    public function testNoInlineScriptsStylesOrHandlers(): void
    {
        $html = $this->render($this->everything());
        self::assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=|\son[a-z]+=|javascript:/i', $html);
    }

    public function testLabelsValuesAndOptionsAreEscaped(): void
    {
        $form = Form::post('xss')->title(self::XSS)->description(self::XSS)->add(
            Field::text('nome')->label(self::XSS)->hint(self::XSS)->placeholder(self::XSS)->attributes(['title' => self::XSS, 'data-x' => self::XSS]),
            Field::select('s', ['a' => self::XSS]),
            Field::radioGroup('r', ['a' => self::XSS]),
            Field::textarea('t'),
        )->submit('enviar', self::XSS)->build();
        $state = FormState::fromData($form, ['nome' => self::XSS, 't' => '</textarea>' . self::XSS])->withError('nome', self::XSS);
        $html = $this->render($form, $state);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('&lt;/textarea&gt;', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function forbiddenAttributes(): iterable
    {
        yield 'event handler' => [['onclick' => 'x']];
        yield 'style' => [['style' => 'color:red']];
        yield 'name override' => [['name' => 'is_admin']];
        yield 'id override' => [['id' => 'outro']];
        yield 'type override' => [['type' => 'hidden']];
        yield 'formaction' => [['formaction' => 'https://evil.example']];
        yield 'value override' => [['value' => 'x']];
        yield 'reserved data' => [['data-gt-x' => 'x']];
        yield 'reserved fb data' => [['data-fb-when' => 'x']];
        yield 'bad name' => [['a b' => 'x']];
    }

    /** @param array<string, string> $attributes */
    #[\PHPUnit\Framework\Attributes\DataProvider('forbiddenAttributes')]
    public function testUnsafeAttributesAreRefused(array $attributes): void
    {
        $this->expectException(InvalidDefinitionException::class);
        Field::text('a')->attributes($attributes);
    }

    public function testErrorsAreAnnouncedAndLinked(): void
    {
        $form = Form::post('c')->add(Field::text('nome')->required(), Field::radioGroup('tipo', ['a' => 'A'])->required())->build();
        $result = $this->submit($form, []);
        $html = $this->render($form, $result->state());
        $xpath = new \DOMXPath(self::dom($html));
        self::assertSame(1, self::domCount($xpath, '//*[@role="alert" and @tabindex="-1"]'));
        self::assertSame(1, self::domCount($xpath, '//a[@href="#fb-c-nome"]'));
        self::assertSame(1, self::domCount($xpath, '//a[@href="#fb-c-tipo-0"]'));
        self::assertSame(1, self::domCount($xpath, '//input[@id="fb-c-nome" and @aria-invalid="true"]'));
        $described = self::nodes($xpath, '//input[@id="fb-c-nome"]')[0]->getAttribute('aria-describedby');
        self::assertNotSame('', $described);
        foreach (explode(' ', $described) as $ref) {
            self::assertSame(1, self::domCount($xpath, '//*[@id="' . $ref . '"]'));
        }
    }

    public function testReadonlyChoicesAndConditions(): void
    {
        $form = Form::post('r')->add(
            Field::select('plano', ['a' => 'A', 'b' => 'B'])->readonly()->initial('a'),
            Field::checkbox('mais'),
            Field::text('detalhe')->visibleWhen(Condition::checked('mais')),
        )->build();
        $html = $this->render($form, FormState::fromData($form, ['plano' => 'a']));
        $xpath = new \DOMXPath(self::dom($html));
        self::assertSame(1, self::domCount($xpath, '//select[@id="fb-r-plano" and @disabled]'));
        self::assertSame(1, self::domCount($xpath, '//*[@data-fb-when="fb-r-mais"]'));
    }

    public function testRepeaterTemplatesAndButtons(): void
    {
        $form = Form::post('p')->add(Repeater::of('itens', 'Itens', 3, Field::text('produto'))->initialItems(1))->build();
        $html = $this->render($form);
        $xpath = new \DOMXPath(self::dom($html));
        self::assertSame(1, self::domCount($xpath, '//input[@name="itens[0][produto]"]'));
        self::assertSame(1, self::domCount($xpath, '//button[@name="_fb_action" and @value="add:itens" and @formnovalidate]'));
        self::assertSame(1, self::domCount($xpath, '//*[@data-fb-item-template and @data-fb-add-template]'));
        self::assertSame(1, self::domCount($xpath, '//*[@data-fb-repeater and @data-fb-max="3"]'));
    }

    public function testSameFormTwiceInOneScopeIsRefused(): void
    {
        $form = Form::post('dup')->add(Field::text('a'))->build();
        $scope = Ui::create()->scope(ThemeMode::Light);
        $renderer = new FormRenderer();
        $options = RenderOptions::defaults()->withCsrfToken($this->csrf->issueToken());
        $renderer->render($form, $scope, null, $options);
        $this->expectException(DuplicateIdException::class);
        $renderer->render($form, $scope, null, $options);
    }

    public function testCsrfTokenIsRequiredToRenderProtectedForms(): void
    {
        $form = Form::post('t')->add(Field::text('a'))->build();
        $this->expectException(\GouveaTech\FormBuilder\Exception\CsrfConfigurationException::class);
        (new FormRenderer())->render($form, Ui::create()->scope(ThemeMode::Light), null, RenderOptions::defaults());
    }

    public function testMethodOverrideHiddenField(): void
    {
        $html = $this->render(Form::delete('apagar')->add(Field::checkbox('confirmo')->required())->build());
        self::assertStringContainsString('name="_method" value="DELETE"', $html);
        self::assertStringContainsString('method="post"', $html);
    }

    public function testCardAndDialogWrappers(): void
    {
        $form = Form::post('w')->title('Janela')->add(Field::text('a'))->build();
        $options = RenderOptions::defaults()->withCsrfToken($this->csrf->issueToken());
        $card = (new FormRenderer())->renderInCard($form, Ui::create()->scope(ThemeMode::Light), null, $options)->toString();
        self::assertStringContainsString('gt-ui-card', $card);
        $dialog = (new FormRenderer())->renderInDialog($form, Ui::create()->scope(ThemeMode::Light), 'Abrir', null, $options)->toString();
        self::assertStringContainsString('<dialog', $dialog);
    }

    public function testCustomRendererIsUsed(): void
    {
        $renderer = new class implements FieldRendererInterface {
            public function render(FieldInterface $field, FieldView $view, RenderContext $context): TrustedHtml
            {
                return TrustedHtml::fromTrustedSource('<span class="custom">' . htmlspecialchars($view->id, ENT_QUOTES) . '</span>');
            }
        };
        $registry = FieldRendererRegistry::defaults()->with('text', $renderer);
        $form = Form::post('cr')->add(Field::text('a'))->build();
        $html = (new FormRenderer($registry))->render($form, Ui::create()->scope(ThemeMode::Light), null, RenderOptions::defaults()->withCsrfToken($this->csrf->issueToken()))->toString();
        self::assertStringContainsString('<span class="custom">fb-cr-a</span>', $html);
    }
}
