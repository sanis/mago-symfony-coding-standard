<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Message\AbstractMessageRule;
use Sanis\MagoSymfony\Message\Message;

/**
 * A message that starts with a value, a quote or a name such as
 * `json_decode()` is not reported.
 */
final class ExceptionMessageCapitalRule extends AbstractMessageRule
{
    protected function code(): string
    {
        return 'exception_message_capital';
    }

    protected function name(): string
    {
        return 'Exception messages start with a capital';
    }

    protected function description(): string
    {
        return 'Start the message of an exception with a capital letter.';
    }

    protected function message(Message $message): iterable
    {
        // Only a plain word: `json_decode()`, `cURL` or `ext-foo` cannot be capitalized.
        if (1 === preg_match('/^\\s*[a-z]+ /', $message->parts[0] ?? '')) {
            yield [$message->node->span, 'Start the message with a capital letter.'];
        }
    }
}
