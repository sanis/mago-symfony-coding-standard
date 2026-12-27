<?php

/*
 * Shows that a change of the extension, such as a refactoring, changes nothing
 * it does: every input goes through the extension at a git ref and through the
 * working copy, and every difference is printed.
 *
 *     composer stress -- --against main                            every rule
 *     composer stress -- --against main cast_spaces single_quote   some rules
 */

declare(strict_types=1);

use Sanis\MagoSymfony\SymfonyExtension;
use Sanis\MagoSymfony\Tests\Stress\AgainstCheck;
use Sanis\MagoSymfony\Tests\Stress\Inputs;

require __DIR__.'/bootstrap.php';

ini_set('memory_limit', '2G');

/** How many differences are shown for one rule. */
const SHOWN = 3;

$arguments = array_slice($_SERVER['argv'], 1);
if ('--against' !== array_shift($arguments) || null === ($ref = array_shift($arguments))) {
    fwrite(\STDERR, "Usage: composer stress -- --against <git ref> [rule ...]\n");
    exit(2);
}

$extension = AgainstCheck::codes(SymfonyExtension::rules());
$rules = array_map(static fn (string $rule): string => str_replace('symfony/', '', $rule), $arguments);
$unknown = array_diff($rules, $extension);
if ([] !== $unknown) {
    fwrite(\STDERR, 'Not a rule of the extension: '.implode(', ', $unknown)."\n");
    exit(2);
}

$rules = [] === $rules ? $extension : array_values(array_unique($rules));
sort($rules);

$started = hrtime(true);
$progress = static function (string $doing) use ($started): void {
    fprintf(\STDERR, "[%4.0fs] %s\n", (hrtime(true) - $started) / 1e9, $doing);
};

$progress(sprintf('collecting the inputs of %d rules', count($rules)));
$differences = (new AgainstCheck($ref, $rules, new Inputs($rules)))->differences($progress);

$total = 0;
foreach ($differences as $ran => $of) {
    $total += count($of);
    printf("\n## %s: %d differences\n", $ran, count($of));
    usort($of, static fn (array $a, array $b): int => strlen($a[0]) <=> strlen($b[0]));
    foreach (array_slice($of, 0, SHOWN) as [, $difference]) {
        echo "-\n", $difference;
    }
}

$progress(sprintf('%d differences from %s', $total, $ref));

exit(0 === $total ? 0 : 1);
