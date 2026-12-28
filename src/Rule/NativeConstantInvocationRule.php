<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `native_constant_invocation` with Symfony's options: a constant
 * of PHP or of an extension gets a leading `\`. One that is there already stays.
 *
 * As PHP-CS-Fixer, the constants are those of the PHP that runs the rule, and
 * `null`, `false` and `true` are left alone.
 *
 * Ported from `NativeConstantInvocationFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NativeConstantInvocationRule extends AbstractTokenRule
{
    /** @var array<string, true>|null */
    private static ?array $constants = null;

    protected function fixerName(): string
    {
        return 'native_constant_invocation';
    }

    protected function name(): string
    {
        return 'Native constant invocation';
    }

    protected function message(): string
    {
        return 'Write a `\\` before the name of a constant of PHP.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        $nodes = CurrentFile::nodes($tokens, $file);
        $constants = self::constants();
        foreach ($nodes->of(NodeKind::ConstantAccess) as $node) {
            $index = $nodes->first($node);
            // A qualified name is another kind of token.
            if (null === $index || !$tokens->is($index, T_STRING) || !isset($constants[$tokens->all[$index]->text])) {
                continue;
            }

            // A constant the file imports.
            if (true === $file->getResolvedName($node)?->imported) {
                continue;
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->prepend($index, '\\');

            yield $index => $rewrite;
        }
    }

    /** @return array<string, true> */
    private static function constants(): array
    {
        if (null === self::$constants) {
            $groups = get_defined_constants(true);
            unset($groups['user']);

            self::$constants = [];
            foreach ($groups as $group) {
                foreach (array_keys($group) as $name) {
                    if (!in_array(strtolower((string) $name), ['null', 'false', 'true'], true)) {
                        self::$constants[(string) $name] = true;
                    }
                }
            }
        }

        return self::$constants;
    }
}
