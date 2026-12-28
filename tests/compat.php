<?php

/*
 * Runs the compatibility harness by hand.
 *
 *     composer compat                             all fixers
 *     composer compat -- phpdoc_order array_syntax  some fixers
 *     composer compat -- --update [fixers]        rewrite the known failures
 *     composer compat -- --show fixer:case-id     one case, with what Mago makes of it
 *
 * After `--update`, run `composer docs` to refresh the coverage numbers.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\Harness;
use Sanis\MagoSymfony\Tests\Compatibility\KnownFailures;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Compatibility\Status;

require dirname(__DIR__).'/vendor/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$arguments = array_slice($_SERVER['argv'], 1);
$update = in_array('--update', $arguments, true);
$show = in_array('--show', $arguments, true);
$selected = array_values(array_filter($arguments, static fn (string $argument): bool => !str_starts_with($argument, '--')));

$cases = new CaseSet();
$map = new RuleMap();
$mago = new MagoWorkspace();
$harness = new Harness($cases, $map, $mago);
$known = new KnownFailures();

if ($show) {
    [$fixer, $id] = explode(':', $selected[0] ?? '', 2) + [1 => ''];
    $case = $cases->cases($fixer)[$id] ?? throw new InvalidArgumentException('No such case. Use fixer:case-id.');
    $entry = $map->entries[$fixer];
    $result = match (true) {
        !$entry->status->isDone() => '(not done yet)',
        [] === $entry->rules => $mago->format(['case' => $case->input], $case->php)['case'],
        default => $mago->fix([$case->sourceName('case') => $case->input], $entry->php ?? $case->php, $entry->rules)[$case->sourceName('case')],
    };
    if ([] !== $entry->rules && Status::Formatter === $entry->status) {
        $result = $mago->format(['case' => $result], $case->php)['case'];
    }
    printf(
        "# input\n%s\n# expected%s\n%s\n# Mago\n%s\n",
        $case->input,
        $case->computed ? ' (computed by PHP-CS-Fixer)' : '',
        $case->expected,
        $result,
    );

    exit(0);
}

$differences = 0;
foreach ([] === $selected ? array_keys($map->entries) : $selected as $fixer) {
    if (!$map->entries[$fixer]->status->isDone()) {
        continue;
    }

    $failures = $harness->failures($fixer);
    if ($update) {
        $known->write($fixer, $failures);
        if ($harness->differences($fixer) !== ($known->differences()[$fixer] ?? 0)) {
            $known->recordDifferences($fixer, $harness->differences($fixer));
        }
    }

    $listed = $known->read($fixer);
    // A case that fails in another way than listed is a new failure as well.
    $new = array_filter(
        $failures,
        static fn (string $reason, string $id): bool => ($listed[$id]['kind'] ?? null) !== Harness::kind($reason),
        ARRAY_FILTER_USE_BOTH,
    );
    $fixed = array_diff_key($listed, $failures);
    $differences += count($new) + count($fixed);

    printf("%-55s %4d/%-4d\n", $fixer, count($cases->cases($fixer)) - count($failures), count($cases->cases($fixer)));
    foreach ($new as $id => $reason) {
        printf("  newly failing %s:%s  %s\n", $fixer, $id, $reason);
    }

    foreach ($fixed as $id => $failure) {
        printf(
            isset($cases->cases($fixer)[$id])
                ? "  now passing, take it off the list: %s:%s\n"
                : "  listed, but no longer extracted: %s:%s\n",
            $fixer,
            $id,
        );
    }
}

exit(0 === $differences ? 0 : 1);
