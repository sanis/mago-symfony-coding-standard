<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Application;

/** Writes the map of best practices as `docs/symfony-best-practices.md`. */
final class PracticeDocumentation
{
    /** @return array<string, string> the content of every generated file, by path */
    public function files(): array
    {
        return ['docs/symfony-best-practices.md' => $this->page()];
    }

    private function page(): string
    {
        $map = new PracticeMap();
        $practices = $map->practices();
        $counts = array_count_values(array_map(static fn (Practice $practice): string => $practice->coverage->value, $practices));

        $lines = [
            '# Symfony\'s best practices and directory structure',
            '',
            'Every section of <https://symfony.com/doc/current/best_practices.html>, as of',
            'Symfony 8.2, and every directory of its default structure.',
            'Written by `composer docs` from `map/symfony-best-practices.php`.',
            '',
            'Checks named `symfony-app/...` are lint rules, `structure/...` files hold',
            '`mago guard` rules, `twig-...` are rules of `mago twig:lint`, and',
            '`project/...` are checks of `vendor/bin/symfony-project-check`, which reads',
            'files Mago does not. It follows the `bin-dir`, `config-dir`, `public-dir` and',
            '`src-dir` of `composer.json`.',
            '',
            sprintf(
                'Of %d entries: %s.',
                count($practices),
                implode(', ', array_map(
                    static fn (Coverage $coverage): string => ($counts[$coverage->value] ?? 0).' '.$coverage->value,
                    Coverage::cases(),
                )),
            ),
        ];
        foreach ($map->sections as $section => $entries) {
            array_push($lines, '', '## '.$section, '', '| Practice | Coverage | Checked by | Notes |', '| --- | --- | --- | --- |');
            foreach ($entries as $practice) {
                $checks = implode(', ', array_map(static fn (string $check): string => '`'.$check.'`', $practice->checks));
                $lines[] = '| '.implode(' | ', [$practice->title, $practice->coverage->value, $checks, $practice->note]).' |';
            }
        }

        array_push(
            $lines,
            '',
            '## What Mago cannot see',
            '',
            'What the page or the structure asks for that a check could cover, and that',
            'neither Mago nor `symfony-project-check` reads.',
            '',
            '| Practice | A check would have to |',
            '| --- | --- |',
        );
        foreach ($practices as $practice) {
            if ('' !== $practice->needs) {
                $lines[] = '| '.$practice->title.' | '.$practice->needs.' |';
            }
        }

        array_push($lines, '', '## Findings in Symfony Demo', '', 'The preset reports only this in <https://github.com/symfony/demo>:', '');
        foreach ($practices as $practice) {
            foreach ($practice->demo as [$issue, $why]) {
                [$path, $code] = explode(' ', $issue);
                $lines[] = sprintf('- `%s`, `%s`: %s', $path, $code, $why);
            }
        }

        array_push($lines, '', '`symfony-project-check` reports nothing there.');

        return implode("\n", $lines)."\n";
    }
}
