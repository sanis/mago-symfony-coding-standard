<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * The cases of each fixer, for the preset's options.
 *
 * Start with the upstream expectation when options and whitespace match.
 * Otherwise run the pinned PHP-CS-Fixer with the preset's options on the same
 * input. For php_unit_dedicate_assert, compare against the final assertion
 * names because the extension combines several upstream fixes in one rule.
 */
final class CaseSet
{
    public readonly PhpCsFixerOracle $oracle;

    private readonly CaseExtractor $extractor;

    /** @var array<string, array{cases: array<string, HarnessCase>, tooOld: int, unparsable: int, problems: array<string, string>}> */
    private array $cache = [];

    /** @param array<string, mixed> $options options on top of the preset's, for a run with an option of the extension */
    public function __construct(
        private readonly array $options = [],
        public readonly SymfonyRuleSet $ruleSet = new SymfonyRuleSet(),
    ) {
        $this->oracle = new PhpCsFixerOracle($this->ruleSet);
        $this->extractor = new CaseExtractor();
    }

    /** @return array<string, HarnessCase> by id */
    public function cases(string $fixer): array
    {
        return $this->load($fixer)['cases'];
    }

    /** Upstream data sets for PHP versions below `CaseExtractor::LOWEST_PHP`. */
    public function tooOld(string $fixer): int
    {
        return $this->load($fixer)['tooOld'];
    }

    /** Upstream inputs that no supported PHP version can parse. */
    public function unparsable(string $fixer): int
    {
        return $this->load($fixer)['unparsable'];
    }

    /** @return array<string, string> upstream test methods that assert no code */
    public function problems(string $fixer): array
    {
        return $this->load($fixer)['problems'];
    }

    /** @return array{cases: array<string, HarnessCase>, tooOld: int, unparsable: int, problems: array<string, string>} */
    private function load(string $fixer): array
    {
        if (isset($this->cache[$fixer])) {
            return $this->cache[$fixer];
        }

        $extracted = $this->extractor->extract($this->ruleSet->fixer($fixer));
        $cases = [];
        $seen = [];
        $unparsable = 0;

        foreach ($extracted->cases as $upstream) {
            $input = $upstream->input ?? $upstream->expected;
            $asSymfony =
                $this->ruleSet->isSymfonyWhitespace($upstream->whitespaces)
                && $this->ruleSet->isSymfonyConfiguration($fixer, $upstream->configuration, $this->options);

            try {
                $expected = $asSymfony ? $upstream->expected : $this->oracle->fix($fixer, $input, $upstream->file, $this->options, $upstream->whitespaces['lineEnding'] ?? "\n");
                if ('php_unit_assert_new_names' === $fixer) {
                    // The pinned test misspells both PHPUnit method names.
                    $corrected = strtr($expected, [
                        'assertDirectoryIsNotWriteable(' => 'assertDirectoryIsNotWritable(',
                        'assertFileIsNotWriteable(' => 'assertFileIsNotWritable(',
                    ]);
                    $asSymfony = $asSymfony && $expected === $corrected;
                    $expected = $corrected;
                }

                if ('php_unit_dedicate_assert' === $fixer) {
                    // The internal type fixer has no "long" entry. Symfony normalizes that alias first.
                    if (false !== stripos($input, 'is_long')) {
                        $normalized = $this->oracle->fix('no_alias_functions', $input, $upstream->file);
                        $expected = $this->oracle->fix($fixer, $normalized, $upstream->file);
                    }

                    $expected = $this->oracle->fix('php_unit_dedicate_assert_internal_type', $expected, $upstream->file);
                    $expected = $this->oracle->fix('php_unit_assert_new_names', $expected, $upstream->file);
                    $asSymfony = false;
                }
            } catch (\Throwable) {
                ++$unparsable;

                continue;
            }

            $key = sha1(serialize([$input, $expected, $upstream->relativeFile()]));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $id = $upstream->id();
            $cases[$id] = new HarnessCase($id, $input, $expected, $upstream->minimumPhp, !$asSymfony, $upstream->relativeFile());
        }

        return $this->cache[$fixer] = [
            'cases' => $cases,
            'tooOld' => $extracted->tooOld,
            'unparsable' => $unparsable,
            'problems' => $extracted->problems,
        ];
    }
}
