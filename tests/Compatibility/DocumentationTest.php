<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresPhp('>= 8.5.0')]
final class DocumentationTest extends TestCase
{
    public function testTheGeneratedFilesAreUpToDate(): void
    {
        $root = dirname(__DIR__, 2);
        $files = (new Documentation())->files();

        foreach ($files as $path => $content) {
            self::assertFileExists($root.'/'.$path, 'Run `composer docs`.');
            self::assertSame($content, file_get_contents($root.'/'.$path), 'Run `composer docs`.');
        }

        $written = array_map(
            static fn (string $file): string => substr($file, strlen($root) + 1),
            [...(glob($root.'/docs/rules/*.md') ?: []), ...(glob($root.'/docs/sets/*.md') ?: [])],
        );
        self::assertSame([], array_diff($written, array_keys($files)), 'A group of rules is gone; delete its page.');
    }
}
