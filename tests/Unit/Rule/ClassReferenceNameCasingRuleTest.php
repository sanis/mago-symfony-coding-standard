<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class ClassReferenceNameCasingRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'class_reference_name_casing';
    }

    public function testLeavesConstantsLabelsAndNamedArgumentsAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                echo error . 'a';
                foo(error: 1);
                error: goto error;
                class A
                {
                    const string error = 'a';
                }

                PHP,
        );
    }

    public function testLeavesGroupedFunctionAndConstantImportsAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                use Foo\{stdclass as A};
                use const \error as B;
                use function \exception as c;

                PHP,
        );
    }

    public function testFixesClassImportsAndTypeHints(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                use Exception as A;

                function f(stdClass $a) {}

                PHP,
            <<<'PHP'
                <?php

                use exception as A;

                function f(stdclass $a) {}

                PHP,
        );
    }

    public function testLeavesNamesThatALoneImportTakesAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                use stdclass;
                use function Foo\exception;
                use const Foo\datetime;

                new stdclass();
                new \exception();
                new datetime();

                PHP,
        );
    }

    public function testLeavesNamesWithSeveralSegmentsAlone(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                use random\randomexception as R;

                new \random\randomizer();
                function f(\random\randomexception $e) {}

                PHP,
        );
    }

    public function testReadsListedAndGroupedImportsAsPhpCsFixerDoes(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                use Foo\{datetime};
                use A, stdclass;
                use Exception, B;

                new \DateTime();
                new \stdClass();
                new DateTime();
                new stdClass();

                PHP,
            <<<'PHP'
                <?php

                use Foo\{datetime};
                use A, stdclass;
                use exception, B;

                new \datetime();
                new \stdclass();
                new datetime();
                new stdclass();

                PHP,
        );
    }
}
