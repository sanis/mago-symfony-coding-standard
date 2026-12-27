<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Stress;

/** What the steps of a {@see Sandbox} run left, all by label and then by source name. */
final class Outcome
{
    /** @var array<string, array<string, string>> the sources after each step that writes */
    public array $states = [];

    /** @var array<string, array<string, list<array{string, string}>>> the code and line of each issue */
    public array $reports = [];

    /**
     * @var array<string, array<string, array{string, string, string}>> for fixes that did not settle: `cycle`
     *                                                                  or `slow`, then the source before and after the pass that shows it
     */
    public array $unsettled = [];

    /** @var array<string, string> what `mago` said when the source stopped it */
    public array $crashes = [];

    public function add(self $other): void
    {
        foreach ($other->states as $label => $sources) {
            $this->states[$label] = ($this->states[$label] ?? []) + $sources;
        }

        foreach ($other->reports as $label => $issues) {
            $this->reports[$label] = ($this->reports[$label] ?? []) + $issues;
        }

        foreach ($other->unsettled as $label => $sources) {
            $this->unsettled[$label] = ($this->unsettled[$label] ?? []) + $sources;
        }

        $this->crashes += $other->crashes;
    }
}
