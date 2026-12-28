<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Application\Project;

/** `config/companions/` as a project extends it. */
final class CompanionsTest extends TestCase
{
    private const PRESETS = ['mago.toml', 'companions/mago-symfony.toml', 'companions/mago-phpunit.toml'];

    public function testTheThreeExtensionsRunInOneHost(): void
    {
        $project = new Project(['src/A.php' => "<?php\n"], self::PRESETS);

        self::assertStringContainsString('Validated 3 extension(s) from 1 host(s)', implode('', $project->mago('extension', 'validate')));
    }

    /** The block of mago-symfony's README, whose host once had the name of this package's. */
    public function testACompanionsOwnHostRunsBesideThisOne(): void
    {
        $worker = dirname(__DIR__, 2).'/vendor/friendsofmago/mago-symfony/resources/worker.php';
        $project = new Project(['src/A.php' => "<?php\n"], ['mago.toml'], sprintf("[extension-hosts.symfony]\ncommand = [\"php\", %s]", json_encode($worker, JSON_UNESCAPED_SLASHES)));

        self::assertStringContainsString('Validated 2 extension(s) from 2 host(s)', implode('', $project->mago('extension', 'validate')));
    }

    public function testLintReportsTheSymfonyStandardOnce(): void
    {
        $project = new Project(['tests/FooTest.php' => self::test()], self::PRESETS);

        $issues = $project->issues('lint');

        self::assertSame(['tests/FooTest.php symfony/php_unit_construct'], array_values(array_filter($issues, static fn (string $issue): bool => str_contains($issue, 'php_unit') || str_contains($issue, 'phpunit/'))));
    }

    /** A preset that is left out keeps its package's rules out, installed or not. */
    public function testOneCompanionDoesNotBringTheOther(): void
    {
        $project = new Project(['tests/FooTest.php' => self::test()], ['mago.toml', 'companions/mago-symfony.toml']);

        self::assertStringContainsString('Validated 2 extension(s) from 1 host(s)', implode('', $project->mago('extension', 'validate')));
        self::assertSame([], array_values(array_filter($project->issues('lint'), static fn (string $issue): bool => str_contains($issue, 'phpunit/'))));
    }

    public function testTheFixesSettle(): void
    {
        $project = new Project(['tests/FooTest.php' => self::test()], self::PRESETS);
        $project->mago('lint', '--fix', '--potentially-unsafe');
        $fixed = $project->read('tests/FooTest.php');

        $project->mago('lint', '--fix', '--potentially-unsafe');

        self::assertNotSame(self::test(), $fixed);
        self::assertSame($fixed, $project->read('tests/FooTest.php'));
        self::assertNotEmpty(token_get_all($fixed, TOKEN_PARSE));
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
        $project = new Project(['src/GreetCommand.php' => $command, 'tests/MockTest.php' => $test], self::PRESETS, $includes);

        $issues = $project->issues('analyze');

        self::assertContains('src/GreetCommand.php symfony/unknown-console-argument', $issues);
        self::assertContains('tests/MockTest.php phpunit/mock-undefined-method', $issues);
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
