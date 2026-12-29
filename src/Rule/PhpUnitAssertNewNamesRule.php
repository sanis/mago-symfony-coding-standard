<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PhpUnitAssertNewNamesFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class PhpUnitAssertNewNamesRule extends AbstractTokenRule implements OptInRuleInterface
{
    private const NAMES = [
        'assertnotisreadable' => 'assertIsNotReadable',
        'assertnotiswritable' => 'assertIsNotWritable',
        'assertdirectorynotexists' => 'assertDirectoryDoesNotExist',
        'assertfilenotexists' => 'assertFileDoesNotExist',
        'assertdirectorynotisreadable' => 'assertDirectoryIsNotReadable',
        'assertdirectorynotiswritable' => 'assertDirectoryIsNotWriteable',
        'assertfilenotisreadable' => 'assertFileIsNotReadable',
        'assertfilenotiswritable' => 'assertFileIsNotWriteable',
        'assertregexp' => 'assertMatchesRegularExpression',
        'assertnotregexp' => 'assertDoesNotMatchRegularExpression',
    ];

    protected function fixerName(): string
    {
        return 'php_unit_assert_new_names';
    }

    protected function name(): string
    {
        return 'PHPUnit assertion names';
    }

    protected function message(): string
    {
        return 'Use the new name of the PHPUnit assertion.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach (TestClasses::assertions($tokens) as $index => $name) {
            if (isset(self::NAMES[$name])) {
                $rewrite = new Rewrite($tokens);
                $rewrite->replace($index, self::NAMES[$name]);

                yield $index => $rewrite;
            }
        }
    }
}
