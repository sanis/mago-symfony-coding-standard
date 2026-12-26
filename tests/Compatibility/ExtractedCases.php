<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** Everything one fixer's upstream tests yielded, including what could not be used. */
final class ExtractedCases
{
    /**
     * @param list<UpstreamCase>    $cases
     * @param array<string, string> $problems test methods that threw before asserting code, by name
     * @param int                   $tooOld   data sets for PHP versions below `CaseExtractor::LOWEST_PHP`
     */
    public function __construct(
        public readonly array $cases,
        public readonly array $problems,
        public readonly int $tooOld,
    ) {
    }
}
