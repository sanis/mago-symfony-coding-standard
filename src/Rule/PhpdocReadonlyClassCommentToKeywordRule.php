<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Mago\Sdk\PHPVersion;
use Mago\Sdk\Reporting\Safety;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;
use Sanis\MagoSymfony\CurrentFile;
use Sanis\MagoSymfony\OptInRuleInterface;
use Sanis\MagoSymfony\PhpDoc\DocBlock;
use Sanis\MagoSymfony\Syntax\AbstractTokenRule;
use Sanis\MagoSymfony\Syntax\ClassLike;
use Sanis\MagoSymfony\Syntax\ClassMember;
use Sanis\MagoSymfony\Syntax\Rewrite;
use Sanis\MagoSymfony\Syntax\Tokens;

/** Ported from PhpdocReadonlyClassCommentToKeywordFixer (MIT, see THIRD_PARTY_NOTICES.md). */
final class PhpdocReadonlyClassCommentToKeywordRule extends AbstractTokenRule implements OptInRuleInterface
{
    protected function fixerName(): string
    {
        return 'phpdoc_readonly_class_comment_to_keyword';
    }

    protected function name(): string
    {
        return 'Readonly classes';
    }

    protected function message(): string
    {
        return 'Replace the readonly annotation with the class modifier.';
    }

    protected function safety(): Safety
    {
        return Safety::PotentiallyUnsafe;
    }

    protected function fixes(Tokens $tokens, SourceFile $file): iterable
    {
        if (!$file->phpVersion->isAtLeast(PHPVersion::fromParts(8, 2))) {
            return;
        }

        if (!str_contains($file->contents, '@readonly')) {
            return;
        }

        $classes = CurrentFile::classElements($tokens)->all;
        $interfaces = [];
        foreach ($classes as $class) {
            if (T_INTERFACE === $class->kind) {
                $interfaces[$this->declaredName($tokens, $class)] = $class;
            }
        }

        foreach ($classes as $class) {
            if (T_CLASS !== $class->kind || null === $class->name) {
                continue;
            }

            $index = null;
            for ($i = $class->keyword - 1; $i >= 0; --$i) {
                if ($tokens->is($i, T_DOC_COMMENT)) {
                    $index ??= $i;
                } elseif (!$tokens->is($i, T_WHITESPACE, T_COMMENT, T_ABSTRACT, T_FINAL, T_READONLY)) {
                    break;
                }
            }

            if (null === $index || $tokens->is($i, ']')) {
                continue;
            }

            $readonly = in_array('readonly', $class->modifiers, true);
            $doc = new DocBlock($tokens->all[$index]->text);
            $tags = $doc->getAnnotationsOfType(['readonly']);
            if ([] === $tags || !$readonly && !$this->allowsReadonly($tokens, $file, $class, $interfaces)) {
                continue;
            }

            foreach ($tags as $tag) {
                $tag->remove();
            }

            $rewrite = new Rewrite($tokens);
            $rewrite->replace($index, $doc->getContent());
            if (!$readonly) {
                $rewrite->prepend($class->keyword, 'readonly ');
            }

            yield $index => $rewrite;
        }
    }

    private function declaredName(Tokens $tokens, ClassLike $class): string
    {
        $namespace = CurrentFile::declarations($tokens)->namespaceAt($class->keyword);

        return strtolower(ltrim($namespace.'\\'.$class->name, '\\'));
    }

    /** @param array<string, ClassLike> $interfaces */
    private function allowsReadonly(Tokens $tokens, SourceFile $file, ClassLike $class, array $interfaces): bool
    {
        if (null !== $class->extends || $class->has(ClassMember::TRAIT_USE)) {
            return false;
        }

        $candidate = $this->declaredName($tokens, $class);
        foreach ($file->getNodes(NodeKind::Extends) as $extends) {
            if (NodeKind::Interface === $file->getParent($extends)?->kind) {
                continue;
            }

            $parent = $file->getFirstDescendant($extends, NodeKind::Identifier);
            if (null !== $parent) {
                $name = $file->getResolvedName($parent)?->name;
                if (null !== $name && $candidate === strtolower(ltrim($name, '\\'))) {
                    return false;
                }
            }
        }

        $pending = [$class];
        while ([] !== $pending && [] !== $interfaces) {
            $declaration = array_pop($pending);
            $name = $tokens->all[(int) $tokens->next($declaration->keyword)];
            $header = new Span($name->pos + strlen($name->text), $tokens->all[$declaration->open]->pos);
            foreach ($file->getResolvedNames($header) as $reference) {
                $key = strtolower(ltrim($reference->name, '\\'));
                if (!isset($interfaces[$key])) {
                    continue;
                }

                if ($interfaces[$key]->has(ClassMember::PROPERTY)) {
                    return false;
                }

                $pending[] = $interfaces[$key];
                unset($interfaces[$key]);
            }
        }

        foreach ($file->getNodes(NodeKind::PropertyHook) as $hook) {
            if ($hook->span->start > $tokens->all[$class->open]->pos && $hook->span->end <= $tokens->all[$class->close]->pos) {
                return false;
            }
        }

        foreach ($class->members as $member) {
            if (ClassMember::PROMOTED_PROPERTY === $member->kind) {
                if (null === $member->type || $tokens->is($tokens->previous($member->keyword), '&')) {
                    return false;
                }
            } elseif (ClassMember::PROPERTY === $member->kind) {
                if (null === $member->type || null !== $member->modifier('static')) {
                    return false;
                }

                for ($i = $member->keyword; $i < $member->end; ++$i) {
                    if ($tokens->is($i, '=')) {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
