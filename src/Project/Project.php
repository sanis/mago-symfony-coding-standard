<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * The files of a Symfony application, as far as they can be read without
 * running any of it. Paths are relative to the application's root.
 */
final class Project
{
    /** @var array<mixed>|null */
    private ?array $composer = null;

    /** @var array<string, array<mixed>> */
    private array $parsed = [];

    public function __construct(
        public readonly string $root,
    ) {
    }

    /** A bundle or a library that happens to use the framework is not an application. */
    public function isApplication(): bool
    {
        $composer = $this->composer();
        if ('symfony-bundle' === ($composer['type'] ?? null)) {
            return false;
        }

        $require = self::map($composer['require'] ?? null);

        return (
            isset($require['symfony/framework-bundle'])
                || isset($require['symfony/symfony'])
                || $this->isFile($this->dir('config').'/bundles.php')
        );
    }

    /**
     * Where the application keeps `bin`, `config`, `public` or `src`: Symfony
     * Flex lets `composer.json` move each of them.
     */
    public function dir(string $name): string
    {
        $moved = self::map($this->composer()['extra'] ?? null)[$name.'-dir'] ?? null;

        return is_string($moved) && '' !== $moved ? self::directory($moved) : $name;
    }

    public function isFile(string $path): bool
    {
        return is_file($this->root.'/'.$path);
    }

    public function isDirectory(string $path): bool
    {
        return is_dir($this->root.'/'.$path);
    }

    /** @return list<string> every file under the directory, sorted */
    public function files(string $directory): array
    {
        if (!$this->isDirectory($directory)) {
            return [];
        }

        $files = [];
        try {
            $entries = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root.'/'.$directory, \FilesystemIterator::SKIP_DOTS),
            );
            foreach ($entries as $entry) {
                if ($entry instanceof \SplFileInfo && $entry->isFile()) {
                    $files[] = substr(str_replace('\\', '/', $entry->getPathname()), strlen($this->root) + 1);
                }
            }
        } catch (\UnexpectedValueException $exception) {
            throw new CannotRun(sprintf('Cannot read %s: %s', $directory, $exception->getMessage()), 0, $exception);
        }

        sort($files);

        return $files;
    }

    public function read(string $path): string
    {
        $content = is_readable($this->root.'/'.$path) ? file_get_contents($this->root.'/'.$path) : false;
        if (false === $content) {
            throw new CannotRun(sprintf('Cannot read %s.', $path));
        }

        return $content;
    }

    /** @return list<string> `services.yaml` and `services_prod.yaml`, as far as they are there */
    public function serviceFiles(): array
    {
        $config = $this->dir('config');

        return $this->yamlFiles('~^'.preg_quote($config, '~').'/services(_prod)?\.yaml$~');
    }

    /** @return list<string> the files of `config/packages/` that apply in production */
    public function packageFiles(): array
    {
        return $this->yamlFiles('~^'.preg_quote($this->dir('config'), '~').'/packages/(prod/)?[^/]+\.yaml$~');
    }

    /** @return list<string> the routing files that apply in production */
    public function routeFiles(): array
    {
        $config = $this->dir('config');

        return $this->yamlFiles('~^'.preg_quote($config, '~').'/(routes\.yaml|routes/(prod/)?[^/]+\.yaml)$~');
    }

    /**
     * What a YAML file configures in production: the file without its `when@`
     * sections, and its `when@prod` one. Imports are not followed.
     *
     * @return list<array{list<string>, array<mixed>}> the keys that lead to a section, and the section
     */
    public function sections(string $path): array
    {
        $document = $this->yaml($path);
        $sections = [[
            [],
            array_filter(
                $document,
                static fn (int|string $key): bool => !str_starts_with((string) $key, 'when@'),
                \ARRAY_FILTER_USE_KEY,
            ),
        ]];
        if (is_array($document['when@prod'] ?? null)) {
            $sections[] = [['when@prod'], $document['when@prod']];
        }

        return $sections;
    }

    /**
     * The line of a key written in block style, or of the closest key above it
     * that is. Null when none is found.
     *
     * @param list<string> $keys
     */
    public function line(string $path, array $keys): ?int
    {
        $found = null;
        $depth = 0;
        /** @var list<array{int, string}> $stack */
        $stack = [];
        foreach (explode("\n", $this->read($path)) as $number => $line) {
            if (1 !== preg_match('~^( *)(?:"([^"]*)"|\'([^\']*)\'|([^\s#\'"][^#]*?)) *:(?:\s|$)~', $line, $match)) {
                continue;
            }

            $indent = strlen($match[1]);
            while ([] !== $stack && $stack[count($stack) - 1][0] >= $indent) {
                array_pop($stack);
            }

            $stack[] = [$indent, ($match[2] ?? '').($match[3] ?? '').($match[4] ?? '')];
            $names = array_column($stack, 1);
            $common = count($names);
            if ($common > $depth && array_slice($keys, 0, $common) === $names) {
                $depth = $common;
                $found = $number + 1;
            }
        }

        return $found;
    }

    /**
     * The file of a class of the application: one that `composer.json` puts
     * under `src/` and that is there.
     */
    public function classFile(string $class): ?string
    {
        foreach ($this->namespaces() as $namespace => $directories) {
            if (str_starts_with($class, $namespace)) {
                foreach ($directories as $directory) {
                    $file = $directory.str_replace('\\', '/', substr($class, strlen($namespace))).'.php';
                    if ($this->isFile($file)) {
                        return $file;
                    }
                }
            }
        }

        return null;
    }

    public function isApplicationNamespace(string $namespace): bool
    {
        $namespace = trim($namespace, '\\').'\\';
        foreach ($this->namespaces() as $root => $directories) {
            if (str_starts_with($namespace, $root)) {
                foreach ($directories as $directory) {
                    if ($this->isDirectory($directory.str_replace('\\', '/', substr($namespace, strlen($root))))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @return array<mixed> an empty array for anything that is not a mapping
     *
     * @phpstan-pure
     */
    public static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** @return array<string, list<string>> the directories, ending in `/`, of each namespace under `src/` */
    private function namespaces(): array
    {
        $source = $this->dir('src').'/';
        $namespaces = [];
        foreach (self::map(self::map($this->composer()['autoload'] ?? null)['psr-4'] ?? null) as $namespace => $directories) {
            foreach ((array) $directories as $directory) {
                if (!is_string($directory) || '' === $namespace) {
                    continue;
                }

                $directory = self::directory($directory).'/';
                if (str_starts_with($directory, $source)) {
                    $namespaces[(string) $namespace][] = $directory;
                }
            }
        }

        return [] === $namespaces ? ['App\\' => [$source]] : $namespaces;
    }

    private static function directory(string $directory): string
    {
        return (string) preg_replace('~^(?:\./)+~', '', rtrim($directory, '/'));
    }

    /** @return list<string> */
    private function yamlFiles(string $pattern): array
    {
        return array_values(array_filter(
            $this->files($this->dir('config')),
            static fn (string $file): bool => 1 === preg_match($pattern, $file),
        ));
    }

    /** @return array<mixed> */
    private function yaml(string $path): array
    {
        if (isset($this->parsed[$path])) {
            return $this->parsed[$path];
        }

        // A constant as a key is valid for Symfony, but the parser only takes it
        // when it may evaluate it, which would load the application's classes.
        $yaml = (string) preg_replace(
            '~((?:^ *(?:- +)?|[{,] *))(!php/(?:const|enum)(?::| +)[^\s"\'{},]+?)( *:(?=\s|$))~m',
            "$1'$2'$3",
            $this->read($path),
        );

        try {
            return $this->parsed[$path] = self::map(Yaml::parse($yaml, Yaml::PARSE_CUSTOM_TAGS));
        } catch (ParseException $exception) {
            throw new CannotRun(sprintf('Cannot read %s: %s', $path, $exception->getMessage()), 0, $exception);
        }
    }

    /** @return array<mixed> */
    private function composer(): array
    {
        if (null !== $this->composer) {
            return $this->composer;
        }

        if (!$this->isFile('composer.json')) {
            return $this->composer = [];
        }

        $composer = json_decode($this->read('composer.json'), true);
        if (!is_array($composer)) {
            throw new CannotRun('Cannot read composer.json: it is not valid JSON.');
        }

        return $this->composer = $composer;
    }
}
