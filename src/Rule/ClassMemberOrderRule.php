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
 * Properties before methods, and the constructor, in tests also `setUp()` and
 * `tearDown()`, before the other methods.
 *
 * Every late property is reported, and of the late methods only the first of a
 * class, so that one method above them all is one report.
 */
final class ClassMemberOrderRule extends AbstractReportRule
{
    protected function code(): string
    {
        return 'class_member_order';
    }

    protected function name(): string
    {
        return 'Class member order';
    }

    protected function description(): string
    {
        return 'Declare properties before methods, and the constructor, `setUp()` and `tearDown()` first among these.';
    }

    protected function reports(SourceFile $file): iterable
    {
        $tokens = CurrentFile::tokens($file->contents);
        foreach ((new ClassElements($tokens))->all as $class) {
            $isTest = null !== TestCaseClasses::parent($file, $tokens, $class);
            $methods = false;
            $others = false;
            $reported = false;
            foreach ($class->members as $member) {
                if (ClassMember::PROPERTY === $member->kind && $methods) {
                    yield [self::span($tokens, $member->keyword), 'Declare properties before methods.'];
                }

                if (ClassMember::METHOD !== $member->kind) {
                    continue;
                }

                $methods = true;
                $place = MethodPlace::of($member, $class, $isTest);
                if (MethodPlace::ByVisibility === $place) {
                    $others = true;
                } elseif (MethodPlace::First === $place && $others && !$reported) {
                    $reported = true;
                    yield [self::span($tokens, (int) $member->nameIndex), sprintf('Declare `%s()` before the other methods.', $member->name)];
                }
            }
        }
    }
}
