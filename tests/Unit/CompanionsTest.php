<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use Mago\Sdk\Extension;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Companions;

final class CompanionsTest extends TestCase
{
    public function testACompanionNeedsItsVariable(): void
    {
        self::assertSame([], Companions::extensions([]));
        self::assertSame([], Companions::extensions(['COMPANION_MAGO_SYMFONY' => 'false']));
        self::assertSame(['friendsofmago/mago-symfony'], self::identifiers(['COMPANION_MAGO_SYMFONY' => 'true']));
        self::assertSame(['friendsofmago/mago-phpunit'], self::identifiers(['COMPANION_MAGO_PHPUNIT' => 'true']));
    }

    public function testACompanionThatIsNotInstalledIsLeftOut(): void
    {
        self::assertSame([], Companions::extensions(['COMPANION_MISSING' => 'true'], ['COMPANION_MISSING' => 'Missing\Extension']));
    }

    /**
     * @param array<string, string> $environment
     *
     * @return list<string>
     */
    private static function identifiers(array $environment): array
    {
        return array_map(static fn (Extension $extension): string => $extension->identifier, Companions::extensions($environment));
    }
}
