<?php

declare(strict_types=1);

/**
 * Installs the committed HEAD as a consumer would (git archive + stable Packagist dependencies, with the
 * optional gouveatech/brazilian-data and gouveatech/money used by the catalogue), checks the distributed file
 * set, runs a smoke test against vendor/, then serves the catalogue FROM vendor/gouveatech/form-builder on
 * loopback and drives real HTTP requests: pages, assets, CSRF-protected valid and invalid submissions.
 * Commit first: uncommitted changes are not part of the archive. Usage: php scripts/consumer-check.php
 */

require __DIR__ . '/support.php';

$root = dirname(__DIR__);
$work = fbConsumer($root, 'consumer', ['gouveatech/brazilian-data' => '^0.2.0', 'gouveatech/money' => '^0.1.0']);
$app = $work . '/app';
$installed = $app . '/vendor/gouveatech/form-builder';

$present = ['src/Definition/Form.php', 'src/Submission/FormProcessor.php', 'src/Render/FormRenderer.php', 'resources/css/gouveatech-form-builder.css', 'resources/js/form.mjs', 'resources/js/mask.mjs', 'resources/js/repeater.mjs', 'examples/ExampleForms.php', 'examples/Catalog/CatalogApp.php', 'examples/Catalog/router.php', 'README.md', 'CHANGELOG.md', 'SECURITY.md', 'LICENSE', 'docs/ARCHITECTURE.md', 'docs/THREAT-MODEL.md', 'docs/ACCESSIBILITY.md'];
$absent = ['tests', 'scripts', '.github', 'docs/mission', 'docs/ai', 'composer.lock', 'phpunit.xml.dist', 'phpstan.neon.dist', 'vendor', '.gt-agentes', '.gitattributes'];
$files = [];
foreach ($present as $path) {
    $files['distributed: ' . $path] = is_file($installed . '/' . $path);
}
foreach ($absent as $path) {
    $files['not distributed: ' . $path] = !file_exists($installed . '/' . $path);
}
fbReport($files);

$smoke = <<<'PHP'
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';
use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Security\Csrf\CsrfTokenStoreInterface;
use GouveaTech\Ui\Ui;
use GouveaTech\Validator\Rules;
abstract class LegacyConsumerField extends \GouveaTech\FormBuilder\Field\AbstractField {
    public function rules(string|\GouveaTech\Validator\Rule ...$rules): static { return parent::rules(...$rules); }
}
$store = new class implements CsrfTokenStoreInterface {
    private array $tokens = [];
    public function all(): array { return $this->tokens; }
    public function add(string $token, int $expiresAt, int $now, int $maximum): void { $this->tokens[$token] = $expiresAt; }
    public function clear(): void { $this->tokens = []; }
};
$csrf = new CsrfProtector($store);
$form = Form::post('cadastro')->add(Field::text('nome')->label('<b>Nome</b>')->required(), Field::cpf('cpf')->required(), Field::money('valor', 'BRL'))->build();
$html = (string) (new FormRenderer())->render($form, Ui::create()->scope(), null, RenderOptions::defaults()->withCsrfToken($csrf->issueToken()))->toString();
$ok = (new FormProcessor($csrf))->process($form, Input::fromArrays('POST', [], ['_fb' => 'cadastro', '_token' => $csrf->issueToken(), 'nome' => 'Ana', 'cpf' => '529.982.247-25', 'valor' => '10.50', 'admin' => '1']));
$forged = (new FormProcessor($csrf))->process($form, Input::fromArrays('POST', [], ['_fb' => 'cadastro', '_token' => 'x', 'nome' => 'Ana']));
// Finding L2 (GT-FRAMEWORK-030-FIX): opaque Validator values use the additive field API.
$coded = Form::post('codigo')->add(Field::text('sku')->required()->validatorRules(Rules::regex('/^(AB|CD)-[0-9]{4}$/'), Rules::notIn(['AB-0000'])))->build();
$codedOk = (new FormProcessor($csrf))->process($coded, Input::fromArrays('POST', [], ['_fb' => 'codigo', '_token' => $csrf->issueToken(), 'sku' => 'CD-2026']));
$codedBad = (new FormProcessor($csrf))->process($coded, Input::fromArrays('POST', [], ['_fb' => 'codigo', '_token' => $csrf->issueToken(), 'sku' => 'AB-0000']));
$checks = [
    'autoload from vendor' => class_exists(Form::class),
    '0.1.0 custom-field rules override remains loadable' => class_exists(LegacyConsumerField::class, false),
    'labels escaped' => str_contains($html, '&lt;b&gt;Nome&lt;/b&gt;'),
    'no inline script or style' => preg_match('/<script|<style|\sstyle=|\son[a-z]+=/i', $html) === 0,
    'valid submission typed' => $ok->isValid() && $ok->data()->string('cpf') === '52998224725' && $ok->data()->money('valor')?->decimal() === '10.50',
    'undeclared field dropped' => !array_key_exists('admin', $ok->data()->toArray()),
    'forged token rejected' => $forged->rejection()?->httpStatus() === 403,
    'Rules::regex and Rules::notIn validate in validatorRules()' => $codedOk->isValid() && $codedBad->errors()->first('sku')?->code === 'not_in',
];
foreach ($checks as $name => $passed) { echo ($passed ? 'ok  ' : 'FAIL ') . $name . PHP_EOL; }
exit(in_array(false, $checks, true) ? 1 : 0);
PHP;
file_put_contents($app . '/smoke.php', $smoke);
[$code, $out] = fbRun([PHP_BINARY, $app . '/smoke.php'], $app);
echo $out;
if ($code !== 0) {
    fbFail('smoke test failed against the installed package');
}

// The quick start runs from the installed package (its autoloader lookup finds the consumer's vendor/).
[$code, $out] = fbRun([PHP_BINARY, $app . '/vendor/gouveatech/form-builder/examples/quickstart.php'], $app);
if ($code !== 0 || !str_contains($out, 'valid submission: Valid')) {
    fbFail('examples/quickstart.php failed from vendor/', $out);
}
echo "ok  examples/quickstart.php from vendor/\n";

// The same checks with the authoritative class map a production deployment would use.
[$code, $out] = fbRun([fbComposer(), 'dump-autoload', '--classmap-authoritative', '--no-interaction'], $app);
if ($code !== 0) {
    fbFail('composer dump-autoload --classmap-authoritative failed', $out);
}
[$code, $out] = fbRun([PHP_BINARY, $app . '/smoke.php'], $app);
if ($code !== 0) {
    fbFail('smoke test failed with the authoritative class map', $out);
}
[$code, $out] = fbRun([PHP_BINARY, $app . '/vendor/gouveatech/form-builder/examples/quickstart.php'], $app);
if ($code !== 0 || !str_contains($out, 'valid submission: Valid')) {
    fbFail('examples/quickstart.php failed with the authoritative class map', $out);
}
echo "ok  smoke test and quick start with the authoritative class map\n";
[$code, $out] = fbRun([fbComposer(), 'dump-autoload', '--no-interaction'], $app);
if ($code !== 0) {
    fbFail('composer dump-autoload failed', $out);
}

// Serve the catalogue from vendor/.
$listener = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!is_resource($listener)) {
    fbFail('could not reserve a loopback port');
}
$name = (string) stream_socket_get_name($listener, false);
$port = (int) substr($name, (int) strrpos($name, ':') + 1);
fclose($listener);
$sessions = $work . '/sessions';
mkdir($sessions, 0700);
$log = $work . '/server.log';
// Quoted: in an unquoted INI value ~ is an operator, and Windows short paths contain it (RUNNER~1).
$sessionPath = 'session.save_path="' . $sessions . '"';
$server = proc_open(
    [PHP_BINARY, '-d', $sessionPath, '-d', 'display_errors=1', '-S', '127.0.0.1:' . $port, $installed . '/examples/Catalog/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    $app,
);
if (!is_resource($server)) {
    fbFail('could not start the installed catalogue');
}
fclose($pipes[0]);

/**
 * @param array<string, mixed>|null $form
 * @return array{status: int, headers: list<string>, body: string}
 */
function fbHttp(string $url, ?string $cookie = null, ?array $form = null): array
{
    $headers = [];
    if ($cookie !== null) {
        $headers[] = 'Cookie: ' . $cookie;
    }
    $options = ['method' => $form === null ? 'GET' : 'POST', 'timeout' => 5.0, 'ignore_errors' => true, 'follow_location' => 0];
    if ($form !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $options['content'] = http_build_query($form);
    }
    $options['header'] = implode("\r\n", $headers);
    $body = @file_get_contents($url, false, stream_context_create(['http' => $options]));
    $responseHeaders = $http_response_header;
    $status = isset($responseHeaders[0]) && preg_match('/\s([1-5][0-9]{2})\b/', $responseHeaders[0], $m) === 1 ? (int) $m[1] : 0;

    return ['status' => $status, 'headers' => $responseHeaders, 'body' => is_string($body) ? $body : ''];
}

/** @return array{status: int, headers: list<string>, body: string} */
function fbHttpRaw(string $url, string $cookie, string $body): array
{
    $options = [
        'method' => 'POST',
        'header' => 'Cookie: ' . $cookie . "\r\nContent-Type: application/x-www-form-urlencoded",
        'content' => $body,
        'timeout' => 5.0,
        'ignore_errors' => true,
        'follow_location' => 0,
    ];
    $responseBody = @file_get_contents($url, false, stream_context_create(['http' => $options]));
    $responseHeaders = $http_response_header;
    $status = isset($responseHeaders[0]) && preg_match('/\s([1-5][0-9]{2})\b/', $responseHeaders[0], $m) === 1 ? (int) $m[1] : 0;

    return ['status' => $status, 'headers' => $responseHeaders, 'body' => is_string($responseBody) ? $responseBody : ''];
}

/** @param array{status: int, headers: list<string>, body: string} $response */
function fbCookie(array $response): ?string
{
    foreach ($response['headers'] as $header) {
        if (preg_match('/^Set-Cookie:\s*(gtfbcatalog=[^;]+)/i', $header, $m) === 1) {
            return $m[1];
        }
    }

    return null;
}

/** @param array{status: int, headers: list<string>, body: string} $response */
function fbClean(array $response): bool
{
    return !str_contains($response['body'], '<b>Warning</b>') && !str_contains($response['body'], '<b>Fatal error</b>') && !str_contains($response['body'], '<b>Deprecated</b>');
}

/** @param array{status: int, headers: list<string>, body: string} $response */
function fbToken(array $response): string
{
    return preg_match('/name="_token" value="([^"]+)"/', $response['body'], $m) === 1 ? html_entity_decode($m[1]) : '';
}

$checks = [];
try {
    $base = 'http://127.0.0.1:' . $port;
    $ready = false;
    for ($attempt = 0; $attempt < 60 && !$ready; $attempt++) {
        $probe = @stream_socket_client('tcp://127.0.0.1:' . $port, $errno, $errstr, 0.1);
        if (is_resource($probe)) {
            fclose($probe);
            $ready = true;
        } else {
            usleep(50_000);
        }
    }
    if (!$ready) {
        fbFail('installed catalogue did not start', (string) @file_get_contents($log));
    }
    $home = fbHttp($base . '/');
    $checks['catalogue served from vendor/'] = $home['status'] === 200 && str_contains($home['body'], 'Todos os campos') && fbClean($home);
    $checks['strict CSP header'] = in_array("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'", $home['headers'], true);
    preg_match_all('~(?:href|src)="(/assets/[^"]+)"~', $home['body'], $assets);
    $assetStatus = array_map(static fn (string $path): int => fbHttp($base . $path)['status'], array_values(array_unique($assets[1])));
    $checks['stylesheets and modules served'] = count($assetStatus) >= 6 && array_unique($assetStatus) === [200];
    $tenants = fbHttp($base . '/tenants');
    $checks['two tenants render'] = $tenants['status'] === 200 && str_contains($tenants['body'], 'Tenant Aurora') && str_contains($tenants['body'], 'Tenant Boreal') && fbClean($tenants);
    $errors = fbHttp($base . '/exemplos/erros');
    $checks['error example answers 422 with summary'] = $errors['status'] === 422 && str_contains($errors['body'], 'role="alert"');

    $page = fbHttp($base . '/exemplos/cliente');
    $cookie = fbCookie($page);
    $token = fbToken($page);
    if ($cookie === null) {
        fbFail('catalogue did not issue a session cookie', $page['body']);
    }
    $checks['session cookie is HttpOnly and SameSite=Strict'] = (bool) preg_grep('/^Set-Cookie: gtfbcatalog=.*HttpOnly.*SameSite=Strict/i', $page['headers']);
    $valid = fbHttp($base . '/exemplos/cliente', $cookie, ['_fb' => 'cliente', '_token' => $token, 'nome' => 'Ana Exemplo', 'tipo' => 'pf', 'cpf' => '529.982.247-25', 'email' => 'ana@exemplo.test', 'termos' => '1', 'papel' => 'admin']);
    $checks['valid submission without JavaScript'] = $valid['status'] === 200 && str_contains($valid['body'], '52998224725') && !str_contains($valid['body'], 'papel') && fbClean($valid);
    $invalid = fbHttp($base . '/exemplos/cliente', $cookie, ['_fb' => 'cliente', '_token' => $token, 'nome' => '', 'tipo' => 'pf', 'cpf' => '111.111.111-11', 'email' => 'x']);
    $checks['invalid submission answers 422 with errors'] = $invalid['status'] === 422 && str_contains($invalid['body'], 'aria-invalid="true"');
    $noSession = fbHttp($base . '/exemplos/cliente', null, ['_fb' => 'cliente', '_token' => $token, 'nome' => 'X']);
    $checks['submission without the session is refused (CSRF)'] = $noSession['status'] === 403;
    $polluted = fbHttp($base . '/exemplos/cliente', $cookie, ['_fb' => 'cliente', '_token' => $token, 'nome' => ['a', 'b']]);
    $checks['array in a scalar field is not accepted'] = $polluted['status'] === 422;
    $duplicate = fbHttpRaw($base . '/exemplos/cliente', $cookie, '_fb=cliente&_token=' . rawurlencode($token) . '&nome=Ana&nome=Outra');
    $checks['duplicate raw URL-encoded scalar is rejected'] = $duplicate['status'] === 400;
} finally {
    proc_terminate($server);
    proc_close($server);
}
foreach ($checks as $check => $passed) {
    if (!$passed) {
        fbFail('installed catalogue: ' . $check, (string) @file_get_contents($log));
    }
}
fbReport($checks);
fbRemoveTree($work);
echo "consumer check passed\n";
