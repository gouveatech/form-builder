<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Integration;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\FormBuilderResources;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Integration\Assets\FormBuilderAssets;
use GouveaTech\FormBuilder\Integration\I18n\I18nTextResolver;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Submission\Rejection;
use GouveaTech\FormBuilder\Submission\SubmissionStatus;
use GouveaTech\FormBuilder\Tests\Support\FormTestCase;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;
use GouveaTech\I18n\Catalog\ArrayCatalogLoader;
use GouveaTech\I18n\Locale\LocaleContext;
use GouveaTech\I18n\Translation\Translator;
use GouveaTech\I18n\Translation\TranslatorConfig;
use GouveaTech\Money\Money;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

final class IntegrationTest extends FormTestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    private const PNG = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\rIDATx\x9cc\xf8\x0f\x00\x00\x01\x01\x00\x05\x18\xd8N\x00\x00\x00\x00IEND\xaeB`\x82";

    /** @var list<string> */
    private array $temp = [];

    protected function tearDown(): void
    {
        foreach ($this->temp as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function file(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fbt');
        self::assertIsString($path);
        file_put_contents($path, $bytes);
        $this->temp[] = $path;

        return $path;
    }

    public function testI18nResolverTranslatesAndFallsBack(): void
    {
        $translator = new Translator(new ArrayCatalogLoader([
            'pt-BR' => ['forms' => ['app' => ['nome' => 'Nome completo'], 'fb' => ['error' => ['required' => 'Campo {attribute} é obrigatório.']]]],
        ]), new LocaleContext(), new TranslatorConfig('pt-BR', 'pt-BR'));
        $resolver = new I18nTextResolver($translator);
        $form = Form::post('i')->add(Field::text('nome')->label(\GouveaTech\FormBuilder\Text\Text::key('app.nome', [], 'Nome'))->required(), Field::text('apelido')->label(\GouveaTech\FormBuilder\Text\Text::key('app.apelido', [], 'Apelido')))->build();
        $html = (new FormRenderer(null, $resolver))->render($form, Ui::create()->scope(ThemeMode::Light), null, RenderOptions::defaults()->withLocale('pt_BR')->withCsrfToken($this->csrf->issueToken()))->toString();
        self::assertStringContainsString('Nome completo', $html);
        self::assertStringContainsString('>Apelido<', $html);
        $result = (new FormProcessor($this->csrf, $resolver))->process($form, Input::fromArrays('POST', [], ['_fb' => 'i', '_token' => $this->csrf->issueToken()]), ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertSame('Campo Nome completo é obrigatório.', $result->errors()->first('nome')?->message);
    }

    public function testAssetsCatalogListsFormBuilderResources(): void
    {
        $catalog = FormBuilderAssets::catalog();
        self::assertNotSame([], $catalog->all());
        foreach (FormBuilderAssets::definitions() as $definition) {
            self::assertFileExists(FormBuilderAssets::sourceRoot() . '/' . $definition->source);
        }
        self::assertFileExists(FormBuilderResources::stylesheetPath());
        foreach (array_keys(FormBuilderResources::MODULES) as $module) {
            $js = (string) file_get_contents(FormBuilderResources::modulePath($module));
            self::assertDoesNotMatchRegularExpression('/\beval\s*\(|new Function|innerHTML\s*=|document\.write/', $js, $module);
        }
        $css = (string) file_get_contents(FormBuilderResources::stylesheetPath());
        self::assertStringContainsString('prefers-reduced-motion', $css);
        self::assertStringContainsString('forced-colors', $css);
        self::assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b|rgb\(/i', $css, 'Only Design System tokens.');
    }

    public function testPsr7RequestWithUploads(): void
    {
        $factory = new Psr17Factory();
        $form = Form::post('docs')->add(
            Field::text('titulo')->required(),
            Field::file('contrato', UploadRules::accept(FileType::pdf())->maxBytes(10_000))->required(),
        )->build();
        $request = $factory->createServerRequest('POST', '/docs')
            ->withParsedBody(['_fb' => 'docs', '_token' => $this->csrf->issueToken(), 'titulo' => 'Contrato sintético'])
            ->withUploadedFiles(['contrato' => $factory->createUploadedFile($factory->createStream(self::PDF), strlen(self::PDF), UPLOAD_ERR_OK, 'contrato.pdf', 'image/png')]);
        $result = (new FormProcessor($this->csrf))->process($form, Input::fromServerRequest($request));
        self::assertTrue($result->isValid(), json_encode($result->errors()->messages()) ?: '');
        self::assertSame('application/pdf', $result->data()->file('contrato')?->detectedType()?->mediaType);

        $disguised = $factory->createServerRequest('POST', '/docs')
            ->withParsedBody(['_fb' => 'docs', '_token' => $this->csrf->issueToken(), 'titulo' => 'X'])
            ->withUploadedFiles(['contrato' => $factory->createUploadedFile($factory->createStream(self::PNG), strlen(self::PNG), UPLOAD_ERR_OK, 'contrato.pdf', 'application/pdf')]);
        $refused = (new FormProcessor($this->csrf))->process($form, Input::fromServerRequest($disguised));
        self::assertSame('file_type_not_allowed', $refused->errors()->first('contrato')?->code);
        self::assertTrue($refused->state()->filesDiscarded());
        // Right content, wrong extension: both must agree.
        $renamed = $factory->createServerRequest('POST', '/docs')
            ->withParsedBody(['_fb' => 'docs', '_token' => $this->csrf->issueToken(), 'titulo' => 'X'])
            ->withUploadedFiles(['contrato' => $factory->createUploadedFile($factory->createStream(self::PDF), strlen(self::PDF), UPLOAD_ERR_OK, 'contrato.exe', 'application/pdf')]);
        self::assertSame('file_type_not_allowed', (new FormProcessor($this->csrf))->process($form, Input::fromServerRequest($renamed))->errors()->first('contrato')?->code);
    }

    public function testUploadLimits(): void
    {
        $form = Form::post('up')->add(
            Field::files('fotos', UploadRules::accept(FileType::png())->maxBytes(1_000)->maxFiles(2)),
        )->build();
        $png = fn () => UploadedFile::fromTrustedPath($this->file(self::PNG), 'foto.png', 'image/png');
        self::assertTrue($this->submit($form, [], ['fotos' => [$png(), $png()]])->isValid());
        self::assertSame('too_many_files', $this->submit($form, [], ['fotos' => [$png(), $png(), $png()]])->errors()->first('fotos')?->code);
        $big = UploadedFile::fromTrustedPath($this->file(self::PNG . str_repeat("\0", 2_000)), 'grande.png', 'image/png');
        self::assertSame('file_too_large', $this->submit($form, [], ['fotos' => [$big]])->errors()->first('fotos')?->code);
        $empty = UploadedFile::fromTrustedPath($this->file(''), 'vazio.png', 'image/png');
        self::assertSame('file_empty', $this->submit($form, [], ['fotos' => [$empty]])->errors()->first('fotos')?->code);
        $failed = UploadedFile::failed(UPLOAD_ERR_PARTIAL, 'parcial.png');
        self::assertSame('file_upload_error', $this->submit($form, [], ['fotos' => [$failed]])->errors()->first('fotos')?->code);
        $html = UploadedFile::fromTrustedPath($this->file('<html><script>alert(1)</script>'), 'x.png', 'image/png');
        self::assertSame('file_type_not_allowed', $this->submit($form, [], ['fotos' => [$html]])->errors()->first('fotos')?->code);
        // A file sent to a field that is not a file field is ignored, and an undeclared upload never surfaces.
        $text = Form::post('t')->add(Field::text('nome'))->build();
        $result = $this->submit($text, ['nome' => 'A'], ['nome' => $png(), 'extra' => $png()]);
        self::assertSame(['nome' => 'A'], $result->data()->toArray());
    }

    public function testNonSeekablePsrUploadIsRejectedWithoutConsumingItsStream(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getSize')->willReturn(strlen(self::PDF));
        $stream->method('isSeekable')->willReturn(false);
        $stream->expects(self::never())->method('read');

        $psrFile = $this->createMock(UploadedFileInterface::class);
        $psrFile->method('getError')->willReturn(UPLOAD_ERR_OK);
        $psrFile->method('getSize')->willReturn(strlen(self::PDF));
        $psrFile->method('getClientFilename')->willReturn('contrato.pdf');
        $psrFile->method('getClientMediaType')->willReturn('application/pdf');
        $psrFile->method('getStream')->willReturn($stream);

        $form = Form::post('docs')->add(
            Field::file('contrato', UploadRules::accept(FileType::pdf())->maxBytes(10_000)),
        )->build();
        $result = (new FormProcessor($this->csrf))->process(
            $form,
            Input::fromArrays('POST', [], ['_fb' => 'docs', '_token' => $this->csrf->issueToken()], ['contrato' => UploadedFile::fromPsr($psrFile)]),
        );

        self::assertSame('file_upload_error', $result->errors()->first('contrato')?->code);
    }

    public function testTooManyUploadsInRequestIsRejected(): void
    {
        $form = Form::post('up')->limits(\GouveaTech\FormBuilder\Definition\Limits::defaults()->with(['maxFiles' => 2]))->add(
            Field::files('fotos', UploadRules::accept(FileType::png())->maxFiles(2)),
        )->build();
        $png = fn () => UploadedFile::fromTrustedPath($this->file(self::PNG), 'foto.png', 'image/png');
        self::assertSame(Rejection::InputTooLarge, $this->submit($form, [], ['fotos' => [$png(), $png()], 'outros' => [$png(), $png()]])->rejection());
    }

    public function testBrazilianFieldsAndMoney(): void
    {
        $form = Form::post('br')->add(
            Field::cpf('cpf')->required(),
            Field::cnpj('cnpj'),
            Field::cep('cep'),
            Field::brazilianPhone('cel'),
            Field::money('valor', 'BRL')->min('0.01'),
        )->build();
        $ok = $this->submit($form, ['cpf' => '529.982.247-25', 'cnpj' => '11.222.333/0001-81', 'cep' => '01001-000', 'cel' => '(11) 98765-4321', 'valor' => '1.234,56'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        self::assertTrue($ok->isValid(), json_encode($ok->errors()->messages()) ?: '');
        self::assertSame('52998224725', $ok->data()->string('cpf'));
        self::assertSame('11222333000181', $ok->data()->string('cnpj'));
        self::assertSame('01001000', $ok->data()->string('cep'));
        self::assertSame('+5511987654321', $ok->data()->string('cel'));
        $money = $ok->data()->money('valor');
        self::assertInstanceOf(Money::class, $money);
        self::assertSame('1234.56', $money->decimal());
        self::assertSame('123456', $money->minorUnits());

        $bad = $this->submit($form, ['cpf' => '111.111.111-11', 'cnpj' => '11.222.333/0001-80', 'cep' => '123', 'cel' => '123', 'valor' => '1,234'], options: ProcessOptions::defaults()->withLocale('pt_BR'));
        foreach (['cpf', 'cnpj', 'cep', 'cel', 'valor'] as $field) {
            self::assertTrue($bad->errors()->has($field), $field);
        }
        self::assertSame('111.111.111-11', $bad->state()->value('cpf'));
        self::assertSame(SubmissionStatus::Invalid, $bad->status());
    }
}
