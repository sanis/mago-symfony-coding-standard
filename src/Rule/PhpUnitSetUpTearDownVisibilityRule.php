<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\PhpUnit\TestClasses;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `php_unit_set_up_tear_down_visibility`: `setUp()` and
 * `tearDown()` of a test class are `protected`, unless they are `private`.
 *
 * Ported from `PhpUnitSetUpTearDownVisibilityFixer` (MIT, see
 * THIRD_PARTY_NOTICES.md).
 */
final class PhpUnitSetUpTearDownVisibilityRule extends AbstractTokenRule
{
    protected function fixerName(): string
    {
        return 'php_unit_set_up_tear_down_visibility';
    }

    protected function name(): string
    {
        return 'PHPUnit setUp() and tearDown() visibility';
    }

    protected function message(): string
    {
        return 'Declare `setUp()` and `tearDown()` as `protected`.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        foreach (TestClasses::of($tokens) as $class) {
            foreach ($class->members as $member) {
                if (ClassMember::METHOD !== $member->kind || !in_array(strtolower((string) $member->name), ['setup', 'teardown'], true)) {
                    continue;
                }

                $visibility = $member->modifier('public', 'protected', 'private');
                if (null !== $visibility && 'public' !== $visibility->name) {
                    continue;
                }

                $rewrite = new Rewrite($tokens);
                if (null === $visibility) {
                    $rewrite->prepend($member->keyword, 'protected ');
                } else {
                    $rewrite->replace($visibility->first, 'protected');
                }

                yield (int) $member->nameIndex => $rewrite;
            }
        }
    }
}
