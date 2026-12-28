<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Stress;

use Mago\Sdk\Linter\Rule;
use Sanis\MagoSymfony\SymfonyExtension;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;

/**
 * Every difference between the extension at a git ref and the one in the
 * working copy over the same {@see Inputs}: what they report, what their safe
 * and their potentially unsafe fixes write, and what the formatter then does.
 * Both run with the working copy's configuration and dependencies.
 */
final class AgainstCheck
{
    /** So that no run holds too much at once. */
    private const RULES_PER_RUN = 12;

    private const SOURCES_PER_RUN = 10_000;

    /** @param list<string> $fixers the rules to compare, without `symfony/` */
    public function __construct(
        private readonly string $ref,
        private readonly array $fixers,
        private readonly Inputs $inputs,
    ) {
    }

    /**
     * @return array<string, list<array{string, string}>> by what ran, each differing input and how it differs
     */
    public function differences(\Closure $progress): array
    {
        $directory = sys_get_temp_dir().'/mago-symfony-ref-'.bin2hex(random_bytes(6));
        mkdir($directory);

        try {
            return $this->compare(new MagoWorkspace(self::export($this->ref, $directory), preset: $this->inputs->presets), self::rulesIn($directory), $progress);
        } finally {
            self::remove($directory);
        }
    }

    /**
     * @param list<string> $then the rules the ref has, without `symfony/`
     *
     * @return array<string, list<array{string, string}>>
     */
    private function compare(MagoWorkspace $before, array $then, \Closure $progress): array
    {
        $differences = [];
        $fixers = array_values(array_intersect($this->fixers, $then));
        foreach (array_diff($this->fixers, $then) as $fixer) {
            $differences[$fixer][] = ['', "    not a rule at the ref\n"];
        }

        foreach (array_diff($then, self::codes(SymfonyExtension::rules())) as $fixer) {
            $differences[$fixer][] = ['', "    a rule at the ref, no longer one\n"];
        }

        foreach (array_chunk($fixers, self::RULES_PER_RUN) as $number => $chunk) {
            $progress(sprintf('each rule alone, %d of %d', min(($number + 1) * self::RULES_PER_RUN, count($fixers)), count($fixers)));
            $sources = [];
            $codes = [];
            foreach ($chunk as $fixer) {
                $sources += $this->inputs->ofRule[$fixer] ?? [];
                $codes[$fixer] = ['symfony/'.$fixer];
            }

            $lint = ['lint', '--only', implode(',', array_merge(...array_values($codes)))];
            foreach ($this->run($before, $sources, $lint, MagoWorkspace::keptApart($codes)) as $name => $difference) {
                $differences[explode('/', $name, 2)[0]][] = $difference;
            }
        }

        $sources = [] === $fixers ? [] : $this->inputs->common;
        foreach (array_chunk($sources, self::SOURCES_PER_RUN, true) as $number => $chunk) {
            $progress(sprintf('all rules together, %d of %d inputs', min(($number + 1) * self::SOURCES_PER_RUN, count($sources)), count($sources)));
            foreach ($this->run($before, $chunk, ['lint'], '') as $difference) {
                $differences['all rules together'][] = $difference;
            }
        }

        return $differences;
    }

    /**
     * @param array<string, string> $sources
     * @param list<string>          $lint
     *
     * @return array<string, array{string, string}> by name, the input and how it differs
     */
    private function run(MagoWorkspace $before, array $sources, array $lint, string $settings): array
    {
        $steps = [
            'report' => ['report', $lint],
            'safe fixes' => ['fix', [...$lint, '--fix']],
            'potentially unsafe fixes' => ['fix', [...$lint, '--fix', '--potentially-unsafe']],
            'format' => ['format', []],
        ];
        $old = (new Sandbox($before, $settings))->run($sources, $steps);
        $new = (new Sandbox(new MagoWorkspace(preset: $this->inputs->presets), $settings))->run($sources, $steps);
        $differences = [];
        foreach ($sources as $name => $input) {
            $difference = self::difference($old, $new, $name);
            if (null !== $difference) {
                $differences[$name] = [$input, sprintf("    %s\n    input %s\n", $this->inputs->families[$name], self::shown($input, null)).$difference];
            }
        }

        return $differences;
    }

    /** The first step the two disagree at. */
    private static function difference(Outcome $old, Outcome $new, string $name): ?string
    {
        if (isset($old->crashes[$name]) || isset($new->crashes[$name])) {
            return isset($old->crashes[$name], $new->crashes[$name])
                ? null
                : sprintf("    stops the lint run %s\n", isset($new->crashes[$name]) ? 'now' : 'at the ref only');
        }

        $said = static function (Outcome $outcome) use ($name): array {
            $lines = array_column($outcome->reports['report'][$name] ?? [], 1);
            sort($lines);

            return $lines;
        };
        if ($said($old) !== $said($new)) {
            return sprintf(
                "    only at the ref: %s\n    only now:        %s\n",
                implode('; ', array_diff($said($old), $said($new))),
                implode('; ', array_diff($said($new), $said($old))),
            );
        }

        foreach (['safe fixes', 'potentially unsafe fixes', 'format'] as $step) {
            $before = $old->states[$step][$name];
            $after = $new->states[$step][$name];
            $unsettled = ($old->unsettled[$step][$name][0] ?? null) !== ($new->unsettled[$step][$name][0] ?? null);
            if ($before !== $after || $unsettled) {
                // Both from the same place, a little before where they part.
                $from = max(0, strspn($before ^ $after, "\0") - 60);

                return sprintf("    %s\n    at the ref %s\n    now        %s\n", $step, self::shown($before, $from), self::shown($after, $from));
            }
        }

        return null;
    }

    /** The code on one line, shortened, from the given byte or in full from the start. */
    private static function shown(string $code, ?int $from): string
    {
        return mb_strimwidth(str_replace(["\r", "\n", "\t"], ['␍', '⏎', '→'], mb_scrub(substr($code, $from ?? 0))), 0, 200, '…');
    }

    /** Puts the extension of the ref in the directory and returns a worker that loads it. */
    public static function export(string $ref, string $directory): string
    {
        $root = dirname(__DIR__, 2);
        $archive = $directory.'/ref.tar';
        foreach ([['git', '-C', $root, 'archive', '--output='.$archive, $ref, '--', 'bin', 'src'], ['tar', '-x', '-f', $archive, '-C', $directory]] as $command) {
            exec(implode(' ', array_map(escapeshellarg(...), $command)), result_code: $status);
            if (0 !== $status) {
                throw new \RuntimeException(sprintf('Could not read the extension at %s.', $ref));
            }
        }

        // The ref's own classes come before the working copy's, which the shared autoloader knows.
        file_put_contents($directory.'/loader.php', sprintf(<<<'PHP'
            <?php

            require %s;

            spl_autoload_register(static function (string $class): void {
                $file = __DIR__.'/src/'.str_replace('\\', '/', substr($class, strlen('Sanis\\MagoSymfony\\'))).'.php';
                if (str_starts_with($class, 'Sanis\\MagoSymfony\\') && is_file($file)) {
                    require $file;
                }
            }, prepend: true);

            PHP, var_export($root.'/vendor/autoload.php', true)));
        file_put_contents($directory.'/worker.php', "<?php\n\nrequire __DIR__.'/loader.php';\nrequire __DIR__.'/bin/worker.php';\n");

        return $directory.'/worker.php';
    }

    /**
     * @param list<Rule> $rules
     *
     * @return list<string> their names, without `symfony/`
     */
    public static function codes(array $rules): array
    {
        return array_map(static fn (Rule $rule): string => substr($rule->getDefinition()->code, strlen('symfony/')), $rules);
    }

    /** @return list<string> the rules of the extension that was put in the directory, without `symfony/` */
    private static function rulesIn(string $directory): array
    {
        // Its own process, as both extensions have the same class names.
        $list = 'require $argv[1]; foreach (Sanis\\MagoSymfony\\SymfonyExtension::rules() as $rule) { echo substr($rule->getDefinition()->code, 8), "\\n"; }';
        exec(implode(' ', array_map(escapeshellarg(...), [\PHP_BINARY, '-d', 'error_reporting=0', '-r', $list, $directory.'/loader.php'])), $rules, $status);
        if (0 !== $status || [] === $rules) {
            throw new \RuntimeException('Could not list the rules of the extension at the ref.');
        }

        return $rules;
    }

    private static function remove(string $directory): void
    {
        $entries = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($entries as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($directory);
    }
}
