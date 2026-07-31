<?php

$composerPath = __DIR__ . '/../composer.json';
$composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);
$constraint = $composer['require']['illuminate/contracts'] ?? null;

if ($constraint !== '^12.0||^13.0') {
    fwrite(STDERR, "Expected illuminate/contracts to allow Laravel 12 and 13, got: {$constraint}\n");
    exit(1);
}

if (array_key_exists('post-autoload-dump', $composer['scripts'] ?? [])) {
    fwrite(STDERR, "Expected no post-autoload-dump composer script, but found one.\n");
    exit(1);
}

fwrite(STDOUT, "Composer constraint OK: {$constraint}\n");
