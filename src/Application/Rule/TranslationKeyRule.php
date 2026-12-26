<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Application\Rule;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Syntax\CallExpression;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\Application\Syntax\Calls;

/**
 * "Use keys for translations instead of content strings".
 *
 * Only where the code asks for a translation, so that an application without
 * translations is left alone. A message with a space in it is a content string;
 * one of a single word cannot be told from a key.
 */
final class TranslationKeyRule extends AbstractApplicationRule
{
    public function lint(LintContext $context): void
    {
        $file = $context->file;
        foreach (Calls::methods($file, $context->node, 'trans') as [, $call]) {
            $this->check($context, $call->getArgument(0, 'id')?->value);
        }

        foreach ($file->getDescendants($context->node) as $node) {
            if (NodeKind::Instantiation === $node->kind) {
                $children = $file->getChildren($node);
                $class = $children[1] ?? null;
                $list = $children[2] ?? null;
                if (
                    null !== $class
                    && null !== $list
                    && 'Symfony\Component\Translation\TranslatableMessage' === ltrim($file->getResolvedName($class)->name ?? '', '\\')
                ) {
                    $this->check($context, $this->messageArgument($file, $list));
                }
            } elseif (NodeKind::FunctionCall === $node->kind) {
                $call = CallExpression::fromNode($file, $node);
                $name = $file->getResolvedName($call->callee)?->name;
                if ('Symfony\Component\Translation\t' === ltrim($name ?? '', '\\')) {
                    $this->check($context, $call->getArgument(0, 'message')?->value);
                }
            }
        }
    }

    protected function code(): string
    {
        return 'translation-key';
    }

    protected function name(): string
    {
        return 'Content string as translation key';
    }

    protected function message(): string
    {
        return 'Translate a key such as `label.username`, not the text itself.';
    }

    private function messageArgument(SourceFile $file, Node $arguments): ?Node
    {
        foreach ($file->getChildren($arguments) as $position => $argument) {
            $variant = $file->getChildren($argument)[0] ?? null;
            $parts = null === $variant ? [] : $file->getChildren($variant);
            if (0 === $position && NodeKind::PositionalArgument === $variant?->kind) {
                return $parts[0] ?? null;
            }

            if (NodeKind::NamedArgument === $variant?->kind && isset($parts[0]) && 'message' === $file->getText($parts[0])) {
                return $parts[1] ?? null;
            }
        }

        return null;
    }

    private function check(LintContext $context, ?Node $message): void
    {
        $text = Calls::string($context->file, $message);
        if (null !== $message && null !== $text && str_contains(trim($text), ' ')) {
            $this->report($context, $message->span);
        }
    }
}
