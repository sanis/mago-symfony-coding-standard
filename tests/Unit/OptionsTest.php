<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Options;
use Sanis\MagoSymfony\Rule\NoSuperfluousPhpdocTagsRule;

final class OptionsTest extends TestCase
{
    private const ALLOW_MIXED = 'SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED';

    public function testOtherVariablesAreNoOptions(): void
    {
        self::assertSame([], Options::fromEnvironment(['PATH' => '/bin', 'SYMFONY_ENV' => 'test', '1' => 'foo']));
    }

    #[TestWith(['true', true])]
    #[TestWith(['false', false])]
    public function testAnOptionBecomesAnArgumentOfItsRule(string $value, bool $argument): void
    {
        self::assertSame(
            [NoSuperfluousPhpdocTagsRule::class => ['allowMixed' => $argument]],
            Options::fromEnvironment([self::ALLOW_MIXED => $value]),
        );
    }

    #[TestWith(['SYMFONY_CS_ALLOW_MIXED', 'true', 'Unknown option'])]
    #[TestWith([self::ALLOW_MIXED, '1', 'takes "true" or "false"'])]
    public function testAnUnknownNameOrValueIsReported(string $variable, string $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        Options::fromEnvironment([$variable => $value]);
    }
}
