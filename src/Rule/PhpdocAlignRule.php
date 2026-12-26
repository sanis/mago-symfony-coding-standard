<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\PhpDoc\AbstractDocBlockRule;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\PhpDoc\Preg;
use Sanis\MagoSymfony\PhpDoc\TypeExpression;
use Sanis\MagoSymfony\Syntax\Tokens;

/**
 * PHP-CS-Fixer `phpdoc_align` as Symfony sets it: the types, names and
 * descriptions of consecutive tags form columns.
 *
 * Ported from `PhpdocAlignFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class PhpdocAlignRule extends AbstractDocBlockRule
{
    private const INDENT = '^(?P<indent>(?:\ {2}|\t)*)\ ?';

    /** The tags that have a name or a signature, so their further lines are indented past it. */
    private const TAGS_WITH_NAME = ['param', 'property', 'method'];

    /** A tagged line: `@param <hint> <$var>`, `@return <hint>` or `@method <hint> <signature>`. */
    private const TAG_LINE =
        '/'
            .self::INDENT
            .'\*\h*@(?J)(?:'
            .'(?P<tag>param|property)\s+(?P<hint>(?:'
            .TypeExpression::REGEX_TYPES
            .')?)\s*(?P<var>(?:&|\.{3})?\$\S+)'
            .'|(?P<tag2>return|throws|type|var)\s+(?P<hint2>(?:'
            .TypeExpression::REGEX_TYPES
            .')?)'
            .'|(?P<tag3>method)(\s+(?P<static>static))?(\s+(?P<hint3>(?:'
            .TypeExpression::REGEX_TYPES
            .')?))\s+(?P<signature>.+\))'
            .')(?:\s+(?P<desc>\V*))\h*\r?$/';

    /** A further line of the text of a tag. */
    private const TEXT_LINE = '/'.self::INDENT.'\*(?!\h?+@)(?:\s+(?P<desc>\V+))(?<!\*\/)\r?$/';

    protected function fixerName(): string
    {
        return 'phpdoc_align';
    }

    protected function name(): string
    {
        return 'PHPDoc align';
    }

    protected function message(): string
    {
        return 'Align the columns of the PHPDoc tags.';
    }

    protected function fix(string $docBlock, int $index, Tokens $tokens, mixed $state): string
    {
        $doc = new DocBlock($docBlock);
        for ($i = 0, $count = count($doc->getLines()); $i < $count; ++$i) {
            $item = $this->parse($doc->getLine($i)->content ?? '', false);
            if (null === $item) {
                continue;
            }

            $start = $i;
            $items = [$item];
            while (true) {
                $line = $doc->getLine(++$i);
                if (null === $line) {
                    // A block that reaches the last line is left as it is.
                    break 2;
                }

                $item = $this->parse($line->content, true);
                if (null === $item) {
                    break;
                }

                $items[] = $item;
            }

            $this->align($doc, $start, $items);
        }

        return $doc->getContent();
    }

    /**
     * @return array{indent: string, tag: string|null, hint: string, var: string, static: string, desc: string}|null
     */
    private function parse(string $line, bool $textToo): ?array
    {
        if (Preg::match(self::TAG_LINE, $line, $matches)) {
            $tag = $matches['tag'] ?? '';
            $hint = $matches['hint'] ?? '';
            $var = $matches['var'] ?? '';
            $static = $matches['static'] ?? '';
            if (($matches['tag2'] ?? '') !== '') {
                [$tag, $hint, $var] = [$matches['tag2'], $matches['hint2'] ?? '', ''];
            }

            if (($matches['tag3'] ?? '') !== '') {
                [$tag, $hint, $var] = [$matches['tag3'], $matches['hint3'] ?? '', $matches['signature'] ?? ''];
                // A lone `static` is the return type.
                if ('' === $hint && '' !== $static) {
                    [$hint, $static] = [$static, ''];
                }
            }

            return [
                'indent' => $matches['indent'] ?? '',
                'tag' => $tag,
                'hint' => trim($hint),
                'var' => $var,
                'static' => $static,
                'desc' => $matches['desc'] ?? '',
            ];
        }

        if ($textToo && Preg::match(self::TEXT_LINE, $line, $matches)) {
            return [
                'indent' => $matches['indent'] ?? '',
                'tag' => null,
                'hint' => '',
                'var' => '',
                'static' => '',
                'desc' => $matches['desc'] ?? '',
            ];
        }

        return null;
    }

    /**
     * Rewrites a run of tagged lines and their further text lines.
     *
     * Lengths are counted in bytes, except for one of the hint, as in PHP-CS-Fixer.
     *
     * @param non-empty-list<array{indent: string, tag: string|null, hint: string, var: string, static: string, desc: string}> $items
     */
    private function align(DocBlock $doc, int $start, array $items): void
    {
        $hasStatic = false;
        $tagMax = $hintMax = $varMax = 0;
        foreach ($items as $item) {
            if (null !== $item['tag']) {
                $hasStatic = $hasStatic || '' !== $item['static'];
                $tagMax = max($tagMax, strlen($item['tag']));
                $hintMax = max($hintMax, strlen($item['hint']));
                $varMax = max($varMax, strlen($item['var']));
            }
        }

        $opening = $items[0];
        foreach ($items as $position => $item) {
            $line = $doc->getLine($start + $position);
            if (null === $line) {
                continue;
            }

            if (null === $item['tag']) {
                if (str_starts_with($item['desc'], '@')) {
                    $line->content = $item['indent'].' * '.$item['desc']."\n";

                    continue;
                }

                $extra = 2;
                if (in_array($opening['tag'], self::TAGS_WITH_NAME, true)) {
                    $extra += $varMax + 1;
                }

                if ($hasStatic) {
                    $extra += 7;
                }

                $line->content =
                    $item['indent']
                    .' * '
                    .('' !== $opening['hint'] ? ' ' : '')
                    .str_repeat(' ', $tagMax + $hintMax + $extra)
                    .$item['desc']
                    ."\n";

                continue;
            }

            $opening = $item;
            $content = $item['indent'].' * @'.$item['tag'];
            $beforeHint = $tagMax - strlen($item['tag']) + 1;
            if ($hasStatic) {
                $content .= str_repeat(' ', $beforeHint).('' !== $item['static'] ? $item['static'] : str_repeat(' ', 6));
                $beforeHint = 1;
            }

            $content .= str_repeat(' ', $beforeHint).$item['hint'];
            if ('' !== $item['var']) {
                $content .= str_repeat(' ', (0 !== $hintMax ? $hintMax : -1) - mb_strlen($item['hint']) + 1).$item['var'];
                if ('' !== $item['desc']) {
                    $content .= str_repeat(' ', $varMax - strlen($item['var']) + 1).$item['desc'];
                }
            } elseif ('' !== $item['desc']) {
                $content .= str_repeat(' ', $hintMax - strlen($item['hint']) + 1).$item['desc'];
            }

            $line->content = $content."\n";
        }
    }
}
