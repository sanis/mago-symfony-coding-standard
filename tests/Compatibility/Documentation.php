<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use Sanis\MagoSymfony\SymfonyExtension;

/**
 * Writes the rule map and the coverage numbers as Markdown: `docs/rules/`, one
 * file per group, `docs/sets/`, one per preset, `docs/symfony-page.md`, and the block between
 * the coverage markers of the README.
 */
final class Documentation
{
    private const START = '<!-- coverage:start, written by `composer docs` -->';
    private const END = '<!-- coverage:end -->';

    private readonly string $root;

    /** @var list<RuleMap> the Symfony map followed by the optional presets */
    private readonly array $maps;

    /** @var array<string, Coverage> */
    private array $coverage = [];

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
        $this->maps = RuleMap::all();

        $known = new KnownFailures();
        foreach ($this->maps as $map) {
            foreach ($map->entries as $fixer => $entry) {
                $this->coverage[$fixer] = Coverage::of($fixer, $entry, $map->cases(), $known);
            }
        }
    }

    /** @return array<string, Coverage> by fixer */
    public function coverage(): array
    {
        return $this->coverage;
    }

    /** @return array<string, string> the content of every generated file, by path */
    public function files(): array
    {
        $files = [];
        foreach ($this->maps as $map) {
            $harness = new Harness($map->cases(), $map, $map->workspace());
            $formatter = array_filter($map->entries, static fn (Entry $entry): bool => Status::Formatter === $entry->status);
            $harness->failuresOfEach(array_keys($formatter));

            $folder = null === $map->preset ? 'rules' : 'sets';
            foreach ($map->groups as $group => $entries) {
                $files['docs/'.$folder.'/'.$group.'.md'] = $this->group($group, array_keys($entries), $harness, $map);
            }
        }

        $files['docs/symfony-page.md'] = $this->page();

        // Analyzer plugins have no fixer cases and do not enter the coverage totals.
        $checks = require $this->root.'/map/static-checks.php';
        foreach (SymfonyExtension::create()->analyzerPlugins as $plugin) {
            $definition = $plugin->getDefinition();
            $id = $definition->identifier;
            [$code, $reference, $notes] = $checks[$id];
            $files['docs/analysis/'.$code.'.md'] = implode("\n", [
                '# '.$definition->name,
                '',
                'Written by `composer docs` from `map/static-checks.php`.',
                '',
                'Enable `'.$id.'/'.$code.'` with the [static checks preset](../../README.md#optional-static-checks)',
                'or add this plugin to your analyzer configuration.',
                '',
                '```toml',
                '[analyzer]',
                'plugins = ["'.$id.'"]',
                '```',
                '',
                $notes,
                '',
                'See also PHPStan’s [`'.$reference.'`](https://phpstan.org/error-identifiers/'.$reference.').',
                '',
            ]);
        }

        $readme = (string) file_get_contents($this->root.'/README.md');
        $pattern = sprintf('~%s.*?%s~s', preg_quote(self::START, '~'), preg_quote(self::END, '~'));
        $block = self::START."\n\n".$this->summary()."\n".self::END;
        $updated = preg_replace_callback($pattern, static fn (): string => $block, $readme, 1, $count);
        if (1 !== $count) {
            throw new \RuntimeException('README.md has lost its coverage markers.');
        }

        $files['README.md'] = (string) $updated;

        return $files;
    }

    /** @param list<string> $fixers */
    private function group(string $group, array $fixers, Harness $harness, RuleMap $map): string
    {
        $folder = null === $map->preset ? 'fixers' : 'sets';
        $optionsLabel = match ($map->preset) {
            null => "Symfony's options",
            'header' => 'Example options',
            default => 'Preset options',
        };
        $lines = [
            '# Rules: '.str_replace('_', ' ', $group),
            '',
            sprintf('Written by `composer docs` from `map/%s/%s.php` and the harness results.', $folder, $group),
            '',
            '"Cases" counts the upstream cases in which the code has to change, and how',
            'many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that',
            'was already right is changed or reported, or code that parsed no longer',
            'does.',
            '',
            '| PHP-CS-Fixer rule | '.$optionsLabel.' | Coverage | Done by | Cases | Damaged | Notes |',
            '| --- | --- | --- | --- | --- | --- | --- |',
        ];
        sort($fixers);
        foreach ($fixers as $fixer) {
            $coverage = $this->coverage[$fixer];
            $options = $map->cases()->ruleSet->declaredOptions($fixer);
            $note = $coverage->entry->note;
            $differences = $harness->differences($fixer);
            if ($differences > 0) {
                $note = trim($note.' '.sprintf('Formatted results differ in %d passing %s.', $differences, 1 === $differences ? 'case' : 'cases'));
            }

            $lines[] =
                '| '
                .implode(' | ', [
                    '`'.$fixer.'`',
                    [] === $options ? '' : '`'.str_replace('|', '\\|', (string) json_encode($options, JSON_UNESCAPED_SLASHES)).'`',
                    $coverage->category,
                    $this->mechanism($coverage->entry),
                    null === $coverage->passed ? (string) $coverage->total : $coverage->passed.' of '.$coverage->total,
                    0 === $coverage->damaged ? '' : (string) $coverage->damaged,
                    str_replace('|', '\\|', $note),
                ])
                .' |';
        }

        return implode("\n", $lines)."\n";
    }

    private function mechanism(Entry $entry): string
    {
        $rules = implode(', ', array_map(static fn (string $rule): string => '`'.$rule.'`', $entry->rules));
        $mechanism = match ($entry->status) {
            Status::Formatter => '' === $rules ? 'formatter' : $rules.' then formatter',
            Status::Builtin => $rules.($entry->fixes ? '' : ' (no exact fix)'),
            Status::Extension => $entry->fixes ? 'this extension' : $rules.' (no fix)',
            Status::Planned, Status::Omitted, Status::Impossible => '',
        };
        if ($entry->potentiallyUnsafe) {
            $mechanism .= ', needs `--potentially-unsafe`';
        }

        return null === $entry->php ? $mechanism : $mechanism.', PHP '.$entry->php.'+';
    }

    private function page(): string
    {
        $lines = [
            '# The Symfony coding standard page',
            '',
            'Every requirement of <https://symfony.com/doc/current/contributing/code/standards.html>.',
            'Written by `composer docs` from `map/symfony-page.php`.',
        ];
        foreach ((new PageMap())->sections as $section => $items) {
            array_push($lines, '', '## '.$section, '', '| Requirement | Coverage | Done by | Notes |', '| --- | --- | --- | --- |');
            foreach ($items as $item) {
                $by = null === $item->own
                    ? implode(', ', array_map(
                        fn (string $fixer): string => sprintf('`%s` (%s)', $fixer, $this->coverage[$fixer]->category),
                        $item->fixers,
                    ))
                    : $this->mechanism($item->own);
                $lines[] = '| '.implode(' | ', [$item->requirement, $this->pageCategory($item), $by, $item->note]).' |';
            }
        }

        return implode("\n", $lines)."\n";
    }

    /** Page requirements that PHP-CS-Fixer does not check are never "done" by reporting alone. */
    public function pageCategory(PageItem $item): string
    {
        if (null !== $item->own) {
            return match ($item->own->status) {
                Status::Planned => Coverage::NEEDS_RULE,
                Status::Impossible => Coverage::IMPOSSIBLE,
                default => $item->inPart ? Coverage::PARTIAL : ($item->own->fixes ? Coverage::DONE : 'reported'),
            };
        }

        $categories = array_unique(array_map(fn (string $fixer): string => $this->coverage[$fixer]->category, $item->fixers));
        if (1 === count($categories) && !$item->inPart) {
            return reset($categories);
        }

        return Coverage::PARTIAL;
    }

    private function summary(): string
    {
        $symfony = $this->maps[0];
        $base = array_intersect_key($this->coverage, $symfony->entries);
        $mechanisms = [
            'by the formatter alone' => static fn (Entry $entry): bool => Status::Formatter === $entry->status && [] === $entry->rules,
            'by this extension then the formatter' => static fn (Entry $entry): bool => Status::Formatter === $entry->status && [] !== $entry->rules,
            'by built-in Mago rules' => static fn (Entry $entry): bool => Status::Builtin === $entry->status,
            'by this extension' => static fn (Entry $entry): bool => Status::Extension === $entry->status,
        ];
        $lines = [
            sprintf('PHP-CS-Fixer\'s `@Symfony` and `@Symfony:risky` sets resolve to %d rules.', count($base)),
            '',
            '| Coverage | Rules |',
            '| --- | --- |',
        ];
        foreach (Coverage::ALL as $category) {
            $in = array_filter($base, static fn (Coverage $coverage): bool => $coverage->category === $category);
            if ([] === $in) {
                continue;
            }

            $detail = [];
            foreach ($mechanisms as $name => $matches) {
                $count = count(array_filter($in, static fn (Coverage $coverage): bool => $matches($coverage->entry)));
                if ($count > 0) {
                    $detail[] = $count.' '.$name;
                }
            }

            $planned = count(array_filter($in, static fn (Coverage $coverage): bool => Status::Planned === $coverage->entry->status));
            if (Coverage::NEEDS_RULE === $category) {
                $detail = [sprintf('%d with nothing yet, %d covered in part', $planned, count($in) - $planned)];
            }

            $lines[] = sprintf(
                '| %s | %d%s |',
                $category,
                count($in),
                [] === $detail || Coverage::IMPOSSIBLE === $category ? '' : ' ('.implode(', ', $detail).')',
            );
        }

        $page = (new PageMap())->items();
        $counts = array_count_values(array_map($this->pageCategory(...), $page));
        $nothingYet = count(array_filter(
            $page,
            fn (PageItem $item): bool => (
                Coverage::NEEDS_RULE === $this->pageCategory($item)
                && [] === array_filter($item->fixers, fn (string $fixer): bool => Status::Planned !== $this->coverage[$fixer]->entry->status)
            ),
        ));
        $parts = [];
        $labels = [
            Coverage::DONE => 'done',
            Coverage::PARTIAL => 'partial',
            'reported' => 'reported without a fix',
            Coverage::NEEDS_RULE => sprintf(
                'needing an extension rule (%d with nothing yet, %d covered in part)',
                $nothingYet,
                ($counts[Coverage::NEEDS_RULE] ?? 0) - $nothingYet,
            ),
            Coverage::IMPOSSIBLE => 'not possible',
        ];
        foreach ($labels as $category => $label) {
            $parts[] = sprintf('%d %s', $counts[$category] ?? 0, $label);
        }

        $tooOld = 0;
        $unparsable = 0;
        foreach (array_keys($base) as $fixer) {
            $tooOld += $symfony->cases()->tooOld($fixer);
            $unparsable += $symfony->cases()->unparsable($fixer);
        }

        array_push(
            $lines,
            '',
            sprintf(
                'Not run: %d upstream cases written for PHP older than %s, %d whose code PHP 8.5 cannot parse, and the upstream tests for `short_open_tag`, which would depend on the machine\'s `php.ini`.',
                $tooOld,
                CaseExtractor::LOWEST_PHP,
                $unparsable,
            ),
            '',
            sprintf('Of the %d requirements on Symfony\'s coding standard page: %s.', count($page), implode(', ', $parts)),
            '',
            'Rule by rule: [docs/rules](docs/rules) and [docs/symfony-page.md](docs/symfony-page.md).',
        );

        foreach ($this->maps as $map) {
            if (null === $map->preset) {
                continue;
            }

            if ('header' === $map->preset) {
                $lines[] = '';
                $lines[] = 'The optional [file header rule](docs/sets/header.md) uses the text you configure.';

                continue;
            }

            $extra = array_intersect_key($this->coverage, $map->entries);
            $counts = array_count_values(array_column($extra, 'category'));
            $parts = [];
            foreach (Coverage::ALL as $category) {
                if (isset($counts[$category])) {
                    $label = Coverage::NEEDS_RULE === $category && $counts[$category] > 1 ? 'need an extension rule' : $category;
                    $parts[] = $counts[$category].' '.$label;
                }
            }

            $lines[] = '';
            $added = count($extra) - ($counts[Status::Omitted->value] ?? 0);
            $lines[] = sprintf('[%1$s](docs/sets/%1$s.md) adds %2$d rules (%3$s).', $map->preset, $added, implode(', ', $parts));
        }

        return implode("\n", $lines)."\n";
    }
}
