<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Message\AbstractMessageRule;
use Sanis\MagoSymfony\Message\Message;

/**
 * A message that ends with a value is not reported, as the value may bring the
 * dot, and neither is a question.
 */
final class ExceptionMessageDotRule extends AbstractMessageRule
{
    protected function code(): string
    {
        return 'exception_message_dot';
    }

    protected function name(): string
    {
        return 'Exception messages end with a dot';
    }

    protected function description(): string
    {
        return 'End the message of an exception with a dot.';
    }

    protected function message(Message $message): iterable
    {
        $last = $message->parts[array_key_last($message->parts) ?? 0] ?? null;
        if (null === $last) {
            return;
        }

        $text = rtrim($last);
        // An indented last line is code that the message quotes.
        if ('' === $text || str_ends_with($text, '?') || 1 === preg_match('/\\.[)"\']*$/D', $text) || 1 === preg_match('/\\n[ \\t]+[^\\n]*$/D', $text)) {
            return;
        }

        yield [$message->node->span, 'End the message with a dot.'];
    }
}
