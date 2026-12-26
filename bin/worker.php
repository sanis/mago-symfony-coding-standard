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
    // Above `max_memory_limit`, PHP warns on stdout, which is the channel to Mago.
    @ini_set('memory_limit', '1G');
}

(new Worker(SymfonyExtension::create()))->run();
