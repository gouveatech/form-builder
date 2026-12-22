<?php

declare(strict_types=1);

/*
 * Quick start, runnable from the package or from vendor/gouveatech/form-builder:
 *   php examples/quickstart.php
 * Defines a form, renders it, then processes one invalid and one valid synthetic submission. In a real
 * application the CSRF store is NativeSessionCsrfTokenStore (or your session) and the input comes from
 * Input::fromGlobals() or Input::fromServerRequest(). Nothing is stored.
 */

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\FormBuilder\Submission\ProcessOptions;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Security\Csrf\CsrfTokenStoreInterface;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;

foreach ([dirname(__DIR__) . '/vendor/autoload.php', dirname(__DIR__, 3) . '/autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;
        break;
    }
}

// An in-memory CSRF store, only for this command-line demonstration.
$store = new class implements CsrfTokenStoreInterface {
    /** @var array<string, int> */
    private array $tokens = [];

    public function all(): array
    {
        return $this->tokens;
    }

    public function add(string $token, int $expiresAt, int $now, int $maximum): void
    {
        $this->tokens[$token] = $expiresAt;
    }

    public function clear(): void
    {
        $this->tokens = [];
    }
};
$csrf = new CsrfProtector($store);

// 1. Definition: declarative, immutable, validated when built.
$form = Form::post('contato')
    ->title('Fale conosco')
    ->add(
        Section::titled(
            'Seus dados',
            Field::text('nome')->label('Nome')->required()->maxLength(80)->columns(6),
            Field::email('email')->label('E-mail')->required()->columns(6),
            Field::select('assunto', ['duvida' => 'Dúvida', 'proposta' => 'Proposta'])->label('Assunto')->required()->emptyOption('Selecione'),
            Field::textarea('mensagem')->label('Mensagem')->required()->maxLength(500)->withCounter(),
        ),
    )
    ->submit('enviar', 'Enviar')
    ->build();

// 2. Rendering: escaped HTML from gouveatech/ui components, with the CSRF token.
$html = (new FormRenderer())->render($form, Ui::create()->scope(ThemeMode::Auto), null, RenderOptions::defaults()->withLocale('pt_BR')->withCsrfToken($csrf->issueToken()));
echo 'rendered: ', strlen($html->toString()), " bytes of HTML\n";

// 3. Processing: server-side validation; undeclared fields never reach the result.
$processor = new FormProcessor($csrf);
$options = ProcessOptions::defaults()->withLocale('pt_BR');
$invalid = $processor->process($form, Input::fromArrays('POST', [], ['_fb' => 'contato', '_token' => $csrf->issueToken(), 'email' => 'nao-e-email']), $options);
echo 'invalid submission: ', $invalid->status()->name, "\n";
foreach ($invalid->errors()->firsts() as $error) {
    echo '  ', $error->path, ': ', $error->message, "\n";
}

$valid = $processor->process($form, Input::fromArrays('POST', [], [
    '_fb' => 'contato',
    '_token' => $csrf->issueToken(),
    'nome' => 'Pessoa Fictícia',
    'email' => 'pessoa@exemplo.test',
    'assunto' => 'duvida',
    'mensagem' => 'Mensagem de demonstração.',
    'is_admin' => '1',
]), $options);
echo 'valid submission: ', $valid->status()->name, "\n";
echo '  data: ', json_encode($valid->data()->toArray(), JSON_UNESCAPED_UNICODE), "\n";
exit($invalid->isValid() || !$valid->isValid() || $valid->data()->has('is_admin') ? 1 : 0);
