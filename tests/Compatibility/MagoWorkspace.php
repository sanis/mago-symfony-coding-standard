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

    public function __construct(?string $worker = null)
    {
        $this->root = dirname(__DIR__, 2);
        $this->worker = $worker ?? $this->root . '/bin/worker.php';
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

    /**
     * Applies the fixes of the given lint rules until nothing changes.
     *
     * By default potentially unsafe and unsafe fixes are applied too, as
     * PHP-CS-Fixer applies Symfony's risky rules.
     *
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     * @param list<string>             $safety extra `mago lint` flags, empty for safe fixes only
     *
     * @return array<array-key, string>
     */
    public function fix(array $sources, string $php, array $rules, array $safety = ['--unsafe']): array
    {
        return $this->inDirectory($sources, $php, function (string $directory) use ($rules, $safety): void {
            $previous = null;
            for ($pass = 0; $pass < self::MAXIMUM_PASSES; ++$pass) {
                $this->mago($directory, ['lint', '--only', implode(',', $rules), '--fix', ...$safety]);

                $current = $this->fingerprint($directory);
                if ($current === $previous) {
                    return;
                }

                $previous = $current;
            }

            throw new \RuntimeException(sprintf('Fixes of %s do not settle.', implode(', ', $rules)));
        });
    }

    /**
     * @param array<array-key, string> $sources
     * @param list<string>             $rules
     *
     * @return array<array-key, int> how many issues the rules report in each source
     */
    public function report(array $sources, string $php, array $rules): array
    {
        $counts = array_fill_keys(array_keys($sources), 0);
        $this->inDirectory($sources, $php, function (string $directory) use ($rules, &$counts): void {
            $output = $this->mago(
                $directory,
                ['lint', '--only', implode(',', $rules), '--reporting-format', 'emacs'],
            );
            // Parse errors are listed the same way, so only the asked rules are counted.
            $codes = implode('|', array_map(static fn (string $rule): string => preg_quote($rule, '~'), $rules));
            preg_match_all(sprintf('~(?:^|/)src/([\w-]+)\.php:\d+:\d+:\w+ - (?:%s):~m', $codes), $output, $matches);
            foreach ($matches[1] as $name) {
                ++$counts[$name];
            }
        });

        return $counts;
    }

    /**
     * @param array<array-key, string> $sources keys must be usable as file names
     *
     * @return array<array-key, string>
     */
    private function inDirectory(array $sources, string $php, \Closure $run): array
    {
        if ($sources === []) {
            return [];
        }

        $directory = sys_get_temp_dir() . '/mago-symfony-' . bin2hex(random_bytes(6));
        mkdir($directory . '/src', 0o777, true);

        try {
            foreach ($sources as $name => $source) {
                file_put_contents($directory . '/src/' . $name . '.php', $source);
            }

            file_put_contents($directory . '/mago.toml', $this->configuration($php));
            $run($directory);

            $results = [];
            foreach (array_keys($sources) as $name) {
                $results[$name] = (string) file_get_contents($directory . '/src/' . $name . '.php');
            }

            return $results;
        } finally {
            foreach (glob($directory . '/src/*.php') ?: [] as $file) {
                unlink($file);
            }

            @unlink($directory . '/mago.toml');
            rmdir($directory . '/src');
            rmdir($directory);
        }
    }

    private function configuration(string $php): string
    {
        $recommended = (string) file_get_contents($this->root . '/config/mago.toml');
        // The recommended file points at the installed package; here it is the repository itself.
        $worker = json_encode([PHP_BINARY, $this->worker], JSON_UNESCAPED_SLASHES);
        $recommended = preg_replace('/^command = .*$/m', 'command = ' . $worker, $recommended, 1, $count);
        if ($count !== 1) {
            throw new \RuntimeException('config/mago.toml has no extension host command.');
        }

        // At most two workers, so a test run stays small.
        return sprintf("php-version = \"%s\"\nthreads = 2\n\n", $php)
            . "[source]\npaths = [\"src\"]\n\n"
            . str_replace('command = ', "workers = 2\ncommand = ", (string) $recommended);
    }

    /** @param list<string> $arguments */
    private function mago(string $directory, array $arguments): string
    {
        $process = proc_open(
            [PHP_BINARY, $this->root . '/vendor/bin/mago', '--workspace', $directory, ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            $directory,
        );
        if ($process === false) {
            throw new \RuntimeException('Could not start mago.');
        }

        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);

        // 0 is a clean run and 1 means issues or unparsable snippets. Anything
        // else, such as a crashed worker or a broken configuration, would
        // otherwise look like a case that fails.
        if ($status > 1 || $status < 0 || str_contains($output, 'No rules found')) {
            throw new \RuntimeException(sprintf("mago %s exited with %d:\n%s", $arguments[0], $status, $output));
        }

        return $output;
    }

    private function fingerprint(string $directory): string
    {
        $hashes = [];
        foreach (glob($directory . '/src/*.php') ?: [] as $file) {
            $hashes[] = md5_file($file);
        }

        return implode('', $hashes);
    }
}
