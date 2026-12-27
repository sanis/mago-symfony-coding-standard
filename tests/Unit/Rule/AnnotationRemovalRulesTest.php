<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/** `phpdoc_no_package` and `phpdoc_no_access` where a docblock goes with its annotation. */
final class AnnotationRemovalRulesTest extends TestCase
{
    /** @return iterable<string, array{string, string}> the rule, and a docblock it would remove */
    public static function rules(): iterable
    {
        yield 'package' => ['phpdoc_no_package', '/** @package x */'];
        yield 'access' => ['phpdoc_no_access', '/** @access public */'];
    }

    #[DataProvider('rules')]
    public function testLeavesADocblockThatKeepsTokensApart(string $rule, string $docblock): void
    {
        $code = "<?php\n(INT".$docblock.") + 1;\n";

        $mago = new MagoWorkspace();
        self::assertSame(0, $mago->report(['Case' => $code], '8.3', ['symfony/'.$rule])['Case']);
    }

    /** Each one alone leaves a comment in the parentheses, both together a cast. */
    #[DataProvider('rules')]
    public function testRemovesOnlyOneOfTwoDocblocksThatKeepTokensApartTogether(string $rule, string $docblock): void
    {
        $code = "<?php\n(INT".$docblock.$docblock.") + 1;\n";

        $fixed = (new MagoWorkspace())->fix(['Case' => $code], '8.3', ['symfony/'.$rule], safety: [])['Case'];
        self::assertSame("<?php\n(INT".$docblock.") + 1;\n", $fixed);
    }
}
