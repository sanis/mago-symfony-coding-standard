<?php

/*
 * The process `mago` talks to. `config/mago.toml` points an extension host here.
 */

declare(strict_types=1);

use Mago\Sdk\Worker;
use Sanis\MagoSymfony\Options;
use Sanis\MagoSymfony\SymfonyExtension;

require __DIR__.'/bootstrap.php';

try {
    $options = Options::fromEnvironment(getenv());
} catch (InvalidArgumentException $exception) {
    // Mago shows what a worker writes here when it fails to start.
    fwrite(\STDERR, $exception->getMessage()."\n");
    exit(1);
}

(new Worker(SymfonyExtension::create($options)))->run();
