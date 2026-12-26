<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Application;

final class PracticeMap
{
    /** @var array<string, list<Practice>> by section of the page */
    public readonly array $sections;

    public function __construct()
    {
        $this->sections = require dirname(__DIR__, 2).'/map/symfony-best-practices.php';
    }

    /** @return list<Practice> */
    public function practices(): array
    {
        return array_values(array_merge(...array_values($this->sections)));
    }

    /** @return list<string> the findings the preset is expected to make in Symfony Demo */
    public function demoIssues(): array
    {
        $issues = [];
        foreach ($this->practices() as $practice) {
            $issues = [...$issues, ...array_column($practice->demo, 0)];
        }

        sort($issues);

        return $issues;
    }
}
