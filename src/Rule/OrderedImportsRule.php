<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Imports\AbstractImportRule;
use Sanis\MagoSymfony\Imports\Buffer;
use Sanis\MagoSymfony\Imports\Imports;
use Sanis\MagoSymfony\Imports\Token;

/**
 * PHP-CS-Fixer `ordered_imports` with Symfony's options: classes, functions and
 * constants, each alphabetically.
 *
 * Ported from `OrderedImportsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class OrderedImportsRule extends AbstractImportRule
{
    private const ORDER = ['class', 'function', 'const'];

    protected function fixerName(): string
    {
        return 'ordered_imports';
    }

    protected function name(): string
    {
        return 'Ordered imports';
    }

    protected function message(): string
    {
        return 'Order the imports: classes, functions, then constants, each alphabetically.';
    }

    protected function apply(Buffer $tokens): void
    {
        $namespaces = [];
        $namespace = 0;
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            if ($tokens->is($index, T_NAMESPACE)) {
                $next = $tokens->nextOf($index, ';', '{');
                if ($tokens->is($next, '{')) {
                    $index = (int) $next;
                }

                ++$namespace;
            } elseif ($tokens->is($index, T_USE) && $tokens->hasRole($index, 'import')) {
                $namespaces[$namespace][] = $index;
            }
        }

        foreach (array_reverse($namespaces) as $uses) {
            // Code between two imports keeps them in groups of their own.
            $groups = [[$uses[0]]];
            for ($i = 0, $last = count($uses) - 1; $i < $last; ++$i) {
                $end = $tokens->nextOf($uses[$i], ';', T_CLOSE_TAG);
                if (null !== $end && $tokens->is($end, T_CLOSE_TAG)) {
                    $end = $tokens->nextOf($uses[$i], T_OPEN_TAG);
                }

                if (null === $end || $tokens->next($end) !== $uses[$i + 1]) {
                    $groups[] = [];
                }

                $groups[count($groups) - 1][] = $uses[$i + 1];
            }

            foreach (array_reverse($groups) as $group) {
                $this->sort($tokens, $group);
            }
        }
    }

    /** @param list<int> $uses */
    private function sort(Buffer $tokens, array $uses): void
    {
        /** @var list<array{namespace: string, start: int, end: int, type: string, group: bool}> $imports */
        $imports = [];
        foreach ($uses as $use) {
            $start = $use + 1;
            while ($tokens->is($start, T_WHITESPACE)) {
                ++$start;
            }

            $end = $tokens->nextOf($start, ';', T_CLOSE_TAG);
            if (null === $end) {
                return;
            }

            $grouped = $tokens->hasRole($tokens->previous($end), 'group-close');
            $type = match (true) {
                $tokens->hasRole($start, 'const-import') => 'const',
                $tokens->hasRole($start, 'function-import') => 'function',
                default => 'class',
            };
            $index = 'class' === $type ? $start : (int) $tokens->nextNonWhitespace($start);
            $parts = [];

            while ($index <= $end) {
                if ($index === $end || !$grouped && ',' === $tokens->text($index)) {
                    $imports[] = [
                        'namespace' => $grouped ? $this->sortGroup($parts) : implode('', array_map(static fn (Token $part): string => $part->text, $parts)),
                        'start' => $start,
                        'end' => $index - 1,
                        'type' => $type,
                        'group' => $grouped,
                    ];

                    if ($index === $end) {
                        break;
                    }

                    $parts = [];
                    ++$index;
                    while ($tokens->is($index, ',', T_WHITESPACE)) {
                        ++$index;
                    }

                    $start = $index;

                    continue;
                }

                $parts[] = $tokens->at($index);
                ++$index;
            }
        }

        $sorted = [];
        foreach (self::ORDER as $type) {
            $ofType = array_values(array_filter($imports, static fn (array $import): bool => $import['type'] === $type));
            usort($ofType, fn (array $a, array $b): int => strcasecmp($this->sortKey($a['namespace']), $this->sortKey($b['namespace'])));
            array_push($sorted, ...$ofType);
        }

        // Only the first name of a list says whether it lists classes, functions
        // or constants. PHP-CS-Fixer drops the keyword of a name it moves further
        // back, changing what is imported; the imports are left alone instead.
        foreach ($sorted as $i => $import) {
            if ($i > 0 && ',' === $tokens->text($tokens->previous($imports[$i]['start'])) && $import['type'] !== $sorted[$i - 1]['type']) {
                return;
            }
        }

        // Each import goes where one stood, starting from the end so that the positions before stay right.
        for ($i = count($imports) - 1; $i >= 0; --$i) {
            ['start' => $start, 'end' => $end] = $imports[$i];
            $import = $sorted[$i];
            $code = $import['namespace'];
            if ('class' !== $import['type'] && ',' !== $tokens->text($tokens->previous($start))) {
                $code = $import['type'].' '.$code;
            }

            if ($code !== $tokens->partialCode($start, $end)) {
                $tokens->override($start, $end, ...$this->split($code));
            }

            if ($import['group']) {
                // A group import cannot be part of a list.
                $this->commaToUse($tokens, (int) $tokens->previous($start));
                $close = $tokens->nextOf($start - 1, '}');
                if (null !== $close) {
                    $this->commaToUse($tokens, (int) $tokens->next($close));
                }
            }
        }
    }

    private function sortKey(string $namespace): string
    {
        return str_replace(['\\', '{'], [' ', ''], trim((string) preg_replace('%/\*(.*)\*/%s', '', $namespace)));
    }

    /**
     * The code as tokens, as far as the other rules of this class need them.
     *
     * @return list<Token>
     */
    private function split(string $code): array
    {
        $tokens = [];
        foreach (\PhpToken::tokenize('<?php use '.$code) as $i => $token) {
            if ($i > 2) {
                $tokens[] = new Token($token->id, $token->text);
            }
        }

        return $tokens;
    }

    private function commaToUse(Buffer $tokens, int $index): void
    {
        if ($index >= $tokens->count() || ',' !== $tokens->text($index)) {
            return;
        }

        $tokens->set($index, ';', ord(';'));
        $added = [new Token(T_USE, 'use')];
        if (!$tokens->isWhitespace($index + 1)) {
            $added[] = new Token(T_WHITESPACE, ' ');
        }

        $tokens->insert($index + 1, ...$added);
    }

    /**
     * Sorts the names within the braces of a group.
     *
     * @param list<Token> $parts the tokens of one group import
     */
    private function sortGroup(array $parts): string
    {
        $code = implode('', array_map(static fn (Token $part): string => $part->text, $parts));
        $prefix = '';
        for ($k = 0, $count = count($parts) - 1; $k < $count; ++$k) {
            if ('{' === $parts[$k]->text) {
                $prefix .= '{';

                break;
            }

            $prefix .= $parts[$k]->text;
        }

        $names = [];
        $firstIndent = '';
        $separator = ', ';
        $lastIndent = '';
        $trailingComma = false;
        $count = count($parts) - 1;
        for ($k1 = $k + 1; $k1 < $count; ++$k1) {
            $comment = '';
            $name = '';
            for ($k2 = $k1; ',' !== $parts[$k2]->text && '}' !== $parts[$k2]->text; ++$k2) {
                if (in_array($parts[$k2]->id, [T_COMMENT, T_DOC_COMMENT], true)) {
                    $comment .= $parts[$k2]->text;

                    continue;
                }

                if ('' === $firstIndent && T_WHITESPACE === $parts[$k2]->id && str_contains($parts[$k2]->text, Buffer::LINE_ENDING)) {
                    $lastIndent = Buffer::LINE_ENDING;
                    $firstIndent = Buffer::LINE_ENDING.'    ';
                    $separator = ','.$firstIndent;
                }

                $name .= $parts[$k2]->text;
            }

            $name = trim($name);
            if ('' === $name) {
                $trailingComma = true;

                continue;
            }

            $comment = trim($comment);
            $names[] = '' === $comment ? $name : $name.' '.$comment;
            $k1 = $k2;
        }

        $unsorted = $names;
        sort($names);

        // A group already in order is left as written.
        return $unsorted === $names ? $code : $prefix.$firstIndent.implode($separator, $names).($trailingComma ? ',' : '').$lastIndent.'}';
    }
}
