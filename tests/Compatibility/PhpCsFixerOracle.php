<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility;

use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\WhitespacesFixerConfig;

/**
 * Runs the pinned PHP-CS-Fixer itself, one fixer at a time, with the preset's options.
 */
final class PhpCsFixerOracle
{
    public function __construct(
        private readonly SymfonyRuleSet $set,
    ) {
    }

    /**
     * @param array<string, mixed> $options    options on top of the preset's
     * @param non-empty-string     $lineEnding
     */
    public function fix(string $fixerName, string $code, ?string $fileName = null, array $options = [], string $lineEnding = "\n"): string
    {
        $fixer = clone $this->set->fixer($fixerName);
        if ($fixer instanceof ConfigurableFixerInterface) {
            $fixer->configure($options + $this->set->declaredOptions($fixerName));
        }

        if ('header_comment' === $fixerName && $fixer instanceof WhitespacesAwareFixerInterface) {
            $fixer->setWhitespacesConfig(new WhitespacesFixerConfig('    ', $lineEnding));
        }

        return $this->apply($fixer, $code, new \SplFileInfo($fileName ?? 'case.php'));
    }

    public function acceptsBuiltinFix(string $fixer, HarnessCase $case, string $fixed): bool
    {
        return $fixed === $case->expected || $this->fix($fixer, $fixed, $case->file) === $fixed;
    }

    private function apply(FixerInterface $fixer, string $code, \SplFileInfo $file): string
    {
        Tokens::clearCache();
        $tokens = Tokens::fromCode($code);
        if ($fixer->supports($file) && $fixer->isCandidate($tokens)) {
            $fixer->fix($file, $tokens);
        }

        return $tokens->generateCode();
    }
}
