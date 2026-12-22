<?php

declare(strict_types=1);

/*
 * Router for PHP's built-in server, loopback only. From the package or from a Composer project:
 *   php -S 127.0.0.1:8080 examples/Catalog/router.php
 *   php -S 127.0.0.1:8080 vendor/gouveatech/form-builder/examples/Catalog/router.php
 * Serves the form catalogue with fictitious data and a strict Content-Security-Policy. Nothing is stored.
 */

use GouveaTech\FormBuilder\Examples\Catalog\CatalogApp;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\Security\Csrf\CsrfProtector;
use GouveaTech\Security\Csrf\NativeSessionCsrfTokenStore;

if (PHP_SAPI !== 'cli-server') {
    fwrite(STDERR, "Run with: php -S 127.0.0.1:8080 examples/Catalog/router.php\n");
    exit(1);
}

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit;
}

// The nearest vendor/autoload.php above the package: the package's own (development) or the consumer
// project's (installed in vendor/gouveatech/form-builder). Never assume the package root holds vendor/.
$autoload = null;
for ($directory = dirname(__DIR__, 2); ; $directory = dirname($directory)) {
    $candidate = $directory . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (is_file($candidate)) {
        $autoload = $candidate;
        break;
    }
    if (dirname($directory) === $directory) {
        break;
    }
}
if ($autoload === null) {
    fwrite(STDERR, "Could not locate the Composer autoloader. Install the package dependencies first.\n");
    exit(1);
}
require $autoload;
// The examples are not part of the package autoloader: load them explicitly.
// The catalogue shows the Brazilian and money fields, which use two optional packages.
if (!class_exists(\GouveaTech\BrazilianData\Cpf::class) || !class_exists(\GouveaTech\Money\Money::class)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "The catalogue needs the optional packages gouveatech/brazilian-data and gouveatech/money:\n  composer require gouveatech/brazilian-data gouveatech/money\n";
    exit;
}
require_once dirname(__DIR__) . '/ExampleForms.php';
require_once __DIR__ . '/CatalogApp.php';

$started = session_start([
    'name' => 'gtfbcatalog',
    // Host-only cookie: never inherit a cookie_domain from php.ini (it would not match 127.0.0.1).
    'cookie_domain' => '',
    'cookie_path' => '/',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'use_strict_mode' => true,
    'use_only_cookies' => true,
]);
if (!$started || session_status() !== PHP_SESSION_ACTIVE) {
    // The CSRF store needs a session: say why instead of failing later with a fatal error.
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "The PHP session could not be started. Check session.save_path (it must exist and be writable).\n";
    exit;
}

$app = new CatalogApp(new CsrfProtector(new NativeSessionCsrfTokenStore()));
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);
$input = Input::fromGlobals();

$response = $app->handle($input->method(), is_string($path) ? $path : '/', $_GET, $input);
session_write_close();
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
    header($name . ': ' . $value);
}
echo $response['body'];
