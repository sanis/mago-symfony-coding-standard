<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

/**
 * One requirement of https://symfony.com/doc/current/contributing/code/standards.html
 * (`map/symfony-page.php`).
 *
 * A requirement PHP-CS-Fixer checks points at those fixers, and their entries
 * say how far they are covered. One it does not check has its own entry, and a
 * claim that a Mago rule does it comes with an example the rule accepts and one
 * it reports.
 */
final class PageItem
{
    /** @param list<string> $fixers */
    private function __construct(
        public readonly string $requirement,
        public readonly array $fixers,
        public readonly ?Entry $own,
        public readonly string $note = '',
        public readonly ?string $good = null,
        public readonly ?string $bad = null,
        public readonly string $file = 'Example',
    ) {
    }

    public static function checkedBy(string $requirement, string ...$fixers): self
    {
        return new self($requirement, array_values($fixers), null);
    }

    public static function notChecked(string $requirement, Entry $entry): self
    {
        return new self($requirement, [], $entry, $entry->note);
    }

    /**
     * @param string $good code the rules accept
     * @param string $bad  code they report
     * @param string $file the name, without `.php`, both examples are saved under
     */
    public function proven(string $good, string $bad, string $file = 'Example'): self
    {
        return new self($this->requirement, $this->fixers, $this->own, $this->note, $good, $bad, $file);
    }

    /** What the page and PHP-CS-Fixer's set disagree on, or what is left out. */
    public function noting(string $note): self
    {
        return new self(
            $this->requirement,
            $this->fixers,
            $this->own,
            trim($this->note.' '.$note),
            $this->good,
            $this->bad,
            $this->file,
        );
    }
}
