<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** The extension rules working together, on real code, and next to the formatter. */
#[RequiresPhp('>= 8.5')]
final class DocBlockRulesTest extends TestCase
{
    /** In the order of PHP-CS-Fixer's priorities. */
    private const FIXERS = ['no_superfluous_phpdoc_tags', 'phpdoc_order', 'phpdoc_separation'];

    /** Every PHP file of the development dependencies, a few thousand in all. */
    public function testTheyWriteExactlyWhatPhpCsFixerWritesOnRealCode(): void
    {
        $vendor = dirname(__DIR__, 2) . '/vendor/';
        $sources = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($vendor, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            // Mago's own package is left out, as its content follows the installed version,
            // and fixtures, among which are files built to be pathologically large.
            if ($file->getExtension() !== 'php' || preg_match('~/(carthage-software|Fixtures)/~', $file->getPathname()) === 1) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            try {
                \PhpToken::tokenize($source, TOKEN_PARSE);
            } catch (\CompileError) {
                continue;
            }

            $sources['file-' . count($sources)] = $source;
        }

        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = [];
        foreach ($sources as $name => $source) {
            foreach (self::FIXERS as $fixer) {
                $source = $oracle->fix($fixer, $source);
            }

            $expected[$name] = $source;
        }

        self::assertGreaterThan(150, count(array_diff_assoc($expected, $sources)), 'The corpus no longer exercises the rules.');

        $fixed = (new MagoWorkspace())->fix($sources, '8.5', self::rules(), safety: []);

        self::assertSame([], array_keys(array_diff_assoc($fixed, $expected)));
    }

    /** Rules must not fight the formatter: after fixing, formatting changes nothing more than it would have. */
    public function testFormattingAfterFixingIsStable(): void
    {
        $cases = new CaseSet();
        $sources = [];
        foreach (self::FIXERS as $fixer) {
            foreach (array_values($cases->cases($fixer)) as $i => $case) {
                $sources["$fixer-$i"] = $case->input;
            }
        }

        $mago = new MagoWorkspace();
        $once = $mago->format($mago->fix($mago->format($sources, '8.5'), '8.5', self::rules()), '8.5');

        self::assertSame($once, $mago->fix($once, '8.5', self::rules()), 'The rules change formatted code again.');
        self::assertSame($once, $mago->format($once, '8.5'), 'The formatter changes fixed code again.');
    }

    /** @return list<string> */
    private static function rules(): array
    {
        return array_map(static fn (string $fixer): string => 'symfony/' . $fixer, self::FIXERS);
    }
}
