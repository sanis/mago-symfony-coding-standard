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
 * PHP-CS-Fixer `php_unit_mock_short_will_return`:
 * `->will($this->returnValue($a))` becomes `->willReturn($a)`, in test classes.
 * The stub has to be all that `will()` gets, and not a method a test class of
 * the file declares itself.
 *
 * Ported from `PhpUnitMockShortWillReturnFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitMockShortWillReturnRule extends AbstractTokenRule
{
    private const METHODS = [
        'returnargument' => 'willReturnArgument',
        'returncallback' => 'willReturnCallback',
        'returnself' => 'willReturnSelf',
        'returnvalue' => 'willReturn',
        'returnvaluemap' => 'willReturnMap',
    ];

    protected function fixerName(): string
    {
        return 'php_unit_mock_short_will_return';
    }

    protected function name(): string
    {
        return 'PHPUnit short mock returns';
    }

    protected function message(): string
    {
        return 'Use the `willReturn*()` method made for this stub.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $own = [];
        foreach (TestClasses::of($tokens) as $class) {
            foreach (array_keys(self::METHODS) as $stub) {
                if (null !== $class->method($stub)) {
                    $own[$stub] = true;
                }
            }
        }

        foreach (TestClasses::bodyTokens($tokens) as $operator) {
            if (!$tokens->is($operator, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR)) {
                continue;
            }

            $will = $tokens->next($operator);
            $open = null === $will ? null : $tokens->next($will);
            $object = null === $open ? null : $tokens->next($open);
            $access = null === $object ? null : $tokens->next($object);
            $stub = null === $access ? null : $tokens->next($access);
            if (null === $will || null === $open || null === $object || null === $access || null === $stub || 'will' !== strtolower($tokens->all[$will]->text) || '(' !== $tokens->all[$open]->text) {
                continue;
            }

            $method = self::METHODS[strtolower($tokens->all[$stub]->text)] ?? null;
            if (null === $method || isset($own[strtolower($tokens->all[$stub]->text)]) || !TestClasses::isOwnCall($tokens, $stub)) {
                continue;
            }

            $argumentsOpen = (int) $tokens->next($stub);
            $argumentsClose = $tokens->blockEnd($argumentsOpen);
            $after = null === $argumentsClose ? null : $tokens->next($argumentsClose);
            $comma = null !== $after && ',' === $tokens->all[$after]->text ? $after : null;
            $end = null === $comma ? $after : $tokens->next($comma);
            // A call on the stub, or a second argument of `will()`, would change hands.
            if (null === $argumentsClose || null === $end || ')' !== $tokens->all[$end]->text) {
                continue;
            }

            // A first-class callable, `returnValue(...)`, is no call.
            $argument = $tokens->next($argumentsOpen);
            if ($tokens->is($argument, T_ELLIPSIS) && $tokens->next((int) $argument) === $argumentsClose) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($will, $method);
            $rewrite->delete($object, $access, $stub, $argumentsOpen, $argumentsClose);
            if (null !== $comma) {
                $rewrite->delete($comma);
            }

            yield $will => $rewrite;
        }
    }
}
