<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Application;

/**
 * One section of https://symfony.com/doc/current/best_practices.html, or one
 * directory of its default structure (`map/symfony-best-practices.php`).
 *
 * A check is a lint rule of the application extension (`symfony-app/...`), a
 * file of `config/symfony-app/structure/` holding a `mago guard` rule, or a
 * rule of `mago twig:lint` (`twig-...`).
 */
final class Practice
{
    /**
     * @param list<string>                $checks
     * @param string                      $needs what a check outside Mago would read to cover the rest
     * @param list<array{string, string}> $demo  findings in Symfony Demo, as `path code`, and why
     */
    private function __construct(
        public readonly string $title,
        public readonly Coverage $coverage,
        public readonly array $checks,
        public readonly string $note,
        public readonly string $needs = '',
        public readonly array $demo = [],
    ) {
    }

    public static function checked(string $title, string $note, string ...$checks): self
    {
        return new self($title, Coverage::Checked, array_values($checks), $note);
    }

    public static function inPart(string $title, string $note, string ...$checks): self
    {
        return new self($title, Coverage::InPart, array_values($checks), $note);
    }

    public static function notPossible(string $title, string $reason): self
    {
        return new self($title, Coverage::NotPossible, [], $reason);
    }

    public static function leftOut(string $title, string $reason): self
    {
        return new self($title, Coverage::LeftOut, [], $reason);
    }

    public function needing(string $needs): self
    {
        return new self($this->title, $this->coverage, $this->checks, $this->note, $needs, $this->demo);
    }

    /** A finding in Symfony Demo that is right, or that the preset accepts. */
    public function foundInDemo(string $issue, string $why): self
    {
        return new self($this->title, $this->coverage, $this->checks, $this->note, $this->needs, [...$this->demo, [$issue, $why]]);
    }
}
