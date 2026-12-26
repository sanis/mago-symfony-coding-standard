<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Application\ApplicationExtension;
use Sanis\MagoSymfony\Project\Command;
use Sanis\MagoSymfony\Tests\Application\Coverage;
use Sanis\MagoSymfony\Tests\Application\PracticeDocumentation;
use Sanis\MagoSymfony\Tests\Application\PracticeMap;
use Sanis\MagoSymfony\Tests\Application\Project;

/** The map of best practices cannot fall behind the preset or its page. */
final class PracticeMapTest extends TestCase
{
    public function testEveryCheckOfTheMapExistsAndEveryOneThereIsIsInTheMap(): void
    {
        $root = dirname(__DIR__, 2).'/config/symfony-app';
        $twig = array_diff(self::twigRules(['symfony-app.toml']), self::twigRules([]));

        $existing = [
            ...array_map(static fn (object $rule): string => $rule->getDefinition()->code, ApplicationExtension::rules()),
            ...array_map(static fn (string $file): string => 'structure/'.basename($file), glob($root.'/structure/*.toml') ?: []),
            ...array_map(static fn (string $rule): string => 'twig-'.$rule, $twig),
            ...array_map(static fn (string $id): string => 'project/'.$id, array_keys(Command::checks())),
        ];
        $mapped = array_merge(...array_map(static fn (object $practice): array => $practice->checks, (new PracticeMap())->practices()));
        $mapped = array_values(array_unique(array_diff($mapped, ['structure/*.toml'])));
        sort($existing);
        sort($mapped);

        self::assertSame($existing, $mapped);
    }

    public function testEveryEntrySaysWhatItChecksOrWhyNot(): void
    {
        foreach ((new PracticeMap())->practices() as $practice) {
            self::assertNotSame('', $practice->note, $practice->title);
            self::assertSame(
                Coverage::InPart === $practice->coverage,
                [] !== $practice->checks,
                $practice->title,
            );
        }
    }

    public function testTheGeneratedPageIsUpToDate(): void
    {
        foreach ((new PracticeDocumentation())->files() as $path => $content) {
            $file = dirname(__DIR__, 2).'/'.$path;

            self::assertFileExists($file, 'Run `composer docs`.');
            self::assertSame($content, file_get_contents($file), 'Run `composer docs`.');
        }
    }

    /**
     * @param list<string> $presets
     *
     * @return list<string> the Twig lint rules Mago resolves as enabled
     */
    private static function twigRules(array $presets): array
    {
        $config = (new Project([], $presets, "[twig.linter]\n"))->config();

        return array_keys(array_filter($config['twig']['linter']['rules'], static fn (array $rule): bool => $rule['enabled']));
    }
}
