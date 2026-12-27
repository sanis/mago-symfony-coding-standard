<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Message;

use Mago\Sdk\Syntax\Node;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\SourceFile;

/**
 * The messages of the exceptions a file creates where it throws them.
 *
 * The message is the first argument, apart from a status code, where that one is
 * written as a string, or the argument named `message`. Only PHP's own
 * exceptions, and those named like one of them, are known to take the message
 * first, so for any other class the string has to read as a sentence, and to be
 * the only one: `new MissingFileException('config')` has no message. Symfony's
 * exceptions that take something else first, or build a longer message around
 * their argument, are known.
 */
final class Messages
{
    /** PHP's own exceptions and errors that take the message first. */
    private const MESSAGE_FIRST = [
        'ArgumentCountError',
        'ArithmeticError',
        'BadFunctionCallException',
        'BadMethodCallException',
        'CompileError',
        'DivisionByZeroError',
        'DomainException',
        'Error',
        'ErrorException',
        'Exception',
        'InvalidArgumentException',
        'JsonException',
        'LengthException',
        'LogicException',
        'OutOfBoundsException',
        'OutOfRangeException',
        'OverflowException',
        'ParseError',
        'PDOException',
        'RangeException',
        'ReflectionException',
        'RuntimeException',
        'TypeError',
        'UnderflowException',
        'UnexpectedValueException',
        'UnhandledMatchError',
        'ValueError',
    ];

    /** Symfony's exceptions whose string argument is no message, or only a part of it. */
    private const NO_MESSAGE = [
        'Symfony\\Component\\Config\\Exception\\FileLoaderLoadException',
        'Symfony\\Component\\Config\\Exception\\LoaderLoadException',
        'Symfony\\Component\\Console\\ArgumentResolver\\Exception\\ResolverNotFoundException',
        'Symfony\\Component\\Console\\Exception\\RunCommandFailedException',
        'Symfony\\Component\\DependencyInjection\\Exception\\InvalidParameterTypeException',
        'Symfony\\Component\\DependencyInjection\\Exception\\ParameterNotFoundException',
        'Symfony\\Component\\DependencyInjection\\Exception\\ServiceCircularReferenceException',
        'Symfony\\Component\\DependencyInjection\\Exception\\ServiceNotFoundException',
        'Symfony\\Component\\Dotenv\\Exception\\FormatException',
        'Symfony\\Component\\Dotenv\\Exception\\PathException',
        'Symfony\\Component\\ExpressionLanguage\\SyntaxError',
        'Symfony\\Component\\Form\\Exception\\UnexpectedTypeException',
        'Symfony\\Component\\HttpFoundation\\File\\Exception\\AccessDeniedException',
        'Symfony\\Component\\HttpFoundation\\File\\Exception\\FileNotFoundException',
        'Symfony\\Component\\HttpFoundation\\File\\Exception\\UnexpectedTypeException',
        'Symfony\\Component\\HttpKernel\\Exception\\ConcurrentRequestHttpException',
        'Symfony\\Component\\HttpKernel\\Exception\\ResolverNotFoundException',
        'Symfony\\Component\\Intl\\Exception\\UnexpectedTypeException',
        'Symfony\\Component\\JsonPath\\Exception\\InvalidJsonPathException',
        'Symfony\\Component\\JsonPath\\Exception\\InvalidJsonStringInputException',
        'Symfony\\Component\\JsonPath\\Exception\\JsonCrawlerException',
        'Symfony\\Component\\KeyManagement\\Bridge\\Kmip\\Kmip\\OperationFailed',
        'Symfony\\Component\\KeyManagement\\Exception\\DataKeyNotFoundException',
        'Symfony\\Component\\KeyManagement\\Exception\\KeyNotFoundException',
        'Symfony\\Component\\Messenger\\Exception\\ClaimCheckNotFoundException',
        'Symfony\\Component\\Notifier\\Exception\\FlashMessageImportanceMapperException',
        'Symfony\\Component\\Notifier\\Exception\\IncompleteDsnException',
        'Symfony\\Component\\Notifier\\Exception\\MissingRequiredOptionException',
        'Symfony\\Component\\Notifier\\Exception\\UnsupportedMessageTypeException',
        'Symfony\\Component\\Notifier\\Exception\\UnsupportedOptionsException',
        'Symfony\\Component\\Process\\Exception\\ProcessStartFailedException',
        'Symfony\\Component\\PropertyAccess\\Exception\\InvalidTypeException',
        'Symfony\\Component\\PropertyAccess\\Exception\\UnexpectedTypeException',
        'Symfony\\Component\\RateLimiter\\Exception\\ReserveNotSupportedException',
        'Symfony\\Component\\Routing\\Exception\\MissingMandatoryParametersException',
        'Symfony\\Component\\Routing\\Exception\\RouteCircularReferenceException',
        'Symfony\\Component\\Semaphore\\Exception\\SemaphoreAcquiringException',
        'Symfony\\Component\\Semaphore\\Exception\\SemaphoreExpiredException',
        'Symfony\\Component\\Semaphore\\Exception\\SemaphoreReleasingException',
        'Symfony\\Component\\Serializer\\Exception\\UnexpectedPropertyException',
        'Symfony\\Component\\Translation\\Exception\\IncompleteDsnException',
        'Symfony\\Component\\Translation\\Exception\\MissingRequiredOptionException',
        'Symfony\\Component\\Validator\\Exception\\UnexpectedTypeException',
        'Symfony\\Component\\Validator\\Exception\\UnexpectedValueException',
        'Symfony\\Component\\Validator\\Exception\\ValidationFailedException',
        'Symfony\\Component\\VarExporter\\Exception\\ClassNotFoundException',
        'Symfony\\Component\\VarExporter\\Exception\\NotInstantiableTypeException',
    ];

    /** Symfony's exceptions that take something else first: only `message:` is read. */
    private const SOMETHING_ELSE_FIRST = [
        'Symfony\\Component\\DependencyInjection\\Exception\\AutoconfigureFailedException',
        'Symfony\\Component\\DependencyInjection\\Exception\\AutowiringFailedException',
        'Symfony\\Component\\HttpKernel\\Exception\\ServiceUnavailableHttpException',
        'Symfony\\Component\\HttpKernel\\Exception\\TooManyRequestsHttpException',
        'Symfony\\Component\\HttpKernel\\Exception\\UnauthorizedHttpException',
    ];

    /** A conversion of `sprintf()`, or `%%`. */
    private const PLACEHOLDER = '/(%%|%(?:\d+\$)?(?:[-+ 0]|\'.)*(?:\*|\d+)?(?:\.(?:\*|\d+))?[bcdeEfFgGhHosuxX])/';

    /** @var list<string|null> */
    private array $parts = [];

    private bool $built = false;

    /** @var list<Node> */
    private array $classNames = [];

    private function __construct(
        private readonly SourceFile $file,
    ) {
    }

    /** @return iterable<Message> */
    public static function of(SourceFile $file): iterable
    {
        foreach ($file->getNodes(NodeKind::Throw) as $throw) {
            $messages = new self($file);
            $expression = $messages->child($throw, NodeKind::Expression);
            $instantiation = null === $expression ? null : $messages->unwrap($expression);
            if (NodeKind::Instantiation !== $instantiation?->kind) {
                continue;
            }

            $class = $messages->className($instantiation);
            if (in_array($class, self::NO_MESSAGE, true)) {
                continue;
            }

            $separator = strrpos($class ?? '', '\\');
            $short = false === $separator ? $class : substr($class, $separator + 1);
            $messageFirst = in_array($short, self::MESSAGE_FIRST, true);

            $node = $messages->argument($instantiation, $messageFirst, in_array($class, self::SOMETHING_ELSE_FIRST, true));
            if (null === $node) {
                continue;
            }

            $messages->read($node);
            if (!$messageFirst && 1 !== preg_match('/\s/', implode('', $messages->parts))) {
                continue;
            }

            yield new Message($node, $messages->parts, $messages->built, $messages->classNames);
        }
    }

    /** The class that is instantiated, where it is written as a name. */
    private function className(Node $instantiation): ?string
    {
        $class = $this->child($instantiation, NodeKind::Expression);
        $identifier = null === $class ? null : $this->unwrap($class);
        if (NodeKind::Identifier !== $identifier?->kind) {
            return null;
        }

        return ltrim($this->file->getResolvedName($identifier)->name ?? $this->file->getText($identifier), '\\');
    }

    /**
     * The argument that is the message; null where the file does not show which it is.
     *
     * @param bool $messageFirst whether the class is known to take the message before any other string
     * @param bool $namedOnly    whether the class is known to take something else first
     */
    private function argument(Node $instantiation, bool $messageFirst, bool $namedOnly): ?Node
    {
        $positional = null;
        $done = false;
        foreach ($this->arguments($instantiation) as [$name, $value]) {
            if ('message' === $name) {
                return $this->isString($value) ? $value : null;
            }

            if ($namedOnly || null !== $name) {
                continue;
            }

            if ($done) {
                // Of two strings, either may be the message.
                if (!$messageFirst && $this->isString($value)) {
                    $positional = null;
                }

                continue;
            }

            if ($this->isString($value)) {
                $positional = $value;
                $done = true;
            } elseif (!$this->isStatusCode($value)) {
                $done = true;
            }
        }

        return $positional;
    }

    /** @return iterable<array{string|null, Node}> the name and the value of each argument; nothing from a spread on */
    private function arguments(Node $call): iterable
    {
        $list = $this->child($call, NodeKind::ArgumentList);
        foreach (null === $list ? [] : $this->file->getChildren($list) as $argument) {
            $inner = NodeKind::Argument === $argument->kind ? $this->file->getChildren($argument)[0] ?? null : null;
            $value = null === $inner ? null : $this->child($inner, NodeKind::Expression);
            if (null === $inner || null === $value || str_starts_with($this->file->getText($inner), '...')) {
                return;
            }

            $name = $this->child($inner, NodeKind::LocalIdentifier);

            yield [null === $name ? null : $this->file->getText($name), $this->unwrap($value)];
        }
    }

    private function isStatusCode(Node $node): bool
    {
        return 1 === preg_match('/^(?:\d+|[\w\\\\]+::HTTP_\w+)$/', $this->file->getText($node));
    }

    private function isString(Node $node): bool
    {
        return match ($node->kind) {
            NodeKind::Literal => null !== $this->child($node, NodeKind::LiteralString),
            NodeKind::CompositeString => !str_starts_with($this->file->getText($node), '`'),
            NodeKind::Binary => null !== $this->operands($node, '.'),
            NodeKind::Call => null !== $this->sprintfArguments($node),
            NodeKind::Parenthesized => null !== ($inner = $this->child($node, NodeKind::Expression)) && $this->isString($this->unwrap($inner)),
            default => false,
        };
    }

    private function read(Node $node): void
    {
        if (NodeKind::Parenthesized === $node->kind && null !== ($inner = $this->child($node, NodeKind::Expression))) {
            $this->read($this->unwrap($inner));
        } elseif (NodeKind::Literal === $node->kind && null !== ($string = $this->child($node, NodeKind::LiteralString))) {
            $this->add(self::decode($this->file->getText($string)));
        } elseif (NodeKind::CompositeString === $node->kind) {
            $this->composite($node);
        } elseif (null !== ($operands = $this->operands($node, '.'))) {
            foreach ($operands as $operand) {
                if ($this->isString($operand)) {
                    $this->read($operand);

                    continue;
                }

                // A line break laid out by a constant is not a value.
                $isBreak = 'PHP_EOL' === ltrim($this->file->getText($operand), '\\');
                $this->built = $this->built || !$isBreak;
                $this->add($isBreak ? "\n" : null);
                $this->value($operand);
            }
        } elseif (null !== ($arguments = $this->sprintfArguments($node))) {
            $format = array_shift($arguments);
            if (null !== $format && $this->isString($format)) {
                $outside = $this->parts;
                $this->parts = [];
                $this->read($format);
                $inside = $this->parts;
                $this->parts = $outside;
                foreach ($inside as $part) {
                    $this->format($part);
                }
            } else {
                $this->add(null);
            }

            array_map($this->value(...), $arguments);
        } else {
            $this->add(null);
        }
    }

    /** Looks for class names in a value that goes into the message as it is. */
    private function value(Node $node): void
    {
        if (NodeKind::Access === $node->kind) {
            $access = $this->child($node, NodeKind::ClassConstantAccess);
            $children = null === $access ? [] : $this->file->getChildren($access);
            if (2 === count($children) && 'class' === strtolower($this->file->getText($children[1]))) {
                $of = $this->unwrap($children[0]);
                // A name, `self` or `static` is no object to ask for its type.
                if (in_array($of->kind, [NodeKind::Variable, NodeKind::Access, NodeKind::Call, NodeKind::ArrayAccess, NodeKind::Parenthesized], true)) {
                    $this->classNames[] = $node;
                }
            }

            return;
        }

        $expressions = array_values(array_filter(
            $this->file->getChildren($node),
            static fn (Node $child): bool => NodeKind::Expression === $child->kind,
        ));
        $values = match (true) {
            NodeKind::Parenthesized === $node->kind => $expressions,
            NodeKind::Conditional === $node->kind => array_slice($expressions, 1),
            default => $this->operands($node, '??') ?? $this->operands($node, '.') ?? [],
        };
        foreach ($values as $value) {
            $this->value($this->unwrap($value));
        }
    }

    private function composite(Node $node): void
    {
        $string = $this->file->getChildren($node)[0] ?? null;
        if (null === $string) {
            $this->add(null);

            return;
        }

        $isNowdoc = str_starts_with($this->file->getText($string), "<<<'");
        foreach ($this->file->getChildren($string) as $part) {
            if (NodeKind::StringPart !== $part->kind) {
                continue;
            }

            $literal = $this->child($part, NodeKind::LiteralStringPart);
            if (null === $literal) {
                $this->built = true;
                $this->add(null);
            } else {
                $this->add($isNowdoc ? $this->file->getText($literal) : stripcslashes($this->file->getText($literal)));
            }
        }
    }

    /** Adds the text of a part of a `sprintf()` format, the placeholders as unknown values. */
    private function format(?string $part): void
    {
        if (null === $part) {
            $this->add(null);

            return;
        }

        $split = preg_split(self::PLACEHOLDER, $part, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach (false === $split ? [] : $split as $index => $text) {
            if (0 === ($index % 2)) {
                $this->add($text);
            } else {
                $this->add('%%' === $text ? '%' : null);
            }
        }
    }

    private function add(?string $part): void
    {
        if ('' === $part) {
            return;
        }

        $last = array_key_last($this->parts);
        if (null !== $part && null !== $last && null !== $this->parts[$last]) {
            $this->parts[$last] .= $part;
        } else {
            $this->parts[] = $part;
        }
    }

    /** @return array{Node, Node}|null the operands of a binary expression with this operator */
    private function operands(Node $node, string $operator): ?array
    {
        if (NodeKind::Binary !== $node->kind) {
            return null;
        }

        $children = $this->file->getChildren($node);

        return (
            3 === count($children) && $operator === $this->file->getText($children[1])
                ? [$this->unwrap($children[0]), $this->unwrap($children[2])]
                : null
        );
    }

    /** @return list<Node>|null the arguments of a call of `sprintf()`, the format first */
    private function sprintfArguments(Node $node): ?array
    {
        $call = NodeKind::Call === $node->kind ? $this->child($node, NodeKind::FunctionCall) : null;
        $name = null === $call ? null : $this->child($call, NodeKind::Expression);
        if (null === $call || null === $name || 'sprintf' !== strtolower(ltrim($this->file->getText($name), '\\'))) {
            return null;
        }

        $arguments = [];
        foreach ($this->arguments($call) as [, $value]) {
            $arguments[] = $value;
        }

        return $arguments;
    }

    private static function decode(string $literal): string
    {
        $literal = ltrim($literal, 'bB');
        $text = substr($literal, 1, -1);

        return str_starts_with($literal, "'") ? strtr($text, ['\\\\' => '\\', "\\'" => "'"]) : stripcslashes($text);
    }

    private function unwrap(Node $node): Node
    {
        while (NodeKind::Expression === $node->kind) {
            $child = $this->file->getChildren($node)[0] ?? null;
            if (null === $child) {
                break;
            }

            $node = $child;
        }

        return $node;
    }

    private function child(Node $node, NodeKind $kind): ?Node
    {
        foreach ($this->file->getChildren($node) as $child) {
            if ($child->kind === $kind) {
                return $child;
            }
        }

        return null;
    }
}
