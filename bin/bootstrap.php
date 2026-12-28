<?php

/*
 * What the workers for the coding standard do before they register extensions:
 * load Composer's autoloader and raise a low memory limit.
 */

declare(strict_types=1);

// The second path applies when this package is installed under `vendor/`.
foreach ([__DIR__.'/../vendor/autoload.php', __DIR__.'/../../../autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;

        break;
    }
}

$bytes = @ini_parse_quantity((string) ini_get('memory_limit'));
if ($bytes > 0 && $bytes < (1 << 30)) {
    // Since PHP 8.5 a raise above `max_memory_limit` is not enforced, so ask for
    // no more than it. PHP also warns on stdout, the channel to Mago.
    $maximum = (string) ini_get('max_memory_limit');
    @ini_set('memory_limit', (int) $maximum > 0 && @ini_parse_quantity($maximum) < (1 << 30) ? $maximum : '1G');
}
