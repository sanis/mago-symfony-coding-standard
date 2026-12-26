<?php

/*
 * The process `mago` talks to for the rules for Symfony applications.
 * `config/symfony-app/lint.toml` points an extension host here.
 */

declare(strict_types=1);

use Mago\Sdk\Worker;
use Sanis\MagoSymfony\Application\ApplicationExtension;

// The second path applies when this package is installed under `vendor/`.
foreach ([__DIR__.'/../vendor/autoload.php', __DIR__.'/../../../autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;

        break;
    }
}

(new Worker(ApplicationExtension::create()))->run();
