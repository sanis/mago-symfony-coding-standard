<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * The cases of a data provider in one Mago run per question instead of one per
 * case. Each case sits in a directory only its own rules see. When a run over
 * all of them fails, each case runs alone and so fails with its own message.
 */
final class RuleBatch
{
    /** @var array<string, self> */
    private static array $batches = [];

    /** @var array<string, string> the code, by name */
    private array $sources = [];

    /** @var array<string, list<string>> the rule codes, by directory */
    private array $rules = [];

    /** @var array<string, array<string, string|int>> the answers, by question and name */
    private array $answers = [];

    /** @param iterable<array{string|list<string>, string}> $cases the rules of each case, without `symfony/`, and its code */
    private function __construct(
        iterable $cases,
        private readonly string $php,
    ) {
        foreach ($cases as [$rules, $code]) {
            [$directory, $name, $codes] = self::place($rules, $code);
            $this->rules[$directory] = $codes;
            $this->sources[$name] = $code;
        }
    }

    /**
     * The batch of a test method, built on first use.
     *
     * @param \Closure(): iterable<array{string|list<string>, string}> $cases
     */
    public static function of(string $method, \Closure $cases, string $php = '8.1'): self
    {
        return self::$batches[$method] ??= new self($cases(), $php);
    }

    /**
     * @param string|list<string> $rules
     * @param list<string>        $safety as {@see MagoWorkspace::fix()} takes it
     */
    public function fixed(string|array $rules, string $code, array $safety = ['--unsafe']): string
    {
        return (string) $this->answer(
            'fix '.implode(' ', $safety),
            static fn (MagoWorkspace $mago, array $sources, string $php, array $codes, string $settings): array => $mago->fix($sources, $php, $codes, $safety, $settings),
            $rules,
            $code,
        );
    }

    /**
     * @param string|list<string> $rules
     *
     * @return int how many issues the rules report in the code
     */
    public function reported(string|array $rules, string $code): int
    {
        return (int) $this->answer(
            'report',
            static fn (MagoWorkspace $mago, array $sources, string $php, array $codes, string $settings): array => $mago->report($sources, $php, $codes, $settings),
            $rules,
            $code,
        );
    }

    /**
     * @param \Closure(MagoWorkspace, array<string, string>, string, list<string>, string): array<array-key, string|int> $ask
     * @param string|list<string>                                                                                        $rules
     */
    private function answer(string $question, \Closure $ask, string|array $rules, string $code): string|int
    {
        [, $name, $codes] = self::place($rules, $code);
        if (!isset($this->answers[$question])) {
            try {
                $all = array_values(array_unique(array_merge(...array_values($this->rules))));
                $this->answers[$question] = $ask(new MagoWorkspace(), $this->sources, $this->php, $all, MagoWorkspace::keptApart($this->rules));
            } catch (\RuntimeException) {
                $this->answers[$question] = [];
            }
        }

        return $this->answers[$question][$name] ?? $ask(new MagoWorkspace(), ['Case' => $code], $this->php, $codes, '')['Case'];
    }

    /**
     * @param string|list<string> $rules
     *
     * @return array{string, string, list<string>} the directory, the name and the rule codes of a case
     */
    private static function place(string|array $rules, string $code): array
    {
        $directory = implode('+', (array) $rules);

        return [$directory, $directory.'/'.md5($code), array_map(static fn (string $rule): string => 'symfony/'.$rule, (array) $rules)];
    }
}
