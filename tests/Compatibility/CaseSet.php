<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * The cases of each fixer, for Symfony's options.
 *
 * Every input of the upstream tests is used. Where the upstream test ran the
 * fixer with Symfony's options, its expected code is taken as written. Where it
 * used other options or whitespace, the expected code is computed by running
 * the pinned PHP-CS-Fixer with Symfony's options on the same input.
 */
final class CaseSet
{
    public readonly SymfonyRuleSet $ruleSet;

    public readonly PhpCsFixerOracle $oracle;

    private readonly CaseExtractor $extractor;

    /** @var array<string, array{cases: array<string, HarnessCase>, tooOld: int, unparsable: int, problems: array<string, string>}> */
    private array $cache = [];

    /** @param array<string, mixed> $options options on top of Symfony's, for a run with an option of the extension */
    public function __construct(
        private readonly array $options = [],
    ) {
        $this->ruleSet = new SymfonyRuleSet();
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
                $expected = $asSymfony ? $upstream->expected : $this->oracle->fix($fixer, $input, $upstream->file, $this->options);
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
