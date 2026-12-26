<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Integration;

use PhpCsFixer\FixerFactory;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use Sanis\MagoSymfony\FixerPriority;
use Sanis\MagoSymfony\SymfonyExtension;
use Sanis\MagoSymfony\Tests\Compatibility\CaseSet;
use Sanis\MagoSymfony\Tests\Compatibility\MagoWorkspace;
use Sanis\MagoSymfony\Tests\Compatibility\PhpCsFixerOracle;
use Sanis\MagoSymfony\Tests\Compatibility\RuleMap;
use Sanis\MagoSymfony\Tests\Compatibility\SymfonyRuleSet;

/** All PHPDoc rules of the extension at once, where their order matters. */
#[RequiresPhp('>= 8.5')]
final class PhpdocRulesTest extends TestCase
{
    public function testThePrioritiesArePhpCsFixers(): void
    {
        $factory = (new FixerFactory())->registerBuiltInFixers();
        $priorities = [];
        foreach ($factory->getFixers() as $fixer) {
            $priorities[$fixer->getName()] = $fixer->getPriority();
        }

        foreach (self::fixers() as $fixer) {
            self::assertSame($priorities[$fixer], FixerPriority::of('symfony/'.$fixer), $fixer);
        }
    }

    public function testTogetherTheyWriteWhatPhpCsFixerWrites(): void
    {
        $fixers = self::fixers();
        $sources = [];
        $cases = new CaseSet();
        foreach ($fixers as $fixer) {
            foreach (array_values($cases->cases($fixer)) as $i => $case) {
                try {
                    \PhpToken::tokenize($case->input, TOKEN_PARSE);
                } catch (\CompileError) {
                    continue;
                }

                $sources["$fixer-$i"] = $case->input;
            }
        }

        // Where one rule run before another would end differently.
        foreach ([
            'comment-before-other-rules' => "\$a = 1;\n\n/** Text\n *\n */\nfoo();",
            'comment-keeps-its-blank-line' => "\$a = 1;\n\n/** Text */\n\nfoo();",
            'inheritdoc-before-summary' => "/**\n * {@inheritDocs}\n */\nfunction f() {}",
            'summary-before-trim' => "/**\n *\n * List:\n * - a\n * - b\n */\nfunction f() {}",
            'types-before-order-and-align' => "/**\n * @param NULL|Integer \$a the a\n * @param Boolean \$bb the b\n * @return NULL|Double\n */\nfunction f(\$a, \$bb) {}",
        ] as $name => $code) {
            $sources[$name] = "<?php\n\n$code\n";
        }

        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = [];
        foreach ($sources as $name => $source) {
            // One run of PHP-CS-Fixer may leave work for the next one.
            do {
                $before = $source;
                foreach ($fixers as $fixer) {
                    $source = $oracle->fix($fixer, $source);
                }
            } while ($source !== $before);

            $expected[$name] = $source;
        }

        $rules = array_map(static fn (string $fixer): string => 'symfony/'.$fixer, $fixers);
        $fixed = (new MagoWorkspace())->fix($sources, '8.5', $rules, safety: []);

        self::assertSame([], array_keys(array_diff_assoc($fixed, $expected)));
    }

    /** @return list<string> the fixers of this group the extension ports, highest priority first */
    private static function fixers(): array
    {
        $map = new RuleMap();
        /** @var array<string, mixed> $group */
        $group = require dirname(__DIR__, 2).'/map/fixers/phpdoc.php';
        $fixers = [];
        foreach (SymfonyExtension::rules() as $rule) {
            $fixer = substr($rule->getDefinition()->code, strlen('symfony/'));
            if (isset($group[$fixer], $map->entries[$fixer])) {
                $fixers[] = $fixer;
            }
        }

        return $fixers;
    }
}
