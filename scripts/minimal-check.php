<?php

declare(strict_types=1);

/**
 * Minimal installation: only gouveatech/form-builder and its required dependencies (ui, validator, security).
 * Proves that the core works without any optional package and that each optional feature fails with a clear
 * MissingIntegrationException instead of a fatal error. Commit first. Usage: php scripts/minimal-check.php
 */

require __DIR__ . '/support.php';

$root = dirname(__DIR__);
$work = fbConsumer($root, 'minimal', []);
$app = $work . '/app';

$smoke = <<<'PHP'
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';
use Composer\InstalledVersions;
use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Exception\MissingIntegrationException;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Render\FormRenderer;
use GouveaTech\FormBuilder\Render\RenderOptions;
use GouveaTech\FormBuilder\Submission\FormProcessor;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Security\Csrf\CsrfTokenStoreInterface;
use GouveaTech\Ui\Ui;
$store = new class implements CsrfTokenStoreInterface {
    private array $tokens = [];
    public function all(): array { return $this->tokens; }
    public function add(string $token, int $expiresAt, int $now, int $maximum): void { $this->tokens[$token] = $expiresAt; }
    public function clear(): void { $this->tokens = []; }
};
$missing = static function (callable $call): bool { try { $call(); return false; } catch (MissingIntegrationException) { return true; } };
$csrf = new CsrfProtector($store);
$form = Form::post('minimo')->add(Field::text('nome')->required(), Field::email('email'), Field::money('valor', 'BRL'), Field::select('plano', ['a' => 'A']))->build();
$html = (new FormRenderer())->render($form, Ui::create()->scope(), null, RenderOptions::defaults()->withCsrfToken($csrf->issueToken()))->toString();
$result = (new FormProcessor($csrf))->process($form, Input::fromArrays('POST', [], ['_fb' => 'minimo', '_token' => $csrf->issueToken(), 'nome' => 'Ana', 'valor' => '1.50', 'plano' => 'a']));
$optional = ['gouveatech/brazilian-data', 'gouveatech/money', 'gouveatech/i18n', 'gouveatech/assets', 'psr/http-message'];
$checks = [
    'only required packages installed' => array_filter($optional, static fn (string $p): bool => InstalledVersions::isInstalled($p)) === [],
    'runs without ext-intl (php -n)' => !extension_loaded('intl'),
    'form renders' => str_contains($html, 'name="nome"'),
    'submission validated' => $result->isValid() && $result->data()->string('nome') === 'Ana',
    'money stays a decimal string' => $result->data()->decimal('valor') === '1.50',
    'CPF field explains the missing package' => $missing(static fn () => Field::cpf('cpf')),
    'CNPJ field explains the missing package' => $missing(static fn () => Field::cnpj('cnpj')),
    'CEP field explains the missing package' => $missing(static fn () => Field::cep('cep')),
    'phone field explains the missing package' => $missing(static fn () => Field::brazilianPhone('cel')),
    'Money object explains the missing package' => $missing(static fn () => $result->data()->money('valor')),
];
foreach ($checks as $name => $passed) { echo ($passed ? 'ok  ' : 'FAIL ') . $name . PHP_EOL; }
exit(in_array(false, $checks, true) ? 1 : 0);
PHP;
file_put_contents($app . '/smoke.php', $smoke);
// php -n: no php.ini, so no shared extension (intl, mbstring...) is loaded.
[$code, $out] = fbRun([PHP_BINARY, '-n', $app . '/smoke.php'], $app);
echo $out;
if ($code !== 0) {
    fbFail('minimal installation smoke test failed');
}
// The quick start runs from the installed package (its autoloader lookup finds the consumer's vendor/).
[$code, $out] = fbRun([PHP_BINARY, $app . '/vendor/gouveatech/form-builder/examples/quickstart.php'], $app);
if ($code !== 0 || !str_contains($out, 'valid submission: Valid')) {
    fbFail('examples/quickstart.php failed from vendor/', $out);
}
echo "ok  examples/quickstart.php from vendor/\n";

fbRemoveTree($work);
echo "minimal check passed\n";