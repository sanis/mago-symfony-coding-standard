<?php

/*
 * The process `mago` talks to when a file of `config/companions/` is extended:
 * this extension and the companions those files ask for, in one pool of workers.
 */

declare(strict_types=1);

use Mago\Sdk\Worker;
use Sanis\MagoSymfony\Companions;
use Sanis\MagoSymfony\Options;
use Sanis\MagoSymfony\SymfonyExtension;

// stdout is the channel to Mago: what PHP or a project's autoloaded files print goes to stderr.
ini_set('display_errors', 'stderr');
ob_start(static function (string $output): string {
    if ('' !== $output) {
        fwrite(\STDERR, $output);
    }

    return '';
}, 1);

require __DIR__.'/bootstrap.php';

try {
    $environment = getenv();
    $extensions = [
        SymfonyExtension::create(Options::fromEnvironment($environment)),
        ...Companions::extensions($environment),
    ];
} catch (Throwable $exception) {
    // Mago shows what a worker writes here when it fails to start.
    fwrite(\STDERR, $exception->getMessage()."\n");
    exit(1);
}

(new Worker(...$extensions))->run();
