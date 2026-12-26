<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\SkippedTest;

require_once __DIR__.'/Upstream/AbstractFixerTestCase.php';

/**
 * Runs the upstream test methods of one fixer and collects the cases they assert.
 */
final class CaseExtractor
{
    /** The lowest project `php-version` tested, which can be older than the PHP running the harness. */
    public const LOWEST_PHP = '8.1';

    /**
     * Upstream skips these unless php.ini turns `short_open_tag` on. Symfony
     * code has no short tags, so they are left out on every machine.
     */
    private const SHORT_OPEN_TAG_METHOD = 'testWithShortOpenTag';

    public function extract(FixerInterface $fixer): ExtractedCases
    {
        $class = str_replace('PhpCsFixer\\', 'PhpCsFixer\\Tests\\', $fixer::class).'Test';
        $cases = [];
        $problems = [];
        $tooOld = 0;
        // src/Fixer/FixerInterface.php is three levels below the package.
        $root = \dirname((string) (new \ReflectionClass(FixerInterface::class))->getFileName(), 3);
        if (!is_subclass_of($class, AbstractFixerTestCase::class)) {
            throw new \RuntimeException(sprintf('The upstream test %s is missing: install PHP-CS-Fixer from source.', $class));
        }

        $reflection = new \ReflectionClass($class);

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            // Invalid-configuration tests assert exceptions, not code.
            if (!str_starts_with($name, 'test') || str_contains($name, 'Invalid') || !is_subclass_of($method->class, AbstractFixerTestCase::class) || self::SHORT_OPEN_TAG_METHOD === $name) {
                continue;
            }

            $minimumPhp = $this->minimumPhp($reflection, $method);
            $providers = $this->providers($method);

            foreach ([] === $providers ? [[]] : $this->datasets($class, $providers) as $arguments) {
                if ([] === $providers && $method->getNumberOfRequiredParameters() > 0) {
                    throw new \RuntimeException(sprintf('No data provider found for %s::%s.', $class, $name));
                }

                if (null === $minimumPhp) {
                    ++$tooOld;

                    continue;
                }

                $test = new $class($name);
                $test->startRecording();

                try {
                    $test->{$name}(...$arguments);
                } catch (\Throwable $error) {
                    // A test that skips itself, or stops after some of its cases,
                    // would lose them unnoticed.
                    if ($error instanceof SkippedTest || [] !== $test->recorded) {
                        throw new \RuntimeException(sprintf('%s::%s stopped early: %s', $class, $name, $error->getMessage()), 0, $error);
                    }

                    // Methods that inspect the fixer itself never call doTest().
                    $problems[$name] = $error::class;

                    continue;
                } finally {
                    $test->stopRecording();
                }

                foreach ($test->recorded as $record) {
                    $case = new UpstreamCase(
                        $name,
                        $record['expected'],
                        $record['input'],
                        $record['configuration'],
                        $record['whitespaces'],
                        $record['file'],
                        $minimumPhp,
                        $root,
                    );
                    $cases[$case->id()] = $case;
                }
            }
        }

        ksort($cases);
        ksort($problems);

        return new ExtractedCases(array_values($cases), $problems, $tooOld);
    }

    /** @return list<string> */
    private function providers(\ReflectionMethod $method): array
    {
        preg_match_all('/@dataProvider\s+(\w+)/', (string) $method->getDocComment(), $matches);

        return $matches[1];
    }

    /**
     * @param class-string $class
     * @param list<string> $providers
     *
     * @return iterable<array<array-key, mixed>>
     */
    private function datasets(string $class, array $providers): iterable
    {
        foreach ($providers as $provider) {
            foreach ($class::{$provider}() as $arguments) {
                yield $arguments;
            }
        }
    }

    /**
     * Null when the method only applies to PHP versions below the lowest supported one.
     *
     * @param \ReflectionClass<object> $class
     */
    private function minimumPhp(\ReflectionClass $class, \ReflectionMethod $method): ?string
    {
        $docComments = $class->getDocComment().$method->getDocComment();
        preg_match_all('/@requires\s+PHP\s+([<>=]*\s*[\d.]+)/', $docComments, $matches);

        $minimum = self::LOWEST_PHP;
        foreach ($matches[1] as $constraint) {
            if (preg_match('/^\s*([<>=]*)\s*([\d.]+)/', $constraint, $parts) !== 1) {
                throw new \RuntimeException(sprintf('Unreadable PHP requirement "%s".', $constraint));
            }

            [, $operator, $version] = $parts;
            if (str_starts_with($operator, '<')) {
                if (version_compare($version, self::LOWEST_PHP, '<=')) {
                    return null;
                }
            } elseif (version_compare($version, $minimum, '>')) {
                $minimum = $version;
            }
        }

        return $minimum;
    }
}
