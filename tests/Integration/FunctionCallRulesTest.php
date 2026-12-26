<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** The rules that rewrite function calls, all at once on calls that more than one of them changes. */
#[RequiresPhp('>= 8.5')]
final class FunctionCallRulesTest extends TestCase
{
    /** In the order of PHP-CS-Fixer's priorities. */
    private const FIXERS = [
        'no_alias_functions',
        'modernize_strpos',
        'pow_to_exponentiation',
        'modernize_types_casting',
        'is_null',
        'native_function_invocation',
        'string_length_to_empty',
        'array_push',
        'native_function_casing',
        'set_type_to_cast',
    ];

    public function testTheyWriteWhatPhpCsFixerWritesTogether(): void
    {
        $source = <<<'PHP'
            <?php

            namespace N;

            $a = is_null(intval($b)) || !IS_NULL(is_null($c));
            $d = strlen(strval($e)) === 0 || 0 < \strlen(join(',', $f));
            $g = pow(intval($h), doubleval($i)) + pow(SizeOf($j), 2) + \intval(pow($k, pow($l, 2)));
            $m = \strpos(strval($n), 'x') === 0 || false !== strpos($o, \chop($p));
            array_push($q, is_null(\SizeOf($r)));
            settype($s, 'int');
            $t = \Count($u) + StrLen($v) + \JSON_ENCODE(boolval($w));

            PHP;

        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = $source;
        foreach (self::FIXERS as $fixer) {
            $expected = $oracle->fix($fixer, $expected);
        }

        $rules = array_map(static fn (string $fixer): string => 'symfony/'.$fixer, self::FIXERS);
        $fixed = (new MagoWorkspace())->fix(['Case' => $source], '8.5', $rules, safety: ['--potentially-unsafe']);

        self::assertSame($expected, $fixed['Case']);
    }
}
