<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Unit\Rule;

final class NoSuperfluousPhpdocTagsRuleTest extends AbstractRuleTestCase
{
    protected function rule(): string
    {
        return 'no_superfluous_phpdoc_tags';
    }

    /** The empty block that stays is for `no_empty_phpdoc`, which is not ported yet. */
    public function testRemovesWhatTheNativeTypesAlreadySay(): void
    {
        $this->assertFixes(
            <<<'PHP'
                <?php

                use App\Item;

                /**
                 */
                final class Basket
                {
                    /**
                     * @param list<Item> $items
                     * @param $count how many
                     */
                    public function add(Item $item, array $items, int $count): void {}
                }

                PHP,
            <<<'PHP'
                <?php

                use App\Item;

                /**
                 * @final
                 */
                final class Basket
                {
                    /**
                     * @param \App\Item  $item
                     * @param list<Item> $items
                     * @param $count how many
                     * @return void
                     */
                    public function add(Item $item, array $items, int $count): void {}
                }

                PHP,
        );
    }

    public function testKeepsAParameterThatExistsInACommentOnly(): void
    {
        $this->assertAccepts(
            <<<'PHP'
                <?php

                interface Handler
                {
                    /**
                     * @param int|false $previous
                     */
                    public function handle(int $signal/* , int|false $previous = 0 */);

                    /**
                     * @param int|false $previous
                     */
                    public function formatted(int $signal)/* , int|false $previous = 0 */;
                }

                PHP,
        );
    }
}
