<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Application;

/**
 * A throwaway project that installs this package under `vendor/` and extends
 * its presets the way the README says.
 */
final class Project
{
    public const PACKAGE = 'vendor/sanis/mago-symfony-coding-standard';

    private readonly string $root;

    /**
     * @param array<string, string> $files    by path in the project
     * @param list<string>          $presets  files of the package's `config/`
     * @param string                $extra    more TOML, after the settings every project has
     * @param list<string>          $packages more packages installed under `vendor/`
     */
    public function __construct(array $files, array $presets, string $extra = '', array $packages = [])
    {
        $this->root = sys_get_temp_dir().'/mago-symfony-app-'.bin2hex(random_bytes(6));
        mkdir($this->root.'/src', 0o777, true);
        mkdir($this->root.'/vendor/sanis', 0o777, true);
        symlink(dirname(__DIR__, 2), $this->root.'/'.self::PACKAGE);
        foreach ($packages as $package) {
            if (!is_dir(dirname($this->root.'/vendor/'.$package))) {
                mkdir(dirname($this->root.'/vendor/'.$package), 0o777, true);
            }

            symlink(dirname(__DIR__, 2).'/vendor/'.$package, $this->root.'/vendor/'.$package);
        }

        foreach ($files as $path => $content) {
            if (!is_dir(dirname($this->root.'/'.$path))) {
                mkdir(dirname($this->root.'/'.$path), 0o777, true);
            }

            file_put_contents($this->root.'/'.$path, $content);
        }

        $extends = array_map(static fn (string $preset): string => self::PACKAGE.'/config/'.$preset, $presets);
        file_put_contents($this->root.'/mago.toml', sprintf(
            "extends = %s\nphp-version = \"8.4\"\n# At most two workers, so a test run stays small.\nthreads = 2\n\n[source]\npaths = [\"src\"%s]\n\n%s\n",
            json_encode($extends, JSON_UNESCAPED_SLASHES),
            is_dir($this->root.'/tests') ? ', "tests"' : '',
            $extra,
        ));
    }

    public function __destruct()
    {
        $entries = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($entries as $entry) {
            // The link to the package goes, never what it points at.
            $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->root);
    }

    public function read(string $path): string
    {
        return (string) file_get_contents($this->root.'/'.$path);
    }

    /**
     * What a `mago` command reports.
     *
     * @return list<string> one `path code` for every issue, sorted
     */
    public function issues(string ...$command): array
    {
        $output = implode('', $this->mago(...[...$command, '--reporting-format', 'emacs']));
        preg_match_all('~^(?:.*?/)?((?:src|tests|templates)/[^:\n]+):\d+:\d+:\w+ - ([\w/-]+):~m', $output, $matches, PREG_SET_ORDER);
        $issues = array_map(static fn (array $match): string => $match[1].' '.$match[2], $matches);
        sort($issues);

        return $issues;
    }

    /** @return array<string, mixed> the configuration Mago resolves for the project */
    public function config(): array
    {
        return json_decode($this->mago('config')[0], true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array{string, string} what Mago writes to its output and error streams */
    public function mago(string ...$arguments): array
    {
        // A file, not a second pipe, so neither stream can block the other.
        $errors = $this->root.'/stderr';
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2).'/vendor/bin/mago', '--workspace', $this->root, ...array_values($arguments)],
            [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']],
            $pipes,
            $this->root,
        );
        if (false === $process) {
            throw new \RuntimeException('Could not start mago.');
        }

        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        $messages = (string) file_get_contents($errors);
        unlink($errors);

        // 0 is a clean run and 1 means issues. Anything else is a broken configuration or worker.
        if ($status > 1 || $status < 0 || str_contains($output.$messages, 'No rules found')) {
            throw new \RuntimeException(sprintf("Running \"mago %s\" exited with %d:\n%s", implode(' ', $arguments), $status, $output.$messages));
        }

        return [$output, $messages];
    }
}
