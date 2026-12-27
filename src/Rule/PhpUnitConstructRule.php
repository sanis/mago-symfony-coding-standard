<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_construct`: `$this->assertSame(true, $a)` becomes
 * `$this->assertTrue($a)`, in test classes. A call that unpacks an argument, or
 * names one other than `message`, is left alone, as is an assertion the class
 * declares itself.
 *
 * Ported from `PhpUnitConstructFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitConstructRule extends AbstractTokenRule
{
    private const POSITIVE = ['false' => 'assertFalse', 'null' => 'assertNull', 'true' => 'assertTrue'];

    private const NEGATIVE = ['false' => 'assertNotFalse', 'null' => 'assertNotNull', 'true' => 'assertNotTrue'];

    private const ASSERTIONS = [
        'assertEquals' => self::POSITIVE,
        'assertSame' => self::POSITIVE,
        'assertNotEquals' => self::NEGATIVE,
        'assertNotSame' => self::NEGATIVE,
    ];

    protected function fixerName(): string
    {
        return 'php_unit_construct';
    }

    protected function name(): string
    {
        return 'PHPUnit dedicated assertions';
    }

    protected function message(): string
    {
        return 'Use the assertion made for `true`, `false` or `null`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $seen = [];
        foreach (TestClasses::of($tokens) as $class) {
            // As upstream, which stops looking for an assertion in a class where its name is used in another way.
            $stopped = [];
            for ($index = $class->open + 1; $index < $class->close; ++$index) {
                $text = $tokens->all[$index]->text;
                $next = $tokens->next($index);
                if (!isset(self::ASSERTIONS[$text]) || isset($stopped[$text]) || null === $next || '(' !== $tokens->all[$next]->text) {
                    continue;
                }

                // The class's own method may mean something else by its arguments.
                if (null !== $class->method($text) || !TestClasses::isOwnCall($tokens, $index)) {
                    $stopped[$text] = true;

                    continue;
                }

                $rewrite = isset($seen[$index]) ? null : $this->rewrite($tokens, $index, self::ASSERTIONS[$text]);
                $seen[$index] = true;
                if (null !== $rewrite) {
                    yield $index => $rewrite;
                }
            }
        }
    }

    /** @param array<string, string> $map the dedicated assertion by the constant it stands for */
    private function rewrite(Tokens $tokens, int $index, array $map): ?Rewrite
    {
        $open = (int) $tokens->next($index);
        $first = $tokens->next($open);
        $comma = null === $first ? null : $tokens->next($first);
        if (null === $first || null === $comma || ',' !== $tokens->all[$comma]->text || !$tokens->is($first, T_STRING)) {
            return null;
        }

        $name = $map[strtolower($tokens->all[$first]->text)] ?? null;
        if (null === $name || !self::canDropFirstArgument($tokens, $open, $comma)) {
            return null;
        }

        $rewrite = new Rewrite($tokens);
        $rewrite->replace($index, $name);
        // As upstream, the comments before the comma go with it.
        $rest = $comma + 1;
        while ($tokens->is($rest, T_WHITESPACE)) {
            ++$rest;
        }

        $rewrite->delete(...range($first, $rest - 1));

        return $rewrite;
    }

    /**
     * Whether another argument follows, and none is unpacked or named after a
     * parameter the dedicated assertion does not have.
     */
    private static function canDropFirstArgument(Tokens $tokens, int $open, int $comma): bool
    {
        $close = $tokens->blockEnd($open);
        $next = $tokens->next($comma);
        if (null === $close || $next === $close) {
            return false;
        }

        for ($i = $next; null !== $i && $i < $close; $i = $tokens->next($i)) {
            $text = $tokens->all[$i]->text;
            if (in_array($text, ['(', '[', '{', '#['], true) || $tokens->is($i, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES)) {
                $i = $tokens->blockEnd($i) ?? $close;

                continue;
            }

            if (!in_array($tokens->all[(int) $tokens->previous($i)]->text, [',', '('], true)) {
                continue;
            }

            if ($tokens->is($i, T_ELLIPSIS)) {
                return false;
            }

            $colon = $tokens->next($i);
            if (null !== $colon && ':' === $tokens->all[$colon]->text && 'message' !== $text) {
                return false;
            }
        }

        return true;
    }
}
