<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PhpCsFixer\Console\Application;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Format, fixes including the potentially unsafe ones, and format again over
 * Symfony components, which already follow the standard: what PHP-CS-Fixer finds
 * wrong afterwards and did not before is damage done by this package.
 */
#[RequiresPhp('>= 8.5.0')]
final class RealCodeTest extends TestCase
{
    private const COMPONENTS = ['console', 'event-dispatcher', 'filesystem', 'finder', 'options-resolver', 'process', 'stopwatch', 'string'];

    /** Known damage, each with the README's limitations to explain it. */
    private const KNOWN = [
        // The formatter puts parentheses around a `return` that spans lines.
        'no_trailing_whitespace',
        'no_unneeded_control_parentheses',
        // The formatter moves comments between imports, in `else` chains and in signatures.
        'blank_line_between_import_groups',
        'no_extra_blank_lines',
        'statement_indentation',
        'phpdoc_trim_consecutive_blank_line_separation',
    ];

    /**
     * The formatter moves a commented-out parameter behind the `)`, where
     * PHP-CS-Fixer no longer sees it. The extension keeps its `@param`.
     */
    private const MOVED_PARAMETER = ['console-Command-SignalableCommandInterface', 'no_superfluous_phpdoc_tags'];

    /** @return array<string, string> the files of the components, by a name made of their path */
    public static function sources(): array
    {
        $vendor = dirname(__DIR__, 2).'/vendor/symfony/';
        $sources = [];
        foreach (self::COMPONENTS as $component) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($vendor.$component, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ('php' === $file->getExtension()) {
                    $name = str_replace(['/', '\\', '.'], '-', substr($file->getPathname(), strlen($vendor), -4));
                    $sources[$name] = (string) file_get_contents($file->getPathname());
                }
            }
        }

        return $sources;
    }

    public function testTheRecipeSettlesAndDoesOnlyKnownDamage(): void
    {
        $sources = self::sources();
        self::assertGreaterThan(150, count($sources));
        $mago = new MagoWorkspace();
        $result = $mago->recipe($sources, '8.5');

        self::assertSame($result, $mago->recipe($result, '8.5'), 'A second run of the recipe changes something.');
        foreach ($result as $name => $code) {
            \PhpToken::tokenize($code, TOKEN_PARSE);
        }

        $new = [];
        $before = self::fixersThatWouldChange($sources);
        foreach (self::fixersThatWouldChange($result) as $name => $fixers) {
            $added = array_diff($fixers, $before[$name] ?? []);
            if ($name === self::MOVED_PARAMETER[0]) {
                $added = array_diff($added, [self::MOVED_PARAMETER[1]]);
            }

            $new = [...$new, ...$added];
        }

        self::assertSame([], array_values(array_diff(array_unique($new), self::KNOWN)));
    }

    /**
     * @param array<string, string> $sources
     *
     * @return array<string, list<string>> by source, the fixers of Symfony's sets that would change it
     */
    private static function fixersThatWouldChange(array $sources): array
    {
        $directory = sys_get_temp_dir().'/mago-symfony-real-'.bin2hex(random_bytes(6));
        mkdir($directory);

        try {
            foreach ($sources as $name => $source) {
                file_put_contents($directory.'/'.$name.'.php', $source);
            }

            $application = new Application();
            $application->setAutoExit(false);
            $output = new BufferedOutput();
            $application->run(new ArrayInput([
                'command' => 'fix',
                'path' => [$directory],
                '--rules' => '@Symfony,@Symfony:risky',
                '--allow-risky' => 'yes',
                '--using-cache' => 'no',
                '--dry-run' => true,
                '--format' => 'json',
                '-v' => true,
            ]), $output);

            $text = $output->fetch();
            /** @var array{files: list<array{name: string, appliedFixers: list<string>}>} $report */
            $report = json_decode((string) strstr($text, '{"about"'), true, 16, JSON_THROW_ON_ERROR);
            $fixers = [];
            foreach ($report['files'] as $file) {
                $fixers[basename($file['name'], '.php')] = $file['appliedFixers'];
            }

            return $fixers;
        } finally {
            foreach (glob($directory.'/*.php') ?: [] as $file) {
                unlink($file);
            }

            rmdir($directory);
        }
    }
}
