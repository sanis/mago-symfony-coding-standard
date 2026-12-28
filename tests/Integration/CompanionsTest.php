<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Application\Project;

/** `config/companions/` as a project extends it. */
final class CompanionsTest extends TestCase
{
    private const PRESETS = ['mago.toml', 'companions/mago-symfony.toml', 'companions/mago-phpunit.toml'];

    private const PACKAGES = ['friendsofmago/mago-symfony', 'friendsofmago/mago-phpunit'];

    public function testTheThreeExtensionsRunInThreeHosts(): void
    {
        $project = self::project(['src/A.php' => "<?php\n"]);

        self::assertStringContainsString('Validated 3 extension(s) from 3 host(s)', implode('', $project->mago('extension', 'validate')));
    }

    public function testTheHostsOfThePackagesReadmesDoNotAddAnExtensionTwice(): void
    {
        $hosts = array_map(static function (string $package): string {
            preg_match('/^\[extension-hosts\.[^`]+(?=^```)/m', (string) file_get_contents(dirname(__DIR__, 2).'/vendor/'.$package.'/README.md'), $block);

            return $block[0] ?? self::fail($package.'/README.md has no extension host.');
        }, self::PACKAGES);
        $project = self::project(['src/A.php' => "<?php\n"], implode("\n", $hosts));

        self::assertStringContainsString('Validated 3 extension(s) from 3 host(s)', implode('', $project->mago('extension', 'validate')));
    }

    #[TestWith(['companions/mago-symfony.toml'])]
    #[TestWith(['companions/mago-phpunit.toml'])]
    public function testACompanionThatIsNotInstalledStopsMago(string $preset): void
    {
        $project = new Project(['src/A.php' => "<?php\n"], ['mago.toml', $preset]);

        $this->expectExceptionMessage('Could not open input file');

        $project->mago('analyze');
    }

    public function testLintReportsTheSymfonyStandardOnce(): void
    {
        $project = self::project(['tests/FooTest.php' => self::test()]);

        $issues = $project->issues('lint');

        self::assertSame(['tests/FooTest.php symfony/php_unit_construct'], array_values(array_filter($issues, static fn (string $issue): bool => str_contains($issue, 'php_unit') || str_contains($issue, 'phpunit/'))));
    }

    public function testTheFixesSettle(): void
    {
        $project = self::project(['tests/FooTest.php' => self::test()]);
        $project->mago('lint', '--fix', '--potentially-unsafe');
        $fixed = $project->read('tests/FooTest.php');

        $project->mago('lint', '--fix', '--potentially-unsafe');

        self::assertNotSame(self::test(), $fixed);
        self::assertSame($fixed, $project->read('tests/FooTest.php'));
        self::assertNotEmpty(token_get_all($fixed, TOKEN_PARSE));
    }

    /** Only an array root has no `values()`, so only that file has a method to report. */
    public function testAnalyzeKnowsEveryTreeBuilderRootNode(): void
    {
        $files = ['src/ArrayRoot.php' => self::configuration('ControlWithAnArrayRoot', 'array')];
        for ($i = 10; $i < 42; ++$i) {
            $files['src/EnumRoot'.$i.'.php'] = self::configuration('EnumRoot'.$i, 'enum');
        }

        // The line continues the `[source]` table of the project.
        $includes = 'includes = '.json_encode([dirname(__DIR__, 2).'/vendor/symfony/config'], JSON_UNESCAPED_SLASHES);
        $project = self::project($files, $includes);

        $issues = $project->issues('analyze');

        self::assertSame(['src/ArrayRoot.php non-existent-method'], array_values(array_filter($issues, static fn (string $issue): bool => str_contains($issue, 'non-existent-method'))));
    }

    public function testAnalyzeKnowsTheConsoleAndPhpUnit(): void
    {
        $command = <<<'PHP'
            <?php

            namespace App;

            use Symfony\Component\Console\Command\Command;
            use Symfony\Component\Console\Input\InputInterface;
            use Symfony\Component\Console\Output\OutputInterface;

            final class GreetCommand extends Command
            {
                protected function configure(): void
                {
                    $this->addArgument('greeting');
                }

                protected function execute(InputInterface $input, OutputInterface $output): int
                {
                    $input->getArgument('name');

                    return self::SUCCESS;
                }
            }

            PHP;
        $test = <<<'PHP'
            <?php

            namespace App;

            use PHPUnit\Framework\TestCase;

            final class MockTest extends TestCase
            {
                public function testIt(): void
                {
                    $this->createMock(GreetCommand::class)->method('missing');
                }
            }

            PHP;
        $vendor = dirname(__DIR__, 2).'/vendor';
        // The line continues the `[source]` table of the project.
        $includes = 'includes = '.json_encode([$vendor.'/symfony/console', $vendor.'/phpunit/phpunit'], JSON_UNESCAPED_SLASHES);
        $project = self::project(['src/GreetCommand.php' => $command, 'tests/MockTest.php' => $test], $includes);

        $issues = $project->issues('analyze');

        self::assertContains('src/GreetCommand.php symfony/unknown-console-argument', $issues);
        self::assertContains('tests/MockTest.php phpunit/mock-undefined-method', $issues);
    }

    /** @param array<string, string> $files */
    private static function project(array $files, string $extra = ''): Project
    {
        return new Project($files, self::PRESETS, $extra, self::PACKAGES);
    }

    private static function configuration(string $class, string $type): string
    {
        return <<<PHP
            <?php

            namespace App;

            use Symfony\Component\Config\Definition\Builder\TreeBuilder;

            final class {$class}
            {
                public function build(): void
                {
                    \$builder = new TreeBuilder('name', '{$type}');
                    \$builder->getRootNode()->values(['a', 'b']);
                }
            }

            PHP;
    }

    private static function test(): string
    {
        return <<<'PHP'
            <?php

            namespace App\Tests;

            use PHPUnit\Framework\TestCase;

            final class FooTest extends TestCase
            {
                public function testIt(): void
                {
                    $x = true;
                    $this->assertSame(true, $x);
                    $this->assertEquals('a', 'b');
                }
            }

            PHP;
    }
}
