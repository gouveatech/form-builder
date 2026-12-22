<?php

declare(strict_types=1);

// Parses every PHP file with the active interpreter (TOKEN_PARSE raises on syntax errors) and checks that the
// JavaScript modules contain no constructs forbidden by the strict-CSP policy.
$root = dirname(__DIR__);
$count = 0;

foreach (['src', 'tests', 'examples', 'scripts'] as $directory) {
    $path = $root . DIRECTORY_SEPARATOR . $directory;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        token_get_all((string) file_get_contents($file->getPathname()), TOKEN_PARSE);
        $count++;
    }
}

$modules = glob($root . '/resources/js/*.mjs') ?: [];
foreach ($modules as $module) {
    $source = (string) file_get_contents($module);
    if (preg_match('/\beval\s*\(|new\s+Function\s*\(|\.innerHTML\s*=|\.outerHTML\s*=|insertAdjacentHTML|document\.write|setTimeout\s*\(\s*[\'"`]|\bimport\s*\(/', $source) === 1) {
        fwrite(STDERR, 'Forbidden construct in ' . basename($module) . "\n");
        exit(1);
    }
}
if (count($modules) !== 3) {
    fwrite(STDERR, "Expected three ES modules.\n");
    exit(1);
}

printf("PHP syntax valid: %d files; %d ES modules free of eval/HTML injection\n", $count, count($modules));