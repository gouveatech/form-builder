<?php

declare(strict_types=1);

/*
 * Helpers shared by consumer-check.php and minimal-check.php. Not distributed (scripts/ is export-ignored).
 */

/**
 * Runs a command; its output goes to a temporary file, so a chatty process can never block on a full pipe.
 *
 * @param list<string> $command
 * @return array{int, string}
 */
function fbRun(array $command, string $cwd): array
{
    $log = tempnam(sys_get_temp_dir(), 'fbcmd');
    if ($log === false) {
        fbFail('Could not create a log file.');
    }
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $pipes, $cwd);
    if (!is_resource($process)) {
        fbFail('Could not start: ' . $command[0]);
    }
    fclose($pipes[0]);
    $code = proc_close($process);
    $output = (string) file_get_contents($log);
    @unlink($log);

    return [$code, $output];
}

function fbFail(string $message, string $output = ''): never
{
    fwrite(STDERR, 'FAIL ' . $message . "\n" . $output . "\n");
    if (getenv('GITHUB_ACTIONS') === 'true') {
        // Annotations are readable without signing in, unlike job logs.
        $detail = $message . "\n" . substr($output, -4000);
        echo '::error title=Form Builder check::' . strtr($detail, ['%' => '%25', "\r" => '%0D', "\n" => '%0A']), "\n";
    }
    exit(1);
}

function fbComposer(): string
{
    $names = PHP_OS_FAMILY === 'Windows' ? ['composer.bat', 'composer.cmd', 'composer.exe'] : ['composer'];
    foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
        foreach ($names as $name) {
            $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
            if ($directory !== '' && is_file($candidate)) {
                return $candidate;
            }
        }
    }
    fbFail('Composer was not found on PATH.');
}

function fbRemoveTree(string $path): void
{
    if (is_link($path) || is_file($path)) {
        @unlink($path);

        return;
    }
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry !== '.' && $entry !== '..') {
            fbRemoveTree($path . DIRECTORY_SEPARATOR . $entry);
        }
    }
    @rmdir($path);
}

/**
 * Creates a temporary Composer project that installs the committed HEAD (git archive, honouring
 * export-ignore, as GitHub serves a tag's dist ZIP) with stable Packagist dependencies.
 *
 * @param array<string, string> $extra additional packages => constraints
 * @return string the project directory
 */
function fbConsumer(string $root, string $label, array $extra): string
{
    $work = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-fb-' . $label . '-' . bin2hex(random_bytes(4));
    if (!mkdir($work . DIRECTORY_SEPARATOR . 'app', 0700, true)) {
        fbFail('Could not create the consumer directory.');
    }
    $zip = $work . DIRECTORY_SEPARATOR . 'form-builder.zip';
    [$code, $out] = fbRun(['git', 'archive', '--format=zip', '--prefix=form-builder/', '--output=' . $zip, 'HEAD'], $root);
    if ($code !== 0 || !is_file($zip)) {
        fbFail('git archive failed (commit first)', $out);
    }
    $metadata = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($metadata) || !is_array($metadata['require'] ?? null) || !is_array($metadata['autoload'] ?? null)) {
        fbFail('composer.json lacks require or autoload');
    }
    $consumer = [
        'name' => 'consumer/form-builder-' . $label,
        'description' => 'Temporary consumer check for the GouveaTech Form Builder archive.',
        'license' => 'MIT',
        'repositories' => [
            ['type' => 'package', 'package' => [
                'name' => $metadata['name'],
                'version' => '0.1.1',
                'dist' => ['type' => 'zip', 'url' => $zip],
                'require' => $metadata['require'],
                'autoload' => $metadata['autoload'],
            ]],
        ],
        'require' => ['gouveatech/form-builder' => '0.1.1'] + $extra,
        'minimum-stability' => 'stable',
        'prefer-stable' => true,
        'config' => ['allow-plugins' => false],
    ];
    file_put_contents($work . '/app/composer.json', json_encode($consumer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $composer = fbComposer();
    [$code, $out] = fbRun([$composer, 'install', '--no-interaction', '--no-progress', '--prefer-dist'], $work . '/app');
    if ($code !== 0) {
        fbFail('consumer install failed', $out);
    }
    foreach ([['validate', '--strict'], ['audit', '--locked', '--no-interaction']] as $arguments) {
        [$code, $out] = fbRun([$composer, ...$arguments], $work . '/app');
        if ($code !== 0) {
            fbFail('consumer composer ' . $arguments[0] . ' failed', $out);
        }
    }

    return $work;
}

/** @param array<string, bool> $checks */
function fbReport(array $checks): void
{
    foreach ($checks as $name => $passed) {
        if (!$passed) {
            fbFail($name);
        }
        echo 'ok  ', $name, PHP_EOL;
    }
}