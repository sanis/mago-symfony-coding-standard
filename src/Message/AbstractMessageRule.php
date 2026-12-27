<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Message;

use Mago\Sdk\Span;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Syntax\AbstractReportRule;

/** A rule about the messages of exceptions, see {@see Messages}. */
abstract class AbstractMessageRule extends AbstractReportRule
{
    final protected function reports(SourceFile $file): iterable
    {
        foreach (Messages::of($file) as $message) {
            yield from $this->message($message);
        }
    }

    /** @return iterable<array{Span, string}> */
    abstract protected function message(Message $message): iterable;
}
