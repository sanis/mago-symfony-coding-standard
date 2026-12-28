<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\PhpUnit\TestCaseClasses;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;
use Sanis\MagoSymfony\Syntax\ClassElements;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\MethodPlace;

/**
 * Public, then protected, then private methods. Off in the preset: Symfony's
 * own classes often keep a helper beside the method that calls it.
 *
 * Only the first method out of place in a class is reported, so that one early
 * private method is one report.
 */
final class MethodVisibilityOrderRule extends AbstractReportRule
{
    private const RANKS = ['public' => 0, 'protected' => 1, 'private' => 2];

    protected function code(): string
    {
        return 'method_visibility_order';
    }

    protected function name(): string
    {
        return 'Method visibility order';
    }

    protected function description(): string
    {
        return 'Declare public methods first, then protected and then private ones.';
    }

    protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        foreach ((new ClassElements($tokens))->all as $class) {
            $isTest = null !== TestCaseClasses::parent($file, $tokens, $class);
            $lowest = 'public';
            foreach ($class->members as $member) {
                if (ClassMember::METHOD !== $member->kind || MethodPlace::ByVisibility !== MethodPlace::of($member, $class, $isTest)) {
                    continue;
                }

                $visibility = $member->modifier('protected', 'private')->name ?? 'public';
                if (self::RANKS[$visibility] < self::RANKS[$lowest]) {
                    yield [self::span($tokens, (int) $member->nameIndex), sprintf('Declare %s methods before %s ones.', $visibility, $lowest)];

                    break;
                }

                $lowest = $visibility;
            }
        }
    }
}
