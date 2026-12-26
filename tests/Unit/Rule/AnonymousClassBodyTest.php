<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** The rules that look for class members, on anonymous classes without parentheses. */
final class AnonymousClassBodyTest extends TestCase
{
    #[DataProvider('members')]
    public function testReadsTheBodyOfAClassAsPhpCsFixerDoes(string $rule, string $body): void
    {
        $this->assertWritesWhatPhpCsFixerWrites($rule, "<?php\n\$a = new class {\n$body};\n", '8.1');
    }

    /** The oracle parses with the running PHP, and `new readonly class` came with 8.3. */
    #[DataProvider('members')]
    #[RequiresPhp('>= 8.3')]
    public function testReadsTheBodyOfAReadonlyClassAsPhpCsFixerDoes(string $rule, string $body): void
    {
        $this->assertWritesWhatPhpCsFixerWrites($rule, "<?php\n\$a = new readonly class {\n$body};\n", '8.3');
    }

    /** @return iterable<string, array{string, string}> the rule, and the members of the class */
    public static function members(): iterable
    {
        yield 'a trait to inherit from' => [
            'phpdoc_no_useless_inheritdoc',
            "    use Shared;\n\n    /** {@inheritdoc} */\n    public function a() {}\n",
        ];
        yield 'a closure that uses a variable' => [
            'phpdoc_no_useless_inheritdoc',
            "    public function a(\$x)\n    {\n        return function () use (\$x) {};\n    }\n\n    /** {@inheritdoc} */\n    public function b() {}\n",
        ];
        yield 'a method returning itself' => [
            'phpdoc_return_self_reference',
            "    /** @return this */\n    public function a()\n    {\n        return \$this;\n    }\n",
        ];
        yield 'a documented trait use' => [
            'no_blank_lines_after_phpdoc',
            "    /** Shared. */\n\n    use Shared;\n",
        ];
    }

    private function assertWritesWhatPhpCsFixerWrites(string $rule, string $code, string $php): void
    {
        $expected = (new PhpCsFixerOracle(new SymfonyRuleSet()))->fix($rule, $code);
        $actual = (new MagoWorkspace())->fix(['Case' => $code], $php, ['symfony/'.$rule], safety: []);

        self::assertSame($expected, $actual['Case']);
    }
}
