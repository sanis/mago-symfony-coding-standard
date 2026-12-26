<?php

/*
 * The process `mago` talks to. `config/mago.toml` points an extension host here.
 */

declare(strict_types=1);

use Mago\Sdk\Worker;
use Sanis\MagoSymfony\SymfonyExtension;

// The second path applies when this package is installed under `vendor/`.
foreach ([__DIR__.'/../vendor/autoload.php', __DIR__.'/../../../autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;

        break;
    }
}

$limit = trim((string) ini_get('memory_limit'));
$unit = match (strtoupper(substr($limit, -1))) {
    'K' => 1 << 10,
    'M' => 1 << 20,
    'G' => 1 << 30,
    default => 1,
};
$bytes = (int) $limit * $unit;
if ($bytes > 0 && $bytes < (1 << 30)) {
    // Since PHP 8.5 a raise above `max_memory_limit` is not enforced, so ask for
    // no more than it. PHP also warns on stdout, the channel to Mago.
    $maximum = (string) ini_get('max_memory_limit');
    @ini_set('memory_limit', (int) $maximum > 0 && ini_parse_quantity($maximum) < (1 << 30) ? $maximum : '1G');
}

(new Worker(SymfonyExtension::create()))->run();
