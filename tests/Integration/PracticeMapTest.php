<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Application\ApplicationExtension;
use Sanis\MagoSymfony\Tests\Application\Coverage;
use Sanis\MagoSymfony\Tests\Application\PracticeDocumentation;
use Sanis\MagoSymfony\Tests\Application\PracticeMap;

/** The map of best practices cannot fall behind the preset or its page. */
final class PracticeMapTest extends TestCase
{
    public function testEveryCheckOfTheMapExistsAndEveryOneThereIsIsInTheMap(): void
    {
        $root = dirname(__DIR__, 2).'/config/symfony-app';
        $lint = (string) file_get_contents($root.'/lint.toml');
        preg_match_all('~^([\w-]+) = \{ enabled = true \}~m', $lint, $twig);

        $existing = [
            ...array_map(static fn (object $rule): string => $rule->getDefinition()->code, ApplicationExtension::rules()),
            ...array_map(static fn (string $file): string => 'structure/'.basename($file), glob($root.'/structure/*.toml') ?: []),
            ...array_map(static fn (string $rule): string => 'twig-'.$rule, $twig[1]),
        ];
        $mapped = array_merge(...array_map(static fn (object $practice): array => $practice->checks, (new PracticeMap())->practices()));
        $mapped = array_values(array_unique(array_diff($mapped, ['structure/*.toml'])));
        sort($existing);
        sort($mapped);

        self::assertSame($existing, $mapped);
    }

    public function testThePresetExtendsEveryFile(): void
    {
        $config = dirname(__DIR__, 2).'/config';
        $preset = (string) file_get_contents($config.'/symfony-app.toml');
        preg_match_all('~"(symfony-app/[^"]+)"~', (string) strstr($preset, "\nextends = ["), $matches);
        $files = array_map(
            static fn (string $file): string => substr($file, strlen($config) + 1),
            [...(glob($config.'/symfony-app/*.toml') ?: []), ...(glob($config.'/symfony-app/structure/*.toml') ?: [])],
        );
        sort($files);

        self::assertSame($files, $matches[1]);
    }

    public function testEveryEntrySaysWhatItChecksOrWhyNot(): void
    {
        foreach ((new PracticeMap())->practices() as $practice) {
            self::assertNotSame('', $practice->note, $practice->title);
            self::assertSame(
                Coverage::Checked === $practice->coverage || Coverage::InPart === $practice->coverage,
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
}
