<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project;

/** `vendor/bin/symfony-project-check`. */
final class Command
{
    private const CLEAN = 0;
    private const PROBLEMS = 1;
    private const CANNOT_RUN = 2;

    /**
     * @param resource $output
     * @param resource $errors
     */
    public function __construct(
        private readonly mixed $output,
        private readonly mixed $errors,
    ) {
    }

    /**
     * Every `*Check.php` class in `Check/`.
     *
     * @return array<string, CheckInterface> by id
     */
    public static function checks(): array
    {
        $files = scandir(__DIR__.'/Check');
        $checks = [];
        foreach (false === $files ? [] : $files as $file) {
            if (!str_ends_with($file, 'Check.php')) {
                continue;
            }

            /** @var class-string<CheckInterface> $class */
            $class = __NAMESPACE__.'\\Check\\'.basename($file, '.php');
            $check = new $class();
            $checks[$check->id()] = $check;
        }

        ksort($checks);

        return $checks;
    }

    /**
     * @param list<string> $arguments what follows the command's name
     *
     * @return int the exit code
     */
    public function run(array $arguments): int
    {
        $checks = self::checks();
        $usage = sprintf(
            "Usage: symfony-project-check [--skip=<check>]... [<path>]\n\nChecks: %s\n",
            implode(', ', array_keys($checks)),
        );

        $path = null;
        foreach ($arguments as $argument) {
            if ('--help' === $argument || '-h' === $argument) {
                fwrite($this->output, $usage);

                return self::CLEAN;
            }

            if (str_starts_with($argument, '--skip=')) {
                $id = substr($argument, strlen('--skip='));
                if (!isset(self::checks()[$id])) {
                    return $this->fail(sprintf("There is no check \"%s\".\n\n%s", $id, $usage));
                }

                unset($checks[$id]);
            } elseif (str_starts_with($argument, '-') || null !== $path) {
                return $this->fail(sprintf("Unexpected argument \"%s\".\n\n%s", $argument, $usage));
            } else {
                $path = $argument;
            }
        }

        $root = realpath($path ?? '.');
        if (false === $root || !is_dir($root)) {
            return $this->fail(sprintf("%s is not a directory.\n", $path ?? '.'));
        }

        try {
            return $this->check(new Project($root), $checks);
        } catch (CannotRun $exception) {
            return $this->fail($exception->getMessage()."\n");
        }
    }

    /** @param array<string, CheckInterface> $checks */
    private function check(Project $project, array $checks): int
    {
        if (!$project->isApplication()) {
            return $this->fail("Not a Symfony application: run this in the directory that holds its composer.json.\n");
        }

        // All checks run before anything is written, so a file that cannot be read leaves no partial report.
        $lines = [];
        $counts = ['problem' => 0, 'note' => 0];
        foreach ($checks as $id => $check) {
            foreach ($check->run($project) as $finding) {
                $kind = $finding->isNote ? 'note' : 'problem';
                ++$counts[$kind];
                $lines[] = sprintf(
                    '%s%s: %s: %s [%s]',
                    $finding->path,
                    null === $finding->line ? '' : ':'.$finding->line,
                    $kind,
                    $finding->message,
                    $id,
                );
            }
        }

        $lines[] = sprintf(
            '%d problem%s, %d note%s.',
            $counts['problem'],
            1 === $counts['problem'] ? '' : 's',
            $counts['note'],
            1 === $counts['note'] ? '' : 's',
        );
        fwrite($this->output, implode("\n", $lines)."\n");

        return 0 === $counts['problem'] ? self::CLEAN : self::PROBLEMS;
    }

    private function fail(string $message): int
    {
        fwrite($this->errors, $message);

        return self::CANNOT_RUN;
    }
}
