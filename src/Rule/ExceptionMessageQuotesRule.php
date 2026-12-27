<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Message\AbstractMessageRule;
use Sanis\MagoSymfony\Message\Message;

/**
 * Backticks are reported anywhere in a message. Single quotes are reported
 * only around a value that goes in, as in `'%s'`: elsewhere they cannot be told
 * from apostrophes and quoted code.
 */
final class ExceptionMessageQuotesRule extends AbstractMessageRule
{
    protected function code(): string
    {
        return 'exception_message_quotes';
    }

    protected function name(): string
    {
        return 'Double quotes in exception messages';
    }

    protected function description(): string
    {
        return 'Quote names in the message of an exception with double quotes.';
    }

    protected function message(Message $message): iterable
    {
        $parts = $message->parts;
        $text = '';
        foreach ($parts as $index => $part) {
            if (null === $part) {
                // `'%s'`, but not in code that the message shows, as in `[get('%s')]`.
                $after = $parts[$index + 1] ?? '';
                if (str_ends_with($text, "'") && str_starts_with($after, "'") && !self::isInCode($text)) {
                    yield [$message->node->span, 'Quote a name with double quotes, not single quotes.'];

                    return;
                }
            } elseif (str_contains($part, '`')) {
                yield [$message->node->span, 'Quote a name with double quotes, not backticks.'];

                return;
            }

            $text .= $part;
        }
    }

    /** Whether the quote that ends `$text` follows an open bracket or an assignment. */
    private static function isInCode(string $text): bool
    {
        foreach (['(' => ')', '[' => ']', '{' => '}'] as $open => $close) {
            if (substr_count($text, $open) > substr_count($text, $close)) {
                return true;
            }
        }

        return 1 === preg_match('/(?:=|=>)\s*\'$/', $text);
    }
}
