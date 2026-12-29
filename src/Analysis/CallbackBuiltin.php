<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\Metadata\FunctionLikeMetadata;
use Mago\Sdk\Analyzer\Metadata\MetadataFlags;
use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\PHPVersion;

/** Built-ins suitable both as callbacks and inside a simple callback. */
final class CallbackBuiltin
{
    // PURE alone also admits e.g. array_push (mutation), explode and
    // sprintf (exceptions). Use the stub signature only for reviewed calls.
    public const NAMES = [
        'strtolower',
        'strtoupper',
        'ucfirst',
        'lcfirst',
        'ucwords',
        'strlen',
        'strrev',
        'trim',
        'ltrim',
        'rtrim',
        'strcmp',
        'strcasecmp',
        'str_contains',
        'str_starts_with',
        'str_ends_with',
        'substr',
        'nl2br',
        'htmlspecialchars',
        'htmlentities',
        'html_entity_decode',
        'htmlspecialchars_decode',
        'addslashes',
        'stripslashes',
        'bin2hex',
        'base64_encode',
        'urlencode',
        'urldecode',
        'rawurlencode',
        'rawurldecode',
        'str_rot13',
        'md5',
        'sha1',
        'crc32',
        'is_array',
        'is_bool',
        'is_float',
        'is_int',
        'is_null',
        'is_numeric',
        'is_object',
        'is_scalar',
        'is_string',
        'array_values',
        'array_key_first',
        'array_key_last',
        'array_keys',
        'array_reverse',
        'array_merge',
        'array_is_list',
        'array_change_key_case',
        'array_slice',
        'array_replace',
        'min',
        'max',
        'abs',
        'ceil',
        'floor',
        'sqrt',
        'sin',
        'cos',
        'tan',
        'deg2rad',
        'rad2deg',
        'is_finite',
        'is_nan',
        'is_infinite',
    ];

    public static function signature(NodeAnalysisContext $context, string $name, int $arity): ?FunctionLikeMetadata
    {
        if ($arity < 1 || !in_array($name, self::NAMES, true) || !BuiltinCall::isBuiltin($context, $name) || !self::available($context->phpVersion, $name, $arity)) {
            return null;
        }

        $function = $context->codebase->getFunction($name);
        if (null === $function || !$function->flags->contains(MetadataFlags::PURE) || [] !== $function->thrownTypes) {
            return null;
        }

        foreach ($function->parameters as $index => $parameter) {
            if ($parameter->flags->contains(MetadataFlags::BY_REFERENCE)) {
                return null;
            }

            if ($parameter->flags->contains(MetadataFlags::VARIADIC)) {
                return $function;
            }

            if ($index >= $arity && !$parameter->flags->contains(MetadataFlags::HAS_DEFAULT)) {
                return null;
            }
        }

        return $arity <= count($function->parameters) ? $function : null;
    }

    // Stub parameters describe current PHP even for older targets.
    private static function available(PHPVersion $version, string $name, int $arity): bool
    {
        return match ($name) {
            'array_is_list' => $version->isAtLeast(PHPVersion::fromParts(8, 1)),
            'array_replace' => $version->isAtLeast(PHPVersion::fromParts(5, 3)),
            'nl2br' => 1 === $arity || $version->isAtLeast(PHPVersion::fromParts(5, 3)),
            'htmlspecialchars', 'htmlentities' => $arity < 4 || $version->isAtLeast(PHPVersion::fromParts(5, 2, 3)),
            'htmlspecialchars_decode' => $version->isAtLeast(PHPVersion::fromParts(5, 1)),
            'array_slice' => $arity < 4 || $version->isAtLeast(PHPVersion::fromParts(5, 0, 2)),
            'ucwords' => 1 === $arity || $version->isAtLeast($version->isAtLeast(PHPVersion::fromParts(5, 5)) ? PHPVersion::fromParts(5, 5, 16) : PHPVersion::fromParts(5, 4, 32)),
            default => true,
        };
    }
}
