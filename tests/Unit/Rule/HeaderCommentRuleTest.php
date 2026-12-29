<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

final class HeaderCommentRuleTest extends TestCase
{
    /** @return iterable<string, array{array<string, string>, string}> */
    public static function options(): iterable
    {
        foreach (['both', 'top', 'bottom', 'none'] as $separate) {
            yield $separate => [['separate' => $separate], "<?php\ndeclare(strict_types=1);\n\n\nnamespace App;"];
        }

        yield 'a docblock on a function' => [['comment_type' => 'PHPDoc'], "<?php\n/** Returns a number. */\nfunction f() {}"];
        yield 'a different comment on the other side stays' => [['location' => 'after_open'], "<?php\ndeclare(strict_types=1);\n/* Keep this. */\nnamespace App;"];
        yield 'move before declare' => [['header' => 'Example', 'location' => 'after_open'], "<?php\n\ndeclare(strict_types=1);\n\n/*\n * Example\n */\n\nnamespace App;"];
        yield 'move a validated header with extra lines' => [
            ['validator' => '/^This file is part of the package\.(?P<EXTRA>.*)??\n\nSee LICENSE for details\.$/s'],
            "<?php\n\n/*\n * This file is part of the package.\n *\n * © Contributors\n *\n * See LICENSE for details.\n */\n\ndeclare(strict_types=1);\n\nnamespace App;",
        ];
        yield 'a validator that does not match' => [['validator' => '/^Example$/'], "<?php\n/*\n * Old\n */\necho 1;"];
        yield 'one line with trailing spaces' => [['header' => 'One line.  '], '<?php echo 1;'];
        yield 'a CRLF file' => [['header' => "One\n\nTwo"], "<?php\r\ndeclare(strict_types=1);\r\n\r\nnamespace App;"];
    }

    /** @param array<string, string> $options */
    #[DataProvider('options')]
    public function testMatchesTheFixer(array $options, string $input): void
    {
        $options += ['header' => SymfonyRuleSet::HEADER];
        $environment = [];
        foreach ($options as $name => $value) {
            $environment['SYMFONY_CS_HEADER_COMMENT_'.strtoupper($name)] = $value;
        }

        $mago = new MagoWorkspace(environment: $environment);
        $oracle = new PhpCsFixerOracle(SymfonyRuleSet::header());
        $expected = $oracle->fix('header_comment', $input, options: $options);
        self::assertSame([$expected], $mago->fix([$input], '8.3', ['symfony/header_comment'], safety: []));
        self::assertSame([0], $mago->report([$expected], '8.3', ['symfony/header_comment']));
    }
}
