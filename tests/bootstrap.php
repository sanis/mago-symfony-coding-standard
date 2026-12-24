<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// PHP-CS-Fixer's test helpers, which the harness runs, use what newer PHP versions deprecate.
error_reporting(E_ALL & ~E_DEPRECATED);
