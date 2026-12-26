<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractTypeNameRule;

/**
 * PHP-CS-Fixer `phpdoc_scalar`: writes `int` and not `integer`, and so on.
 *
 * Ported from `PhpdocScalarFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocScalarRule extends AbstractTypeNameRule
{
    private const TYPES = [
        'boolean' => 'bool',
        'callback' => 'callable',
        'double' => 'float',
        'integer' => 'int',
        'never-return' => 'never',
        'never-returns' => 'never',
        'no-return' => 'never',
        'real' => 'float',
        'str' => 'string',
    ];

    protected function fixerName(): string
    {
        return 'phpdoc_scalar';
    }

    protected function name(): string
    {
        return 'PHPDoc scalar types';
    }

    protected function message(): string
    {
        return 'Use the short name of the type.';
    }

    protected function normalize(string $type): string
    {
        $name = $type;
        $suffix = '';
        while (str_ends_with($name, '[]')) {
            $name = substr($name, 0, -2);
            $suffix .= '[]';
        }

        return (self::TYPES[$name] ?? $name).$suffix;
    }
}
