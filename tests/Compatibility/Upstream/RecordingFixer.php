<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Compatibility\Upstream;

use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\WhitespacesFixerConfig;

/** Wraps a real fixer and remembers how an upstream test set it up. */
final class RecordingFixer
{
    /** @var array<array-key, mixed>|null */
    public ?array $configuration = null;

    /** @var array{indent: string, lineEnding: string}|null */
    public ?array $whitespaces = null;

    public function __construct(
        private readonly FixerInterface $fixer,
    ) {
    }

    /** @param array<array-key, mixed>|null $configuration */
    public function configure(?array $configuration = null): void
    {
        // Rejects what the real fixer rejects, so invalid-configuration tests still throw.
        if (!$this->fixer instanceof ConfigurableFixerInterface) {
            throw new \LogicException(sprintf('%s takes no configuration.', $this->fixer->getName()));
        }

        $this->fixer->configure($configuration ?? []);
        $this->configuration = $configuration;
    }

    public function setWhitespacesConfig(WhitespacesFixerConfig $config): void
    {
        $this->whitespaces = ['indent' => $config->getIndent(), 'lineEnding' => $config->getLineEnding()];
    }

    /** @param array<array-key, mixed> $arguments */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->fixer->{$method}(...$arguments);
    }
}
