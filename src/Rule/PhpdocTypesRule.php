<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractTypeNameRule;

/**
 * PHP-CS-Fixer `phpdoc_types`: writes PHP's own types in lower case.
 *
 * Ported from `PhpdocTypesFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocTypesRule extends AbstractTypeNameRule
{
    private const TYPES = [
        '$this',
        'array',
        'bool',
        'boolean',
        'callable',
        'double',
        'false',
        'float',
        'int',
        'integer',
        'iterable',
        'mixed',
        'null',
        'object',
        'parent',
        'resource',
        'scalar',
        'self',
        'static',
        'string',
        'true',
        'void',
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_types';
    }

    protected function name(): string
    {
        return 'PHPDoc types';
    }

    protected function message(): string
    {
        return 'Write PHP types in lower case.';
    }

    protected function normalize(string $type): string
    {
        $lower = strtolower($type);

        return in_array($lower, self::TYPES, true) ? $lower : $type;
    }
}
