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
#[RequiresPhp('>= 8.5.0')]
final class PhpdocRulesTest extends TestCase
{
    public function testPrioritiesFollowPhpCsFixerExceptForEmptyDocblocks(): void
    {
        $factory = (new FixerFactory())->registerBuiltInFixers();
        $priorities = [];
        foreach ($factory->getFixers() as $fixer) {
            $priorities[$fixer->getName()] = $fixer->getPriority();
        }

        foreach (self::fixers() as $fixer) {
            if ('no_empty_phpdoc' === $fixer) {
                // Each tag remover must know if it should clean up the block in its own edit.
                foreach (['phpdoc_no_access', 'phpdoc_no_package', 'no_superfluous_phpdoc_tags', 'phpdoc_no_useless_inheritdoc', 'phpdoc_readonly_class_comment_to_keyword', 'php_unit_test_annotation', 'php_unit_attributes'] as $rule) {
                    self::assertGreaterThan(FixerPriority::of('symfony/'.$rule), FixerPriority::of('symfony/'.$fixer), $rule);
                }

                continue;
            }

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
            'spaces-around-the-outer-glue' => "/**\n * @param int | null \$x\n * @return A & B\n * @var array<int | null> | string\n */\nfunction f(\$x) {}",
            'name-removed-before-reorder' => "class A\n{\n    /**\n     * @var \$this|null \$parent \n     */\n    private \$parent;\n}",
            'name-removed-before-reorder-two-spaces' => "class A\n{\n    /**\n     * @var \$this \$foo  \n     */\n    private \$foo;\n}",
            'this-type-kept-before-spaced-end' => "class A\n{\n    /** @var \$this|null  */\n    private \$a;\n}",
            'this-type-kept-after-name-removal' => "class A\n{\n    /** @var \$this \$a*/\n    private \$a;\n}",
            'this-type-kept-after-type-order' => "class A\n{\n    /** @var null|\$this*/\n    private \$a;\n}",
            'this-as-name-removed' => "class A\n{\n    /** @var int \$this */\n    private int \$a;\n}",
            'nested-lists' => "\$a = 1;\n[/** @var int \$x */ [\$x], \$b] = \$z;\n[\$a, /** @var int \$y */ [\$y]] = \$z;\nforeach (\$z as [/** @var int \$v */ [\$v]]) {}\n['k' => /** @var int \$k */ [\$k]] = \$z;",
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

    /** A second run of PHP-CS-Fixer would swap the type and the name, so one run is what to compare with. */
    public function testTheSpaceThatAlignsANameIsNotTakenForAType(): void
    {
        $sources = [];
        foreach ([
            'longer-type' => "/**\n * @var \$this|Builder \$query\n * @var array<string, mixed> \$b\n */",
            'shorter-type' => "/**\n * @var \$this \$query\n * @var Builder \$b\n */",
        ] as $name => $docBlock) {
            $sources[$name] = "<?php\n\n\$a = 1;\n\n$docBlock\n[\$query, \$b] = foo();\n";
        }

        $fixers = self::fixers();
        $oracle = new PhpCsFixerOracle(new SymfonyRuleSet());
        $expected = [];
        foreach ($sources as $name => $source) {
            foreach ($fixers as $fixer) {
                $source = $oracle->fix($fixer, $source);
            }

            $expected[$name] = $source;
        }

        $rules = array_map(static fn (string $fixer): string => 'symfony/'.$fixer, $fixers);

        self::assertSame($expected, (new MagoWorkspace())->fix($sources, '8.5', $rules, safety: []));
    }

    /** PHP-CS-Fixer throws on these, so there is nothing to compare with. */
    public function testTextThatOnlyLooksLikeATypeStaysAsItIs(): void
    {
        $sources = ['covariant' => "<?php\n\n/** @return Covariant mapper of INT|NULL */\nfunction f() {}\n"];
        $rules = ['symfony/phpdoc_types', 'symfony/phpdoc_scalar', 'symfony/phpdoc_types_order'];

        self::assertSame($sources, (new MagoWorkspace())->fix($sources, '8.5', $rules, safety: []));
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
