<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Examples\Catalog;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Examples\ExampleForms;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\FormBuilderResources;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Security\FieldAccess;
use GouveaTech\FormBuilder\Security\FieldAccessInterface;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\FormState;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\FormBuilder\Submission\SubmissionResult;
use GouveaTech\FormBuilder\Submission\SubmissionStatus;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use GouveaTech\Ui\UiResources;

/**
 * Executable catalogue of every field, state and example form, with fictitious data only. Nothing submitted is
 * stored: valid submissions are shown back as data and discarded, uploaded files are only inspected.
 *
 * Needs only the package's required dependencies (plus gouveatech/brazilian-data and gouveatech/money for the
 * Brazilian and money fields), so it runs from vendor/gouveatech/form-builder in any Composer project.
 * Every HTML response carries a strict Content-Security-Policy without 'unsafe-inline' or 'unsafe-eval'.
 */
final class CatalogApp
{
    public const CSP = "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'";

    public const LOCALE = 'pt_BR';

    /** Two fictitious tenants (the same palettes as the gouveatech/ui catalogue, audited for contrast). */
    public const TENANTS = [
        'aurora' => [
            'shared' => ['--gt-radius-md' => '0.25rem', '--gt-radius-lg' => '0.375rem'],
            'light' => [
                '--gt-color-brand' => '#0b5d1e', '--gt-color-link' => '#0b5d1e', '--gt-color-link-hover' => '#084a17',
                '--gt-color-action-bg' => '#0b5d1e', '--gt-color-action-bg-hover' => '#084a17', '--gt-color-action-bg-active' => '#063812',
                '--gt-color-focus-ring' => '#0b5d1e',
            ],
            'dark' => [
                '--gt-color-brand' => '#7fd69a', '--gt-color-link' => '#8fe0a8', '--gt-color-link-hover' => '#b5ecc6',
                '--gt-color-action-bg' => '#7fd69a', '--gt-color-action-bg-hover' => '#a3e3b6', '--gt-color-action-bg-active' => '#c4eecf',
                '--gt-color-focus-ring' => '#7fd69a',
            ],
        ],
        'boreal' => [
            'shared' => ['--gt-radius-md' => '0.75rem', '--gt-radius-lg' => '1rem', '--gt-font-family-brand' => '"Georgia", "Times New Roman", serif'],
            'light' => [
                '--gt-color-brand' => '#6b1d7a', '--gt-color-link' => '#6b1d7a', '--gt-color-link-hover' => '#57166a',
                '--gt-color-action-bg' => '#6b1d7a', '--gt-color-action-bg-hover' => '#57166a', '--gt-color-action-bg-active' => '#45105a',
                '--gt-color-focus-ring' => '#6b1d7a',
            ],
            'dark' => [
                '--gt-color-brand' => '#d9a6e6', '--gt-color-link' => '#e3bdee', '--gt-color-link-hover' => '#efd8f5',
                '--gt-color-action-bg' => '#d9a6e6', '--gt-color-action-bg-hover' => '#e6c3ef', '--gt-color-action-bg-active' => '#f0dcf5',
                '--gt-color-focus-ring' => '#d9a6e6',
            ],
        ],
    ];

    /** Served modules: URL name => absolute file. */
    private const UI_MODULES = ['ui-dialog' => 'dialog'];

    private readonly Ui $ui;
    private readonly FormRenderer $renderer;
    private readonly FormProcessor $processor;

    public function __construct(private readonly CsrfProtector $csrf)
    {
        $this->ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig(self::TENANTS)));
        $this->renderer = new FormRenderer();
        $this->processor = new FormProcessor($csrf);
    }

    /**
     * @param array<mixed> $query
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function handle(string $method, string $path, array $query, Input $input): array
    {
        $asset = $this->asset($path);
        if ($asset !== null) {
            return $asset;
        }
        if ($path === '/favicon.ico') {
            return ['status' => 204, 'headers' => ['Cache-Control' => 'max-age=86400'], 'body' => ''];
        }
        if ($path === '/csp-control') {
            // Deliberate violations, used only to prove that the browser check detects them.
            return $this->html(200, '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Controle CSP</title><style>body{color:red}</style></head><body><p style="color:red">x</p><script>document.title="x"</script></body></html>');
        }
        $theme = ThemeMode::tryFrom(is_string($query['theme'] ?? null) ? $query['theme'] : 'auto') ?? ThemeMode::Auto;
        $tenant = is_string($query['tenant'] ?? null) && isset(self::TENANTS[$query['tenant']]) ? $query['tenant'] : null;
        if ($path === '/') {
            return $this->catalogPage($theme, $tenant, $input);
        }
        if ($path === '/tenants') {
            return $this->tenantsPage($theme, $input);
        }
        if ($path === '/janelas') {
            return $this->windowsPage($theme, $tenant, $input);
        }
        if (preg_match('~\A/exemplos/([a-z]{1,20})\z~D', $path, $match) === 1 && isset(ExampleForms::EXAMPLES[$match[1]])) {
            return $this->examplePage($match[1], $theme, $tenant, $input);
        }

        return ['status' => 404, 'headers' => ['Content-Type' => 'text/plain; charset=utf-8', 'X-Content-Type-Options' => 'nosniff'], 'body' => 'Not found'];
    }

    /** Every field type, in one form. */
    public static function allFields(): FormDefinition
    {
        $files = UploadRules::accept(FileType::pdf(), FileType::png())->maxBytes(1_000_000)->maxFiles(2);

        return Form::post('catalogo')
            ->title('Todos os campos')
            ->add(
                Section::titled(
                    'Texto',
                    Field::text('texto')->label('Texto')->hint('Até 80 caracteres.')->maxLength(80)->columns(6),
                    Field::email('email')->label('E-mail')->placeholder('nome@exemplo.test')->columns(6),
                    Field::password('senha')->label('Senha')->hint('Nunca é reapresentada.')->columns(6),
                    Field::telephone('telefone')->label('Telefone internacional')->columns(6),
                    Field::url('site')->label('URL')->placeholder('https://')->columns(6),
                    Field::hidden('origem')->initial('catalogo'),
                    Field::color('cor')->label('Cor')->initial('#0b5d1e')->columns(6),
                    Field::textarea('mensagem')->label('Texto longo')->maxLength(200)->withCounter(),
                ),
                Section::titled(
                    'Números e datas',
                    Field::integer('inteiro')->label('Inteiro')->min(0)->max(100)->columns(4),
                    Field::decimal('decimal')->label('Decimal')->scale(3)->columns(4),
                    Field::number('numero')->label('Número')->step('0.5')->columns(4),
                    Field::money('valor')->label('Valor (R$)')->columns(4),
                    Field::date('data')->label('Data')->columns(4),
                    Field::time('hora')->label('Hora')->columns(4),
                    Field::dateTime('momento')->label('Data e hora')->columns(6),
                    Field::range('nota', 0, 10)->label('Nota')->initial('7')->columns(6),
                ),
                Section::titled(
                    'Escolhas',
                    Field::select('plano', ['basico' => 'Básico', 'pro' => 'Profissional'])->label('Seleção')->emptyOption('Selecione')->columns(6),
                    Field::multiSelect('areas', ['norte' => 'Norte', 'sul' => 'Sul', 'leste' => 'Leste', 'oeste' => 'Oeste'])->label('Seleção múltipla')->columns(6),
                    Field::radioGroup('contato', ['email' => 'E-mail', 'telefone' => 'Telefone'])->label('Grupo de opções')->inline()->columns(6),
                    Field::checkboxGroup('interesses', ['php' => 'PHP', 'css' => 'CSS', 'a11y' => 'Acessibilidade'])->label('Grupo de caixas')->inline()->columns(6),
                    Field::checkbox('aceite')->label('Caixa de seleção')->columns(6),
                    Field::switch('alertas')->label('Interruptor')->columns(6),
                    Field::text('detalhe')->label('Campo condicional (aparece com "Telefone")')->visibleWhen(Condition::equals('contato', 'telefone')),
                ),
                Section::titled(
                    'Brasil',
                    Field::cpf('cpf')->label('CPF')->columns(6),
                    Field::cnpj('cnpj')->label('CNPJ')->columns(6),
                    Field::cep('cep')->label('CEP')->columns(6),
                    Field::brazilianPhone('celular')->label('Telefone brasileiro')->columns(6),
                ),
                Section::titled(
                    'Arquivos',
                    Field::file('arquivo', UploadRules::accept(FileType::pdf(), FileType::png())->maxBytes(1_000_000))->label('Arquivo')->columns(6),
                    Field::files('anexos', $files)->label('Vários arquivos')->columns(6),
                ),
            )
            ->submit('enviar', 'Enviar')
            ->build();
    }

    /** States: required with error, disabled, read-only, long label and value, hidden label. */
    public static function states(): FormDefinition
    {
        $long = 'Rótulo propositalmente longo para verificar a quebra de linha em colunas estreitas sem rolagem horizontal';

        return Form::post('estados')
            ->title('Estados')
            ->add(
                Field::text('obrigatorio')->label('Obrigatório (com erro)')->required()->columns(6),
                Field::email('invalido')->label('E-mail inválido')->columns(6),
                Field::text('desabilitado')->label('Desabilitado')->disabled()->initial('Valor fixo')->columns(4),
                Field::text('leitura')->label('Somente leitura')->readonly()->initial('Somente leitura')->columns(4),
                Field::select('selecao_leitura', ['a' => 'Opção A', 'b' => 'Opção B'])->label('Seleção somente leitura')->readonly()->initial('b')->columns(4),
                Field::text('longo')->label($long)->maxLength(2500),
                Field::text('rotulo_oculto')->label('Busca (rótulo só para leitores de tela)')->hideLabel()->placeholder('Buscar'),
                Field::checkbox('aceite_estado')->label('Aceite obrigatório (com erro)')->required(),
            )
            ->submit('enviar', 'Enviar')
            ->build();
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function catalogPage(ThemeMode $theme, ?string $tenant, Input $input): array
    {
        $scope = $this->ui->scope($theme, $tenant);
        $all = self::allFields();
        $states = self::states();
        [$allHtml, $allStatus] = $this->processAndRender($all, $scope, $input, FieldAccess::allowAll());
        $statesResult = $this->processor->process($states, Input::fromArrays('POST', [], [
            '_fb' => 'estados',
            '_token' => $this->csrf->issueToken(),
            'obrigatorio' => '',
            'invalido' => 'nome@',
            'longo' => str_repeat('valor-sem-espacos-', 40),
        ]), $this->processOptions(FieldAccess::allowAll()));
        $statesHtml = $this->renderer->render($states, $scope, $statesResult->state(), $this->renderOptions(FieldAccess::allowAll()));

        $examples = [];
        foreach (ExampleForms::EXAMPLES as $slug => $title) {
            $examples[] = Element::render('li', Attributes::none(), $scope->render('link', ['href' => '/exemplos/' . $slug . $this->query($theme, $tenant), 'label' => $title]));
        }
        $main = TrustedHtml::join(
            $this->switcher($scope, $theme, $tenant, '/'),
            $this->section($scope, 'exemplos', 'Exemplos completos', TrustedHtml::join(
                Element::render('ul', Attributes::of(['class' => 'gt-stack']), TrustedHtml::join(...$examples)),
                $scope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                    $scope->render('link', ['href' => '/tenants' . $this->query($theme, null), 'label' => 'Comparar dois tenants', 'variant' => 'button-secondary']),
                    $scope->render('link', ['href' => '/janelas' . $this->query($theme, $tenant), 'label' => 'Formulário em card e em diálogo', 'variant' => 'button-secondary']),
                )]),
            )),
            $this->section($scope, 'campos', 'Campos', $allHtml),
            $this->section($scope, 'estados', 'Estados de foco, erro e bloqueio', $statesHtml),
        );

        return $this->html($allStatus, $this->layout($scope, 'Catálogo do Form Builder', $main, $tenant));
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function examplePage(string $slug, ThemeMode $theme, ?string $tenant, Input $input): array
    {
        $scope = $this->ui->scope($theme, $tenant);
        $form = ExampleForms::for($slug);
        $access = $slug === 'multitenant' ? ExampleForms::accessFor($tenant) : FieldAccess::allowAll();
        if ($slug === 'erros' && $input->method() === 'GET') {
            $input = Input::fromArrays('POST', [], ['_fb' => 'cliente', '_token' => $this->csrf->issueToken()] + ExampleForms::invalidCliente());
        }
        [$html, $status] = $this->processAndRender($form, $scope, $input, $access);
        $intro = $slug === 'multitenant'
            ? $scope->render('alert', ['tone' => 'info', 'message' => 'Tenant atual: ' . ($tenant ?? 'base') . '. Aurora oculta o desconto; Boreal o mostra somente para leitura. O servidor ignora valores enviados para campos ocultos ou somente leitura.'])
            : TrustedHtml::empty();
        $main = TrustedHtml::join($this->switcher($scope, $theme, $tenant, '/exemplos/' . $slug), $intro, $html);

        return $this->html($status, $this->layout($scope, ExampleForms::EXAMPLES[$slug], $main, $tenant));
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function tenantsPage(ThemeMode $theme, Input $input): array
    {
        $page = $this->ui->scope($theme, null);
        $columns = [];
        foreach (array_keys(self::TENANTS) as $tenant) {
            $scope = $this->ui->scope($theme, $tenant, 'gt' . $tenant);
            $form = ExampleForms::multitenant('solicitacao-' . $tenant);
            [$html] = $this->processAndRender($form, $scope, $input, ExampleForms::accessFor($tenant));
            $columns[] = $scope->themed(TrustedHtml::join(
                Element::render('h2', Attributes::none(), 'Tenant ' . ucfirst($tenant)),
                $html,
            ), 'section');
        }
        $main = TrustedHtml::join(
            $this->switcher($page, $theme, null, '/tenants'),
            $page->render('grid', ['columns' => '2'], ['content' => TrustedHtml::join(...$columns)]),
        );

        return $this->html(200, $this->layout($page, 'Dois tenants independentes', $main, null, array_keys(self::TENANTS)));
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function windowsPage(ThemeMode $theme, ?string $tenant, Input $input): array
    {
        $scope = $this->ui->scope($theme, $tenant);
        $card = Form::post('contato-card')->title('Fale conosco')->description('Formulário dentro de um card.')
            ->add(Field::text('nome')->label('Nome')->required()->columns(6), Field::email('email')->label('E-mail')->required()->columns(6), Field::textarea('mensagem')->label('Mensagem')->required()->maxLength(300))
            ->submit('enviar', 'Enviar')->build();
        $dialog = Form::post('convite')->title('Convidar pessoa')
            ->add(Field::email('email')->label('E-mail da pessoa convidada')->required(), Field::select('papel', ['leitura' => 'Leitura', 'edicao' => 'Edição'])->label('Permissão')->required()->emptyOption('Selecione'))
            ->submit('convidar', 'Enviar convite')->build();
        $cardState = $this->stateFor($card, $input, FieldAccess::allowAll());
        $dialogState = $this->stateFor($dialog, $input, FieldAccess::allowAll());
        $main = TrustedHtml::join(
            $this->switcher($scope, $theme, $tenant, '/janelas'),
            $this->renderer->renderInCard($card, $scope, $cardState, $this->renderOptions(FieldAccess::allowAll())),
            $this->renderer->renderInDialog($dialog, $scope, 'Convidar pessoa', $dialogState, $this->renderOptions(FieldAccess::allowAll())),
        );

        return $this->html(200, $this->layout($scope, 'Formulários em card e em diálogo', $main, $tenant));
    }

    private function stateFor(FormDefinition $form, Input $input, FieldAccessInterface $access): ?FormState
    {
        $result = $this->processor->process($form, $input, $this->processOptions($access));

        return $result->isSubmitted() && !$result->isValid() ? $result->state() : null;
    }

    /** @return array{0: TrustedHtml, 1: int} */
    private function processAndRender(FormDefinition $form, RenderScope $scope, Input $input, FieldAccessInterface $access): array
    {
        $result = $this->processor->process($form, $input, $this->processOptions($access));
        $state = match ($result->status()) {
            SubmissionStatus::NotSubmitted, SubmissionStatus::Valid => null,
            default => $result->state(),
        };
        $html = $this->renderer->render($form, $scope, $state, $this->renderOptions($access));
        if ($result->isValid()) {
            $html = TrustedHtml::join($this->success($scope, $result), $html);
        }

        return [$html, self::statusOf($result)];
    }

    private function success(RenderScope $scope, SubmissionResult $result): TrustedHtml
    {
        $json = json_encode(self::printable($result->data()->toArray()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $scope->render('alert', ['tone' => 'success', 'title' => 'Envio válido (ação "' . (string) $result->action() . '")', 'message' => 'Os dados abaixo foram validados no servidor e descartados: nada foi gravado.', 'live' => 'polite'], [
            'content' => Element::render('pre', Attributes::of(['class' => 'gt-fb-result']), $json === false ? '' : $json),
        ]);
    }

    /** Files are summarised: their content is never shown. */
    private static function printable(mixed $value): mixed
    {
        if ($value instanceof UploadedFile) {
            return ['arquivo' => $value->clientName(), 'bytes' => $value->size(), 'tipo_detectado' => $value->detectedType()?->mediaType];
        }
        if (is_array($value)) {
            return array_map(self::printable(...), $value);
        }

        return $value;
    }

    private static function statusOf(SubmissionResult $result): int
    {
        return match ($result->status()) {
            SubmissionStatus::Invalid => 422,
            SubmissionStatus::Rejected => $result->rejection()?->httpStatus() ?? 400,
            default => 200,
        };
    }

    private function processOptions(FieldAccessInterface $access): ProcessOptions
    {
        return ProcessOptions::defaults()->withLocale(self::LOCALE)->withFieldAccess($access);
    }

    private function renderOptions(FieldAccessInterface $access): RenderOptions
    {
        return RenderOptions::defaults()->withLocale(self::LOCALE)->withFieldAccess($access)->withCsrfToken($this->csrf->issueToken());
    }

    private function switcher(RenderScope $scope, ThemeMode $theme, ?string $tenant, string $path): TrustedHtml
    {
        $themes = [];
        foreach ([ThemeMode::Auto, ThemeMode::Light, ThemeMode::Dark] as $mode) {
            $themes[] = ['label' => ['auto' => 'Automático', 'light' => 'Claro', 'dark' => 'Escuro'][$mode->value], 'href' => $path . $this->query($mode, $tenant), 'current' => $mode === $theme];
        }
        $tenants = [['label' => 'Base', 'href' => $path . $this->query($theme, null), 'current' => $tenant === null]];
        foreach (array_keys(self::TENANTS) as $id) {
            $tenants[] = ['label' => ucfirst($id), 'href' => $path . $this->query($theme, $id), 'current' => $tenant === $id];
        }

        return $scope->render('stack', ['direction' => 'horizontal', 'justify' => 'between'], ['content' => TrustedHtml::join(
            $scope->render('navigation', ['label' => 'Tema', 'items' => $themes]),
            $path === '/tenants' ? TrustedHtml::empty() : $scope->render('navigation', ['label' => 'Tenant', 'items' => $tenants]),
        )]);
    }

    private function section(RenderScope $scope, string $id, string $title, TrustedHtml $content): TrustedHtml
    {
        $scope->claimId($id);
        $headingId = $scope->id('section');

        return Element::render('section', Attributes::of(['class' => 'gt-stack', 'id' => $id, 'aria-labelledby' => $headingId]), TrustedHtml::join(
            Element::render('h2', Attributes::of(['id' => $headingId]), $title),
            $content,
        ));
    }

    /** @param list<string> $extraTenants tenant stylesheets for nested themed regions */
    private function layout(RenderScope $scope, string $title, TrustedHtml $main, ?string $tenant, array $extraTenants = []): string
    {
        $themes = $this->ui->configuration()->tenantThemes;
        $head = [
            '<meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1">',
            $scope->colorSchemeMeta()->toString(),
            '<title>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5) . ' | GouveaTech Form Builder</title>',
            UiResources::foundation()->linkTag('/assets/foundation.css'),
            '<link rel="stylesheet" href="/assets/ui.css">',
            '<link rel="stylesheet" href="/assets/form-builder.css">',
        ];
        foreach (array_unique(array_filter([$tenant, ...$extraTenants])) as $id) {
            $head[] = $themes->stylesheet($id)->linkTag('/assets/tenant/' . $id . '.css');
        }
        foreach (['ui-dialog', 'form', 'mask', 'repeater'] as $module) {
            $head[] = '<script type="module" src="/assets/js/' . $module . '.mjs"></script>';
        }
        $nav = $scope->render('navigation', ['label' => 'Principal', 'items' => [
            ['label' => 'Catálogo', 'href' => '/', 'current' => $title === 'Catálogo do Form Builder'],
            ['label' => 'Tenants', 'href' => '/tenants', 'current' => $title === 'Dois tenants independentes'],
            ['label' => 'Card e diálogo', 'href' => '/janelas', 'current' => $title === 'Formulários em card e em diálogo'],
        ]]);

        return '<!DOCTYPE html><html lang="pt-BR"' . $scope->rootAttributes()->render() . '><head>' . implode('', $head) . '</head><body>'
            . '<a class="gt-skip-link" href="#conteudo">Pular para o conteúdo</a>'
            . '<header class="gt-header"><div class="gt-container gt-header__inner"><strong>GouveaTech Form Builder</strong>' . $nav . '</div></header>'
            . '<main id="conteudo" tabindex="-1" class="gt-container gt-section gt-stack">'
            . '<h1>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5) . '</h1>'
            . '<p>Demonstração com dados exclusivamente fictícios. Nada é gravado.</p>'
            . $main
            . '</main><footer class="gt-footer"><div class="gt-container">GouveaTech Form Builder 0.1.1 · MIT</div></footer></body></html>';
    }

    /** @return array{status: int, headers: array<string, string>, body: string}|null */
    private function asset(string $path): ?array
    {
        if (!str_starts_with($path, '/assets/')) {
            return null;
        }
        $themes = $this->ui->configuration()->tenantThemes;
        if (preg_match('~\A/assets/tenant/([a-z0-9-]{1,32})\.css\z~D', $path, $match) === 1) {
            return $themes->has($match[1]) ? self::file('css', $themes->stylesheet($match[1])->css) : null;
        }
        if (preg_match('~\A/assets/js/([a-z-]{1,20})\.mjs\z~D', $path, $match) === 1) {
            $file = isset(self::UI_MODULES[$match[1]]) ? UiResources::modulePath(self::UI_MODULES[$match[1]])
                : (isset(FormBuilderResources::MODULES[$match[1]]) ? FormBuilderResources::modulePath($match[1]) : null);
            $body = $file === null ? false : file_get_contents($file);

            return $body === false ? null : self::file('js', $body);
        }

        return match ($path) {
            '/assets/foundation.css' => self::file('css', UiResources::foundation()->css),
            '/assets/ui.css' => self::file('css', UiResources::stylesheet()->css),
            '/assets/form-builder.css' => self::file('css', FormBuilderResources::stylesheet()),
            default => null,
        };
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private static function file(string $kind, string $body): array
    {
        return ['status' => 200, 'headers' => [
            'Content-Type' => $kind === 'css' ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ], 'body' => $body];
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function html(int $status, string $body): array
    {
        return ['status' => $status, 'headers' => [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => self::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ], 'body' => $body];
    }

    private function query(ThemeMode $theme, ?string $tenant): string
    {
        $parameters = array_filter(['theme' => $theme === ThemeMode::Auto ? null : $theme->value, 'tenant' => $tenant]);

        return $parameters === [] ? '' : '?' . http_build_query($parameters);
    }
}