<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * Runs the Mago binary over a throwaway directory of snippets, with the
 * formatter settings of `config/mago.toml` and this extension.
 */
final class MagoWorkspace
{
    /** `--fix` is repeated because Mago skips fixes that overlap. */
    private const MAXIMUM_PASSES = 6;

    private readonly string $root;

    private readonly string $worker;

    /**
     * @param list<string>          $phpOptions  options for the PHP that runs the worker
     * @param array<string, string> $environment variables the configuration sets for the worker
     */
    public function __construct(
        ?string $worker = null,
        private readonly array $phpOptions = [],
        private readonly array $environment = [],
    ) {
        $this->root = dirname(__DIR__, 2);
        $this->worker = $worker ?? $this->root.'/bin/worker.php';
    }

    /**
     * @param array<array-key, string> $sources
     *
     * @return array<array-key, string> the sources after `mago format`, under the same keys
     */
    public function format(array $sources, string $php): array
    {
        return $this->inDirectory($sources, $php, function (string $directory): void {
            // Snippets that do not parse are left as they are and make `mago` fail.
            $this->mago($directory, ['format']);
        });
    }

    public function sameLayout(string $input, string $expected, string $php): bool
    {
        $formatted = $this->format(['input' => $input, 'expected' => $expected], $php);

        return $formatted['input'] === $formatted['expected'];
    }

    /**
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     *
     * @return array{array<array-key, string>, array<array-key, true>, list<array-key>} first results, fights and formatter-only second passes
     */
    public function fixAndFormat(array $sources, string $php, array $rules, string $settings = ''): array
    {
        $fixed = $this->fix($sources, $php, $rules, [], $settings);
        $first = $this->format($fixed, $php);
        $reports = $this->report($first, $php, $rules, $settings);
        $again = $this->fix($first, $php, $rules, [], $settings);
        $second = $this->format($again, $php);
        $fights = [];
        $extra = [];
        foreach ($first as $key => $source) {
            if ($reports[$key] > 0 || $again[$key] !== $source) {
                $fights[$key] = true;
            } elseif ($second[$key] !== $source) {
                // Mago alone sometimes moves a blank line on its second pass.
                // Only allow this when the rule never edited the original.
                if ($fixed[$key] === $sources[$key]) {
                    $extra[$key] = $second[$key];
                } else {
                    $fights[$key] = true;
                }
            }
        }

        if ([] !== $extra) {
            $reports = $this->report($extra, $php, $rules, $settings);
            $third = $this->format($extra, $php);
            foreach ($extra as $key => $source) {
                if ($reports[$key] > 0 || $third[$key] !== $source) {
                    $fights[$key] = true;
                }
            }
        }

        return [$first, $fights, array_keys($extra)];
    }

    /**
     * Applies the fixes of the given lint rules until nothing changes.
     *
     * By default potentially unsafe and unsafe fixes are applied too, as
     * PHP-CS-Fixer applies Symfony's risky rules.
     *
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     * @param list<string>             $safety   extra `mago lint` flags, empty for safe fixes only
     * @param string                   $settings tables to add to the configuration
     *
     * @return array<array-key, string>
     */
    public function fix(array $sources, string $php, array $rules, array $safety = ['--unsafe'], string $settings = ''): array
    {
        return $this->inDirectory(
            $sources,
            $php,
            function (string $directory) use ($rules, $safety): void {
                // A first pass that changes nothing is already the last one.
                $previous = $this->fingerprint($directory);
                for ($pass = 0; $pass < self::MAXIMUM_PASSES; ++$pass) {
                    $this->mago($directory, ['lint', '--only', implode(',', $rules), '--fix', ...$safety]);

                    $current = $this->fingerprint($directory);
                    if ($current === $previous) {
                        return;
                    }

                    $previous = $current;
                }

                throw new \RuntimeException(sprintf('Fixes of %s do not settle.', implode(', ', $rules)));
            },
            $settings,
        );
    }

    /**
     * Like {@see fix()} for one source, but keeps what each pass writes and allows more of them.
     *
     * @param list<string> $rules
     *
     * @return list<string> the source after each pass that changed it
     */
    public function passes(string $source, string $php, array $rules): array
    {
        $passes = [];
        $this->inDirectory(['Case' => $source], $php, function (string $directory) use ($source, $rules, &$passes): void {
            $previous = $source;
            for ($pass = 0; $pass < 4 * self::MAXIMUM_PASSES; ++$pass) {
                $this->mago($directory, ['lint', '--only', implode(',', $rules), '--fix', '--potentially-unsafe']);

                $current = (string) file_get_contents($directory.'/src/Case.php');
                if ($current === $previous) {
                    return;
                }

                $passes[] = $previous = $current;
            }

            throw new \RuntimeException(sprintf('Fixes of %s do not settle.', implode(', ', $rules)));
        });

        return $passes;
    }

    /**
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     *
     * @return array<array-key, int> how many issues the rules report in each source
     */
    public function report(array $sources, string $php, array $rules, string $settings = ''): array
    {
        return array_map(count(...), $this->lines($sources, $php, $rules, $settings));
    }

    /**
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     *
     * @return array<array-key, list<int>> the line of every issue the rules report in each source
     */
    public function lines(array $sources, string $php, array $rules, string $settings = ''): array
    {
        $lines = array_fill_keys(array_keys($sources), []);
        $this->inDirectory(
            $sources,
            $php,
            function (string $directory) use ($rules, &$lines): void {
                $output = $this->mago(
                    $directory,
                    ['lint', '--only', implode(',', $rules), '--reporting-format', 'emacs'],
                );
                // Parse errors are listed the same way, so only the asked rules are counted.
                $codes = implode('|', array_map(static fn (string $rule): string => preg_quote($rule, '~'), $rules));
                preg_match_all(sprintf('~(?:^|/)src/([^:\n]*?)\.php:(\d+):\d+:\w+ - (?:%s):~m', $codes), $output, $matches);
                foreach ($matches[1] as $match => $name) {
                    $lines[$name][] = (int) $matches[2][$match];
                }
            },
            $settings,
        );

        return $lines;
    }

    /**
     * With the shipped configuration and no `--only`: format, apply fixes,
     * potentially unsafe ones included, until nothing changes, and format
     * again. The README's recipe fixes before it formats.
     *
     * @param array<array-key, string> $sources
     *
     * @return array<array-key, string>
     */
    public function recipe(array $sources, string $php): array
    {
        return $this->inDirectory($sources, $php, function (string $directory): void {
            $this->mago($directory, ['format']);

            $previous = $this->fingerprint($directory);
            for ($pass = 0; $pass < self::MAXIMUM_PASSES; ++$pass) {
                $this->mago($directory, ['lint', '--fix', '--potentially-unsafe']);
                $current = $this->fingerprint($directory);
                if ($current === $previous) {
                    $this->mago($directory, ['format']);

                    return;
                }

                $previous = $current;
            }

            throw new \RuntimeException('Fixes do not settle.');
        });
    }

    /**
     * @param array<array-key, string> $sources
     *
     * @return list<string> the code of every issue the shipped configuration reports, without `--only`
     */
    public function issues(array $sources, string $php): array
    {
        $codes = [];
        $this->inDirectory($sources, $php, function (string $directory) use (&$codes): void {
            $output = $this->mago($directory, ['lint', '--reporting-format', 'emacs']);
            preg_match_all('~\.php:\d+:\d+:\w+ - ([\w/-]+):~', $output, $matches);
            $codes = $matches[1];
        });

        return $codes;
    }

    /** @return list<string> the built-in rules the shipped configuration leaves on */
    public function activeRules(string $php): array
    {
        $rules = [];
        $this->inDirectory(['empty' => "<?php\n"], $php, function (string $directory) use (&$rules): void {
            $output = $this->mago($directory, ['lint', '--list-rules', '--json']);
            // Log lines surround the list.
            $json = (string) strstr($output, "[\n");
            $json = substr($json, 0, (int) strrpos($json, "\n]") + 2);
            /** @var list<array{code: string}> $listed */
            $listed = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
            $rules = array_column($listed, 'code');
        });

        sort($rules);

        return $rules;
    }

    /**
     * Settings that let each rule see only its own directories, so that one run
     * can check many rules, each on its own code. Only for rules of the
     * extension: the recommended file already has a table for built-in ones.
     *
     * @param array<array-key, list<string>> $rules the codes that apply below each directory of `src/`
     */
    public static function keptApart(array $rules): string
    {
        $settings = '';
        foreach (array_unique(array_merge([], ...array_values($rules))) as $code) {
            $elsewhere = [];
            foreach ($rules as $directory => $codes) {
                if (!in_array($code, $codes, true)) {
                    $elsewhere[] = 'src/'.$directory.'/';
                }
            }

            if ([] !== $elsewhere) {
                $settings .= sprintf("\n[linter.rules.\"%s\"]\nexclude = %s\n", $code, json_encode($elsewhere, \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
            }
        }

        return $settings;
    }

    /**
     * Writes the sources and the configuration to a directory, lets `$run` work
     * in it and reads the sources back.
     *
     * @param array<array-key, string> $sources  keys must be usable as relative paths without `.php`
     * @param string                   $settings tables to add to the configuration
     *
     * @return array<array-key, string>
     */
    public function inDirectory(array $sources, string $php, \Closure $run, string $settings = ''): array
    {
        if ([] === $sources) {
            return [];
        }

        $directory = sys_get_temp_dir().'/mago-symfony-'.bin2hex(random_bytes(6));
        mkdir($directory.'/src', 0o777, true);

        try {
            foreach ($sources as $name => $source) {
                $file = $directory.'/src/'.$name.'.php';
                if (!is_dir(dirname($file))) {
                    mkdir(dirname($file), 0o777, true);
                }

                file_put_contents($file, $source);
            }

            file_put_contents($directory.'/mago.toml', self::merged($this->configuration($php), $settings).$this->environmentTable());
            $run($directory);

            $results = [];
            foreach (array_keys($sources) as $name) {
                $results[$name] = (string) file_get_contents($directory.'/src/'.$name.'.php');
            }

            return $results;
        } finally {
            foreach ($this->entries($directory.'/src') as $entry) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }

            @unlink($directory.'/mago.toml');
            rmdir($directory.'/src');
            rmdir($directory);
        }
    }

    private function environmentTable(): string
    {
        $table = [] === $this->environment ? '' : "\n[extension-hosts.symfony-coding-standard.environment]\n";
        foreach ($this->environment as $variable => $value) {
            $table .= sprintf("%s = %s\n", $variable, json_encode($value, \JSON_THROW_ON_ERROR));
        }

        return $table;
    }

    /** TOML allows one table per rule, so added ones take the place of the file's lines. */
    private static function merged(string $configuration, string $settings): string
    {
        preg_match_all('~^\[linter\.rules\."([^"]+)"\]$~m', $settings, $tables);
        foreach ($tables[1] as $code) {
            $configuration = (string) preg_replace(sprintf('~^"%s" = .*\n~m', preg_quote($code, '~')), '', $configuration);
        }

        return $configuration.$settings;
    }

    private function configuration(string $php): string
    {
        $recommended = (string) file_get_contents($this->root.'/config/mago.toml');
        // The recommended file points at the installed package; here it is the repository itself.
        $worker = json_encode([PHP_BINARY, ...$this->phpOptions, $this->worker], JSON_UNESCAPED_SLASHES);
        $recommended = preg_replace('/^command = .*$/m', 'command = '.$worker, $recommended, 1, $count);
        if (1 !== $count) {
            throw new \RuntimeException('config/mago.toml has no extension host command.');
        }

        // At most two workers, so a test run stays small.
        return sprintf("php-version = \"%s\"\nthreads = 2\n\n", $php)."[source]\npaths = [\"src\"]\n\n".str_replace('command = ', "workers = 2\ncommand = ", (string) $recommended);
    }

    /** @param list<string> $arguments */
    public function mago(string $directory, array $arguments): string
    {
        // A file, not a second pipe, so neither stream can block the other.
        $errors = $directory.'/stderr';
        $process = proc_open(
            [PHP_BINARY, $this->root.'/vendor/bin/mago', '--workspace', $directory, ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']],
            $pipes,
            $directory,
        );
        if (false === $process) {
            throw new \RuntimeException('Could not start mago.');
        }

        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        $output .= (string) file_get_contents($errors);
        unlink($errors);

        // 0 is a clean run and 1 means issues or unparsable snippets. Anything
        // else, such as a crashed worker or a broken configuration, would
        // otherwise look like a case that fails.
        if ($status > 1 || $status < 0 || str_contains($output, 'No rules found')) {
            throw new \RuntimeException(sprintf("Running \"mago %s\" exited with %d:\n%s", $arguments[0], $status, $output));
        }

        return $output;
    }

    private function fingerprint(string $directory): string
    {
        $hashes = [];
        foreach ($this->entries($directory.'/src') as $entry) {
            if ($entry->isFile()) {
                $hashes[$entry->getPathname()] = md5_file($entry->getPathname());
            }
        }

        ksort($hashes);

        return implode('', $hashes);
    }

    /** @return \RecursiveIteratorIterator<\RecursiveDirectoryIterator> everything below a directory, children first */
    private function entries(string $directory): \RecursiveIteratorIterator
    {
        return new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
    }
}
