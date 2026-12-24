<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/** The part of the rule map that follows Symfony's coding standard page. */
final class PageMap
{
    /** @var array<string, list<PageItem>> by section of the page */
    public readonly array $sections;

    public function __construct()
    {
        $this->sections = require dirname(__DIR__, 2).'/map/symfony-page.php';
    }

    /** @return list<PageItem> */
    public function items(): array
    {
        return array_values(array_merge(...array_values($this->sections)));
    }
}
