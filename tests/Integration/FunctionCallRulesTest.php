<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** The rules that rewrite function calls, all at once on calls that more than one of them changes. */
#[RequiresPhp('>= 8.5.0')]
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

    /** PHP runs the code before and after, so it says whether the fixes kept its meaning. */
    public function testAnIsNullArgumentStaysWholeWhenTheCallAroundItBecomesAnOperator(): void
    {
        $source = <<<'PHP'
            <?php

            $a = null;

            return [
                pow(is_null($a), 2),
                pow(2, is_null($a)) === 2,
                pow(is_null($a), is_null($a),),
                pow( is_null($a) , 2),
                \pow(\is_null($a), 2),
                strlen(is_null($a)) === 0,
                0 < \strlen(is_null($a)),
                is_null(pow(is_null($a), 2)),
                strlen(pow(is_null($a), 2)) === 0,
                pow(+intval('3.7'), 2),
            ];

            PHP;
        $rules = ['symfony/is_null', 'symfony/modernize_types_casting', 'symfony/pow_to_exponentiation', 'symfony/string_length_to_empty'];

        $fixed = (new MagoWorkspace())->fix(['Case' => $source], '8.5', $rules, safety: ['--potentially-unsafe'])['Case'];

        self::assertStringNotContainsString('pow(', $fixed);
        self::assertStringNotContainsString('is_null(', $fixed);
        self::assertSame(self::evaluate($source), self::evaluate($fixed), $fixed);
    }

    /** `===` cannot be chained, so PHP parses the result only with the argument kept whole. */
    public function testAnIsNullArgumentStaysWholeWhenItsStrlenComparisonBecomesAnIdentity(): void
    {
        $source = <<<'PHP'
            <?php

            $s = 'ab';

            return [
                is_null(0 < strlen($s)),
                is_null(0 >= strlen($s)),
                is_null(1 > \strlen($s)),
                is_null(1 <= strlen($s)),
                is_null(strlen($s) > 0),
                is_null(strlen($s) <= 0),
                is_null(strlen($s) < 1),
                !is_null(strlen($s) >= 1,),
            ];

            PHP;
        $rules = ['symfony/is_null', 'symfony/string_length_to_empty'];

        $fixed = (new MagoWorkspace())->fix(['Case' => $source], '8.5', $rules, safety: ['--potentially-unsafe'])['Case'];

        self::assertStringNotContainsString('strlen(', $fixed);
        self::assertStringNotContainsString('is_null(', $fixed);
        self::assertSame(self::evaluate($source), self::evaluate($fixed), $fixed);
    }

    public function testBracketsRemovedByTwoRulesJoinNoTokens(): void
    {
        $source = <<<'PHP'
            <?php

            $a = 12;

            return [
                0<strlen(strval($a))or(false),
                0<strlen(strval($a ))and(true),
                0<strlen(intval($a,))xor(true),
                pow(2, intval(5)).'x',
            ];

            PHP;
        $rules = ['symfony/modernize_types_casting', 'symfony/pow_to_exponentiation', 'symfony/string_length_to_empty'];

        $fixed = (new MagoWorkspace())->fix(['Case' => $source], '8.5', $rules, safety: ['--potentially-unsafe'])['Case'];

        self::assertStringNotContainsString('strlen(', $fixed);
        self::assertStringNotContainsString('pow(', $fixed);
        self::assertSame(self::evaluate($source), self::evaluate($fixed), $fixed);
    }

    private static function evaluate(string $source): mixed
    {
        return eval(substr($source, strlen('<?php')));
    }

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
