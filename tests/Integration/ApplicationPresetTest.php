<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Tests\Application\PracticeMap;
use Sanis\MagoSymfony\Tests\Application\Project;

/** `config/symfony-app.toml` as a project extends it. */
#[RequiresPhp('>= 8.5.0')]
final class ApplicationPresetTest extends TestCase
{
    private const CONTROLLER = 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController';

    /**
     * @param string       $class     the declaration of a class that belongs in the directory
     * @param list<string> $elsewhere further namespaces, under the root, that may hold it
     */
    #[DataProvider('directories')]
    public function testAClassOutsideItsDirectoryFailsGuard(string $directory, string $class, array $elsewhere = []): void
    {
        $files = [];
        $allowed = [$directory, $directory.'\Admin', 'Tests\Unit', ...$elsewhere];
        foreach (['App', 'Acme\Blog'] as $root => $namespace) {
            foreach ($allowed as $i => $sub) {
                $files[sprintf('src/Good%d_%d.php', $root, $i)] = sprintf("<?php\n\nnamespace %s\\%s;\n\n%s\n", $namespace, $sub, $class);
            }

            $files[sprintf('src/Bad%d.php', $root)] = sprintf("<?php\n\nnamespace %s\\Service;\n\n%s\n", $namespace, $class);
        }

        $project = new Project($files, ['symfony-app.toml']);

        self::assertSame(['src/Bad0.php', 'src/Bad1.php'], self::paths($project->issues('guard')));
    }

    /** @return iterable<string, array{0: string, 1: string, 2?: list<string>}> */
    public static function directories(): iterable
    {
        yield 'controller' => ['Controller', 'final class A extends \\'.self::CONTROLLER.' {}', ['Twig\Components']];
        yield 'command' => ['Command', '#[\Symfony\Component\Console\Attribute\AsCommand("a")] final class A {}'];
        yield 'data fixtures' => ['DataFixtures', 'final class A extends \Doctrine\Bundle\FixturesBundle\Fixture {}'];
        yield 'entity' => ['Entity', '#[\Doctrine\ORM\Mapping\Entity] class A {}'];
        yield 'mapped superclass' => ['Entity', '#[\Doctrine\ORM\Mapping\MappedSuperclass] class A {}'];
        yield 'embeddable' => ['Entity', '#[\Doctrine\ORM\Mapping\Embeddable] class A {}'];
        yield 'event subscriber' => ['EventSubscriber', 'final class A implements \Symfony\Component\EventDispatcher\EventSubscriberInterface {}', ['Form\EventListener']];
        yield 'form type' => ['Form', 'final class A extends \Symfony\Component\Form\AbstractType {}'];
        yield 'form flow type' => ['Form', 'final class A extends \Symfony\Component\Form\Flow\AbstractFlowType {}'];
        yield 'form type extension' => ['Form', 'final class A extends \Symfony\Component\Form\AbstractTypeExtension {}'];
        yield 'migration' => ['Migrations', 'final class A extends \Doctrine\Migrations\AbstractMigration {}'];
        yield 'repository' => ['Repository', 'final class A extends \Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository {}'];
        yield 'voter' => ['Security', 'final class A extends \Symfony\Component\Security\Core\Authorization\Voter\Voter {}'];
        yield 'twig extension' => ['Twig', 'final class A extends \Twig\Extension\AbstractExtension {}'];
    }

    public function testClassesThatMayLiveAnywherePassGuard(): void
    {
        $project = new Project(
            [
                'src/Listener.php' => "<?php\n\nnamespace App\\Service;\n\nfinal class Listener\n{\n    #[\\Symfony\\Component\\EventDispatcher\\Attribute\\AsEventListener]\n    public function on(): void\n    {\n    }\n}\n",
                'src/Helper.php' => "<?php\n\nnamespace App\\Controller;\n\nfinal class Helper\n{\n}\n",
                'src/Version.php' => "<?php\n\nnamespace DoctrineMigrations;\n\nfinal class Version1 extends \\Doctrine\\Migrations\\AbstractMigration\n{\n}\n",
            ],
            ['symfony-app.toml'],
        );

        self::assertSame([], $project->issues('guard'));
    }

    /** The README's way to change one rule: leave its file out and write another. */
    public function testOneDirectoryRuleCanBeReplaced(): void
    {
        $structure = array_map(
            static fn (string $file): string => 'symfony-app/structure/'.basename($file),
            glob(dirname(__DIR__, 2).'/config/symfony-app/structure/*.toml') ?: [],
        );
        $presets = ['symfony-app/lint.toml', ...array_values(array_diff($structure, ['symfony-app/structure/controller.toml']))];
        $controller = "<?php\n\nnamespace Acme\\%s;\n\nfinal class A extends \\".self::CONTROLLER."\n{\n}\n";

        $project = new Project(
            [
                'src/Http.php' => sprintf($controller, 'Http'),
                'src/Controller.php' => sprintf($controller, 'Controller'),
                'src/Command.php' => "<?php\n\nnamespace Acme\\Service;\n\n#[\\Symfony\\Component\\Console\\Attribute\\AsCommand('a')]\nfinal class A\n{\n}\n",
            ],
            $presets,
            <<<'TOML'
                [[guard.perimeter.restrictions]]
                dependency = "Symfony\\Bundle\\FrameworkBundle\\Controller\\AbstractController"
                allow-from = ["Acme\\Http\\**", "Acme\\Twig\\**"]
                TOML,
        );

        self::assertSame(['src/Command.php', 'src/Controller.php'], self::paths($project->issues('guard')));
    }

    public function testTheCodingStandardPresetAloneRunsNoneOfThis(): void
    {
        $project = new Project(
            ['src/A.php' => "<?php\n\nnamespace App\\Service;\n\nfinal class PostController extends \\".self::CONTROLLER."\n{\n}\n", 'src/B.php' => "<?php\n\nnamespace App\\Controller;\n\nfinal class BController\n{\n}\n"],
            ['mago.toml'],
        );

        self::assertSame([], array_values(array_filter($project->issues('lint'), static fn (string $issue): bool => str_contains($issue, 'symfony-app/'))));
        self::assertSame([], $project->issues('guard'));
    }

    public function testBothPresetsWorkTogether(): void
    {
        $code = <<<'PHP'
            <?php

            namespace App\Controller;

            final class PostController
            {
                /**
                 * @return void
                 * @param int $id
                 */
                public function show(int $id): void {}
            }

            PHP;

        $issues = (new Project(['src/PostController.php' => $code], ['mago.toml', 'symfony-app.toml']))->issues('lint');

        self::assertContains('src/PostController.php symfony-app/controller-base-class', $issues);
        self::assertContains('src/PostController.php symfony/phpdoc_order', $issues);
    }

    public function testTwigLintChecksTheVariablesATemplateSets(): void
    {
        $project = new Project(
            [
                'templates/good.html.twig' => "{% set user_name = 1 %}\n",
                'templates/bad.html.twig' => "{% set userName = 1 %}\n",
                'templates/good_macro.html.twig' => "{% macro field(user_name) %}{{ user_name }}{% endmacro %}\n",
                'templates/bad_macro.html.twig' => "{% macro field(userName) %}{{ userName }}{% endmacro %}\n",
            ],
            ['symfony-app.toml'],
        );

        self::assertSame(
            ['templates/bad.html.twig twig-variable-name', 'templates/bad_macro.html.twig twig-macro-argument-name'],
            $project->issues('twig:lint', 'templates'),
        );
    }

    /** Symfony Demo follows the best practices, so what is reported there has to be explained. */
    public function testSymfonyDemoHasOnlyTheExplainedFindings(): void
    {
        $demo = dirname(__DIR__, 2).'/vendor/symfony/demo';
        $files = [];
        foreach (['src', 'templates', 'tests'] as $directory) {
            $entries = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($demo.'/'.$directory, \FilesystemIterator::SKIP_DOTS));
            foreach ($entries as $entry) {
                $files[substr($entry->getPathname(), strlen($demo) + 1)] = (string) file_get_contents($entry->getPathname());
            }
        }

        self::assertGreaterThan(70, count($files));
        $project = new Project($files, ['symfony-app.toml']);
        // Without the coding standard preset, Mago's own default rules run too.
        $lint = array_values(array_filter($project->issues('lint'), static fn (string $issue): bool => str_contains($issue, ' symfony-app/')));

        self::assertSame((new PracticeMap())->demoIssues(), $lint);
        self::assertSame([], $project->issues('guard'));
        self::assertSame([], $project->issues('twig:lint', 'templates'));
    }

    /**
     * @param list<string> $issues
     *
     * @return list<string> the files with issues
     */
    private static function paths(array $issues): array
    {
        return array_values(array_unique(array_map(static fn (string $issue): string => explode(' ', $issue)[0], $issues)));
    }
}
