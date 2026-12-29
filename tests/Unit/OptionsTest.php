<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\Options;
use Sanis\MagoSymfony\Rule\HeaderCommentRule;
use Sanis\MagoSymfony\Rule\NoSuperfluousPhpdocTagsRule;
use Sanis\MagoSymfony\SymfonyExtension;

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

    public function testTheHeaderOptionsKeepTheirSpellingAndLineBreaks(): void
    {
        $text = "Package\n\n© Contributors";
        $arguments = Options::fromEnvironment([
            'SYMFONY_CS_HEADER_COMMENT_HEADER' => $text,
            'SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE' => 'PHPDoc',
            'SYMFONY_CS_HEADER_COMMENT_VALIDATOR' => '/^Package/s',
            'SYMFONY_CS_HEADER_COMMENT_LOCATION' => 'after_open',
            'SYMFONY_CS_HEADER_COMMENT_SEPARATE' => 'none',
        ]);
        self::assertSame(
            [
                HeaderCommentRule::class => [
                    'header' => $text,
                    'commentType' => 'PHPDoc',
                    'validator' => '/^Package/s',
                    'location' => 'after_open',
                    'separate' => 'none',
                ],
            ],
            $arguments,
        );
    }

    #[TestWith(['header', '/** Company */', 'cannot contain'])]
    #[TestWith(['header', "Company *\r/", 'cannot contain'])]
    #[TestWith(['validator', '/[/', 'valid regular expression'])]
    #[TestWith(['commentType', 'phpdoc', 'takes one of'])]
    #[TestWith(['location', 'after_declare', 'takes one of'])]
    #[TestWith(['separate', 'left', 'takes one of'])]
    public function testTheExtensionRejectsInvalidHeaderArguments(string $parameter, string $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        SymfonyExtension::create([HeaderCommentRule::class => [$parameter => $value] + ['header' => 'Acme']]);
    }

    /** @param array<string, string> $arguments */
    #[TestWith([[], 0])]
    #[TestWith([['header' => " \t\n"], 0])]
    #[TestWith([['header' => 'Acme'], 1])]
    public function testOnlyNonblankTextRegistersTheHeaderRule(array $arguments, int $count): void
    {
        $rules = SymfonyExtension::rules([HeaderCommentRule::class => $arguments]);
        $headers = array_filter($rules, static fn (object $rule): bool => 'symfony/header_comment' === $rule->getDefinition()->code);
        self::assertCount($count, $headers);
    }

    #[TestWith(['SYMFONY_CS_HEADER_COMMENT_HEADER', 'end */', 'cannot contain'])]
    #[TestWith(['SYMFONY_CS_HEADER_COMMENT_VALIDATOR', '/[/', 'valid regular expression'])]
    #[TestWith(['SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE', 'phpdoc', 'takes one of'])]
    #[TestWith(['SYMFONY_CS_HEADER_COMMENT_LOCATION', 'after_declare', 'takes one of'])]
    #[TestWith(['SYMFONY_CS_HEADER_COMMENT_SEPARATE', 'left', 'takes one of'])]
    #[TestWith(['SYMFONY_CS_ALLOW_MIXED', 'true', 'The options are'])]
    #[TestWith([self::ALLOW_MIXED, '1', 'takes "true" or "false"'])]
    public function testAnUnknownNameOrValueIsReported(string $variable, string $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/'.preg_quote($variable, '/').'.*'.preg_quote($message, '/').'/');

        Options::fromEnvironment([$variable => $value]);
    }
}
