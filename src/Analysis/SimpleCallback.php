<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Analysis;

use Mago\Sdk\Analyzer\NodeAnalysisContext;
use Mago\Sdk\Analyzer\Type\CallableSignature;
use Mago\Sdk\Analyzer\Type\ScalarType;
use Mago\Sdk\Analyzer\Type\ScalarTypeKind;
use Mago\Sdk\Analyzer\Type\SimpleAtomicType;
use Mago\Sdk\Analyzer\Type\SimpleAtomicTypeKind;
use Mago\Sdk\Analyzer\VariableDefinedness;
use Mago\Sdk\PHPVersion;
use Mago\Sdk\Span;
use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;

/** A single expression whose evaluation cannot invoke user code or raise a known error. */
final readonly class SimpleCallback
{
    /** @param list<string> $variables */
    private function __construct(
        private NodeAnalysisContext $context,
        private array $variables,
        private bool $arrow,
    ) {
    }

    public static function check(NodeAnalysisContext $context, Node $callback, CallableSignature $signature, int $arity): bool
    {
        $arrow = NodeKind::ArrowFunction === $callback->kind;
        if (!$signature->pureBody || !$context->phpVersion->isAtLeast(PHPVersion::fromParts(5, 3)) || ($arrow && !$context->phpVersion->isAtLeast(PHPVersion::fromParts(7, 4)))) {
            return false;
        }

        $variables = [];
        foreach ($signature->parameters as $index => $parameter) {
            if ($parameter->byReference || $parameter->hasDefault || $parameter->variadic || null === $parameter->name || $index >= $arity) {
                return false;
            }

            $variables[] = $parameter->name;
        }

        $source = $context->source;

        // The reference marker before the parameter list has no syntax node.
        $parameters = $source->getFirstDescendant($callback, NodeKind::FunctionLikeParameterList);
        if (null === $parameters || str_contains($source->getText(new Span($callback->span->start, $parameters->span->start)), '&')) {
            return false;
        }

        foreach ($source->getDescendants($callback, NodeKind::ClosureUseClauseVariable) as $capture) {
            $name = $source->getText($capture);
            if (!str_starts_with($name, '$') || VariableDefinedness::Defined !== $context->getVariableDefinedness($name)) {
                return false;
            }

            $variables[] = $name;
        }

        $children = $source->getChildren($callback);
        $body = array_pop($children);
        if (null === $body) {
            return false;
        }

        if (!$arrow) {
            $statements = $source->getChildren($body);
            if (1 !== count($statements)) {
                return false;
            }

            $return = $source->getChildren($statements[0])[0];
            if (NodeKind::Return !== $return->kind) {
                return false;
            }

            $body = $source->getChildren($return)[1];
        }

        if (NodeKind::Expression !== $body->kind || !(new self($context, $variables, $arrow))->expression($body)) {
            return false;
        }

        // An implicit return conversion can itself call __toString().
        $result = $context->analysis->getExpressionType($body);

        return null !== $result && (null === $signature->returnType || $context->types->isContainedBy($result, $signature->returnType));
    }

    private function expression(Node $node): bool
    {
        $source = $this->context->source;
        $parts = $source->getChildren($node);

        return match ($node->kind) {
            NodeKind::Expression, NodeKind::Parenthesized, NodeKind::Variable, NodeKind::Call, NodeKind::ArrayElement, NodeKind::ValueArrayElement => $this->expression($parts[0]),
            NodeKind::Literal => true,
            NodeKind::DirectVariable => $this->variable($source->getText($node)),
            NodeKind::Binary => $this->binary($parts[0], strtolower($source->getText($parts[1])), $parts[2]) && $this->expression($parts[0]) && $this->expression($parts[2]),
            NodeKind::UnaryPrefix => $this->unary(strtolower($source->getText($parts[0])), $parts[1]) && $this->expression($parts[1]),
            NodeKind::Conditional => $this->scalar($parts[0]) && $this->all($parts),
            NodeKind::Array, NodeKind::LegacyArray => $this->all($parts),
            NodeKind::KeyValueArrayElement => $this->scalar($parts[0], ScalarTypeKind::Integer, ScalarTypeKind::String) && $this->all($parts),
            NodeKind::FunctionCall => $this->call($node),
            default => false,
        };
    }

    private function variable(string $name): bool
    {
        return in_array($name, $this->variables, true) || ($this->arrow && VariableDefinedness::Defined === $this->context->getVariableDefinedness($name));
    }

    /** @param list<Node> $nodes */
    private function all(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if (!$this->expression($node)) {
                return false;
            }
        }

        return true;
    }

    private function binary(Node $left, string $operator, Node $right): bool
    {
        return match ($operator) {
            '??' => true,
            '===', '!==' => $this->scalar($left) || $this->scalar($right),
            '.', '==', '!=', '<>', '<', '<=', '>', '>=', '<=>', '&&', '||', 'and', 'or', 'xor' => $this->scalar($left) && $this->scalar($right),
            '+', '-', '*' => $this->number($left) && $this->number($right),
            '/' => $this->number($left) && $this->nonzeroInteger($right),
            '%' => $this->scalar($left, ScalarTypeKind::Integer) && $this->nonzeroInteger($right),
            default => false,
        };
    }

    private function unary(string $operator, Node $operand): bool
    {
        return match ($operator) {
            '!', '(bool)', '(boolean)', '(int)', '(integer)', '(float)', '(double)', '(string)' => $this->scalar($operand),
            '+', '-' => $this->number($operand),
            default => false,
        };
    }

    private function nonzeroInteger(Node $node): bool
    {
        $value = $this->context->analysis->getExpressionType($node)?->getLiteralInt();

        return null !== $value && 0 !== $value;
    }

    private function number(Node $node): bool
    {
        return $this->scalar($node, ScalarTypeKind::Integer, ScalarTypeKind::Float);
    }

    private function scalar(Node $node, ScalarTypeKind ...$kinds): bool
    {
        $type = $this->context->analysis->getExpressionType($node);
        if (null === $type) {
            return false;
        }

        foreach ($type->atomicTypes as $atom) {
            if ([] === $kinds && $atom instanceof SimpleAtomicType && SimpleAtomicTypeKind::Null === $atom->kind) {
                continue;
            }

            if (!$atom instanceof ScalarType || ([] !== $kinds && !in_array($atom->kind, $kinds, true))) {
                return false;
            }
        }

        return true;
    }

    private function call(Node $node): bool
    {
        $call = BuiltinCall::among($this->context, $node, CallbackBuiltin::NAMES);
        if (null === $call || !array_is_list($call->arguments)) {
            return false;
        }

        $function = CallbackBuiltin::signature($this->context, $call->name, count($call->arguments));
        if (null === $function || in_array($call->name, ['min', 'max'], true) || ('array_keys' === $call->name && count($call->arguments) > 1)) {
            return false;
        }

        foreach ($call->arguments as $index => $argument) {
            $type = $this->context->analysis->getExpressionType($argument);
            $expected = $function->parameters[$index]->declaredType->type ?? null;
            if (null === $type || null === $expected || !$this->context->types->isContainedBy($type, $expected) || !$this->expression($argument)) {
                return false;
            }
        }

        return true;
    }
}
