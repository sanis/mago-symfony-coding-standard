<?php

/*
 * Do a rule of the extension and Mago's formatter leave each other's work alone?
 *
 *     php tests/coexist.php trim_array_spaces
 *
 * For every input and expected code of the fixer: `mago lint --fix`, then
 * `mago format`. The rule must report nothing in the result, and a second round
 * of both must change nothing. Count separately where only the formatter
 * needs a second pass, and require that it settles there.
 */

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

require dirname(__DIR__).'/vendor/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$cases = new CaseSet();
$mago = new MagoWorkspace();
$failed = false;
$fixers = array_slice($_SERVER['argv'], 1) ?: ['trim_array_spaces', 'lowercase_keywords', 'no_closing_tag', 'new_with_parentheses', 'blank_lines_before_namespace', 'class_attributes_separation'];
foreach ($fixers as $fixer) {
    $rules = ['symfony/'.$fixer];
    $byPhp = [];
    foreach ($cases->cases($fixer) as $id => $case) {
        $byPhp[$case->php][$id] = $case;
    }

    $fights = [];
    $sources = 0;
    $extra = 0;
    foreach ($byPhp as $php => $set) {
        $code = [];
        $names = [];
        foreach ($set as $id => $case) {
            $names['s'.count($code)] = $id.' (input)';
            $code['s'.count($code)] = $case->input;
            $names['s'.count($code)] = $id.' (expected)';
            $code['s'.count($code)] = $case->expected;
        }

        [$first, $unstable, $formatterOnly] = $mago->fixAndFormat($code, (string) $php, $rules);
        $extra += count($formatterOnly);
        foreach (array_keys($first) as $key) {
            ++$sources;
            if (isset($unstable[$key])) {
                $fights[] = $names[$key];
            }
        }
    }

    printf("%-44s sources %-4d fights %-3d formatter-only second passes %-3d %s\n", $fixer, $sources, count($fights), $extra, implode(', ', $fights));
    $failed = $failed || [] !== $fights;
}

exit($failed ? 1 : 0);
