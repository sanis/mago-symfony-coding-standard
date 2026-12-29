<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpUnit;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\Tokens;

/** PHPUnit attributes of a declaration, including grouped and imported names. */
final class TestAttributes
{
    public const PREFIX = 'PHPUnit\Framework\Attributes\\';
    public const DATA_SOURCES = ['DataProvider', 'DataProviderExternal', 'TestWith', 'TestWithJson'];

    private function __construct()
    {
    }

    /** @return iterable<int, string> short names by name token */
    public static function between(Tokens $tokens, SourceFile $file, int $first, int $keyword): iterable
    {
        for ($i = $first; $i < $keyword; ++$i) {
            if (!$tokens->is($i, T_ATTRIBUTE)) {
                continue;
            }

            $end = $tokens->blockEnd($i) ?? $keyword;
            for ($j = $tokens->next($i); null !== $j && $j < $end; $j = $tokens->next($j)) {
                if ($tokens->is($j, '(')) {
                    $j = $tokens->blockEnd($j) ?? $end;

                    continue;
                }

                if ($tokens->is($j, ',')) {
                    continue;
                }

                $token = $tokens->all[$j];
                $resolved = $file->getResolvedName(new Span($token->pos, $token->pos + strlen($token->text)));
                $name = ltrim($resolved->name ?? $token->text, '\\');
                if (str_starts_with($name, self::PREFIX)) {
                    yield $j => substr($name, strlen(self::PREFIX));
                }
            }

            $i = $end;
        }
    }
}
