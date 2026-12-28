<?php

/*
 * Would a port of a fixer and Mago's formatter undo each other?
 *
 *     php tests/formatter-fight.php              every fixer the map gives to the formatter
 *     php tests/formatter-fight.php include      some fixers
 *
 * PHP-CS-Fixer itself stands in for the port. For every input and expected code
 * `x` of a fixer: `y = format(x)`, `z = fixer(y)`, `w = format(z)`.
 *
 *     needed   z differs from y: the fixer still has work after the formatter
 *     fights   the fixer would change w: the formatter undoes what the fixer wrote
 *
 * A fixer with `needed` above 0 and no fights can be finished by a rule of the
 * extension. One that fights needs a change in Mago, or a rule that leaves
 * those cases alone.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Compatibility\Status;

require dirname(__DIR__).'/vendor/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$cases = new CaseSet();
$mago = new MagoWorkspace();
$map = new RuleMap();
$fixers = array_slice($_SERVER['argv'], 1);
if ([] === $fixers) {
    $fixers = array_keys(array_filter($map->entries, static fn ($entry): bool => Status::Formatter === $entry->status));
}

foreach ($fixers as $fixer) {
    $byPhp = [];
    foreach ($cases->cases($fixer) as $id => $case) {
        $byPhp[$case->php][$id] = $case;
    }

    $needed = 0;
    $fights = [];
    $sources = 0;
    foreach ($byPhp as $php => $set) {
        $code = [];
        $names = [];
        foreach ($set as $id => $case) {
            $names['s'.count($code)] = $id.' (input)';
            $code['s'.count($code)] = $case->input;
            $names['s'.count($code)] = $id.' (expected)';
            $code['s'.count($code)] = $case->expected;
        }

        $formatted = $mago->format($code, (string) $php);
        $fixed = [];
        foreach ($formatted as $key => $source) {
            try {
                $fixed[$key] = $cases->oracle->fix($fixer, $source);
            } catch (Throwable) {
                $fixed[$key] = $source;
            }
        }

        foreach ($mago->format($fixed, (string) $php) as $key => $source) {
            ++$sources;
            $needed += (int) ($fixed[$key] !== $formatted[$key]);

            try {
                if ($cases->oracle->fix($fixer, $source) !== $source) {
                    $fights[] = $names[$key];
                }
            } catch (Throwable) {
                $fights[] = $names[$key].' (does not parse)';
            }
        }
    }

    printf("%-44s sources %-4d needed %-3d fights %-3d %s\n", $fixer, $sources, $needed, count($fights), implode(', ', $fights));
}
