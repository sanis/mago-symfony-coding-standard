<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Stress;

use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * Takes many sources through a series of `mago` runs in one directory and keeps
 * what each step left. A batch that stops a run is split until the source that
 * stops it is found.
 *
 * A step is `['report', arguments]`, `['fix', arguments]`, which repeats until
 * nothing changes, or `['format', []]`.
 */
final class Sandbox
{
    private const PHP = '8.5';

    /** `lint --fix` skips fixes that overlap, so it runs again, but not forever. */
    private const MAXIMUM_PASSES = 6;

    /**
     * @param string $settings tables to add to the configuration
     */
    public function __construct(
        private readonly MagoWorkspace $mago = new MagoWorkspace(),
        private readonly string $settings = '',
    ) {
    }

    /**
     * @param array<string, string>                      $sources by name, a relative path without `.php`
     * @param array<string, array{string, list<string>}> $steps   by label
     */
    public function run(array $sources, array $steps): Outcome
    {
        $outcome = new Outcome();
        if ([] === $sources) {
            return $outcome;
        }

        try {
            $this->mago->inDirectory(
                $sources,
                self::PHP,
                function (string $directory) use ($sources, $steps, $outcome): void {
                    $state = $sources;
                    foreach ($steps as $label => [$kind, $arguments]) {
                        if ('report' === $kind) {
                            $outcome->reports[$label] = $this->issues($this->mago->mago($directory, [...$arguments, '--reporting-format', 'emacs']));

                            continue;
                        }

                        $state = 'fix' === $kind
                            ? $this->fix($directory, $arguments, $state, $label, $outcome)
                            : $this->step($directory, ['format'], $state);
                        $outcome->states[$label] = $state;
                    }
                },
                $this->settings,
            );
        } catch (\RuntimeException $error) {
            if (1 === count($sources)) {
                $outcome = new Outcome();
                $outcome->crashes[array_key_first($sources)] = $error->getMessage();

                return $outcome;
            }

            $half = intdiv(count($sources), 2);
            $outcome = $this->run(array_slice($sources, 0, $half, true), $steps);
            $outcome->add($this->run(array_slice($sources, $half, null, true), $steps));
        }

        return $outcome;
    }

    /**
     * @param list<string>          $arguments
     * @param array<string, string> $state
     *
     * @return array<string, string>
     */
    private function step(string $directory, array $arguments, array $state): array
    {
        $this->mago->mago($directory, $arguments);
        foreach (array_keys($state) as $name) {
            $state[$name] = (string) file_get_contents($directory.'/src/'.$name.'.php');
        }

        return $state;
    }

    /**
     * Runs the fixes until nothing changes. A source a pass leaves alone is
     * done, so only the others go into the next one.
     *
     * @param list<string>          $arguments
     * @param array<string, string> $state
     *
     * @return array<string, string>
     */
    private function fix(string $directory, array $arguments, array $state, string $label, Outcome $outcome): array
    {
        $seen = [];
        $open = $state;
        $previous = [];
        for ($pass = 0; [] !== $open && $pass < self::MAXIMUM_PASSES; ++$pass) {
            $next = $this->step($directory, $arguments, $open);
            foreach ($open as $name => $code) {
                if ($next[$name] === $code) {
                    unlink($directory.'/src/'.$name.'.php');
                    unset($next[$name]);

                    continue;
                }

                $seen[$name][] = md5($code);
                if (in_array(md5($next[$name]), $seen[$name], true)) {
                    $outcome->unsettled[$label][$name] ??= ['cycle', $code, $next[$name]];
                }
            }

            $previous = $open;
            $open = $next;
            $state = array_replace($state, $next);
        }

        foreach ($open as $name => $code) {
            $outcome->unsettled[$label][$name] ??= ['slow', $previous[$name], $code];
        }

        // Everything back in place, for the step that follows.
        foreach ($state as $name => $code) {
            file_put_contents($directory.'/src/'.$name.'.php', $code);
        }

        return $state;
    }

    /** @return array<string, list<array{string, string}>> by name, the code and the line of each issue */
    private function issues(string $output): array
    {
        preg_match_all('~(?:^|/)src/([^:\n]*?)\.php:(\d+:\d+:\w+) - ([\w/-]+): (.*)$~m', $output, $matches, \PREG_SET_ORDER);
        $issues = [];
        foreach ($matches as [, $name, $position, $code, $message]) {
            $issues[$name][] = [$code, "$position $code: $message"];
        }

        return $issues;
    }
}
