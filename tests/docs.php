<?php

/*
 * Writes `docs/` and the README's coverage numbers from the rule map, the
 * harness results and the map of best practices. Run it after changing any of
 * them; on a merge conflict in one of these files, take either side and run it
 * again.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Application\PracticeDocumentation;
use Sanis\MagoSymfony\Tests\Compatibility\Documentation;

require dirname(__DIR__).'/vendor/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$root = dirname(__DIR__);
foreach ([...(new Documentation())->files(), ...(new PracticeDocumentation())->files()] as $path => $content) {
    if (!is_dir(dirname($root.'/'.$path))) {
        mkdir(dirname($root.'/'.$path), 0o777, true);
    }

    file_put_contents($root.'/'.$path, $content);
}
