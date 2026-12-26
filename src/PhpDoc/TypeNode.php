<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\PhpDoc;

/**
 * A PHPDoc type and the types inside it, down to single names.
 *
 * {@see TypeExpression} only splits the outermost union or intersection.
 *
 * Ported from PHP-CS-Fixer's `DocBlock\TypeExpression` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class TypeNode
{
    private bool $isCompositeType = false;

    /** @var '&'|'|'|null null for a type that is not composite */
    private ?string $typesGlue = null;

    /** @var list<array{start_index: int, expression: self}> */
    private array $innerTypeExpressions = [];

    /** @throws \UnexpectedValueException when the value is not a type */
    public function __construct(
        private readonly string $value,
    ) {
        $this->parse();
    }

    public function toString(): string
    {
        return $this->value;
    }

    /**
     * The members of a union or intersection, else the type itself.
     *
     * @return list<string>
     */
    public function getTypes(): array
    {
        if ($this->isCompositeType) {
            return array_map(
                static fn (array $type) => $type['expression']->toString(),
                $this->innerTypeExpressions,
            );
        }

        return [$this->value];
    }

    /** @return '&'|'|'|null */
    public function getTypesGlue(): ?string
    {
        return $this->typesGlue;
    }

    public function isCompositeType(): bool
    {
        return $this->isCompositeType;
    }

    /**
     * @param \Closure(self): self $callback
     */
    public function mapTypes(\Closure $callback): self
    {
        $value = $this->value;
        $startIndexOffset = 0;

        foreach ($this->innerTypeExpressions as [
            'start_index' => $startIndexOrig,
            'expression' => $inner,
        ]) {
            $innerValueOrig = $inner->value;

            $inner = $inner->mapTypes($callback);

            if ($inner->value !== $innerValueOrig) {
                $value = substr_replace(
                    $value,
                    $inner->value,
                    $startIndexOrig + $startIndexOffset,
                    strlen($innerValueOrig),
                );

                $startIndexOffset += strlen($inner->value) - strlen($innerValueOrig);
            }
        }

        $type = $value === $this->value
            ? $this
            : new self($value);

        return $callback($type);
    }

    /**
     * @param \Closure(self, self): (-1|0|1) $compareCallback
     */
    public function sortTypes(\Closure $compareCallback): self
    {
        return $this->mapTypes(function (self $type) use ($compareCallback): self {
            if (!$type->isCompositeType) {
                return $type;
            }

            // `usort()` is stable.
            $innerTypeExpressions = $type->innerTypeExpressions;
            usort(
                $innerTypeExpressions,
                static fn (array $a, array $b): int => $compareCallback($a['expression'], $b['expression']),
            );

            if ($innerTypeExpressions !== $type->innerTypeExpressions) {
                $value = implode(
                    (string) $type->typesGlue,
                    array_map(static fn (array $v): string => $v['expression']->toString(), $innerTypeExpressions),
                );

                return new self($value);
            }

            return $type;
        });
    }

    private function parse(): void
    {
        $seenGlues = null;
        $innerValues = [];

        $index = 0;
        while (true) {
            self::match(
                '{\G'.self::singleType().'(?<glue_raw>\h*(?<glue>[|&])\h*(?!$)|$)}',
                $this->value,
                $matches,
                \PREG_OFFSET_CAPTURE,
                $index,
            );

            if ([] === $matches) {
                throw new \UnexpectedValueException('Unable to parse PHPDoc type '.var_export($this->value, true));
            }

            if (null === $seenGlues) {
                if ('' === self::text($matches, 'glue')) {
                    break;
                }

                $seenGlues = ['|' => false, '&' => false];
            }

            if ('' !== self::text($matches, 'glue')) {
                $seenGlues[self::text($matches, 'glue')] = true;
            }

            $innerValues[] = [
                'start_index' => $index,
                'value' => self::text($matches, 'type'),
                'next_glue' => self::text($matches, 'glue'),
                'next_glue_raw' => self::text($matches, 'glue_raw'),
            ];

            $consumedValueLength = strlen(self::text($matches, 0));
            $index += $consumedValueLength;

            if (strlen($this->value) <= $index) {
                $seenGlues = array_filter($seenGlues);

                $this->isCompositeType = true;
                $this->typesGlue = isset($seenGlues['|']) ? '|' : '&';

                if (1 === count($seenGlues)) {
                    foreach ($innerValues as $innerValue) {
                        $this->innerTypeExpressions[] = [
                            'start_index' => $innerValue['start_index'],
                            'expression' => new self($innerValue['value']),
                        ];
                    }
                } else {
                    for ($i = 0; $i < count($innerValues); ++$i) {
                        $innerStartIndex = $innerValues[$i]['start_index'];
                        $innerValue = '';
                        while (true) {
                            $innerValue .= $innerValues[$i]['value'];

                            if (($innerValues[$i]['next_glue'] ?: $this->typesGlue) === $this->typesGlue) {
                                break;
                            }

                            $innerValue .= $innerValues[$i]['next_glue_raw'];

                            ++$i;
                        }

                        $this->innerTypeExpressions[] = [
                            'start_index' => $innerStartIndex,
                            'expression' => new self($innerValue),
                        ];
                    }
                }

                return;
            }
        }

        $this->isCompositeType = false;

        if ('' !== self::text($matches, 'nullable')) {
            $this->innerTypeExpressions[] = [
                'start_index' => strlen(self::text($matches, 'nullable')),
                'expression' => new self(substr(self::text($matches, 'type'), strlen(self::text($matches, 'nullable')))),
            ];
        } elseif ('' !== self::text($matches, 'array')) {
            $this->innerTypeExpressions[] = [
                'start_index' => 0,
                'expression' => new self(substr(self::text($matches, 'type'), 0, -strlen(self::text($matches, 'array')))),
            ];
        } elseif ('' !== self::text($matches, 'generic') && 0 === self::start($matches, 'generic')) {
            $this->innerTypeExpressions[] = [
                'start_index' => 0,
                'expression' => new self(self::text($matches, 'generic_name')),
            ];

            $this->parseCommaSeparatedInnerTypes(
                strlen(self::text($matches, 'generic_name')) + strlen(self::text($matches, 'generic_start')),
                self::text($matches, 'generic_types'),
            );
        } elseif ('' !== self::text($matches, 'callable') && 0 === self::start($matches, 'callable')) {
            $this->innerTypeExpressions[] = [
                'start_index' => 0,
                'expression' => new self(self::text($matches, 'callable_name')),
            ];

            $this->parseCallableTemplateInnerTypes(
                strlen(self::text($matches, 'callable_name'))
                    + strlen(self::text($matches, 'callable_template_start')),
                self::text($matches, 'callable_template_inners'),
            );

            $this->parseCallableArgumentTypes(
                strlen(self::text($matches, 'callable_name'))
                    + strlen(self::text($matches, 'callable_template'))
                    + strlen(self::text($matches, 'callable_start')),
                self::text($matches, 'callable_arguments'),
            );

            if ('' !== self::text($matches, 'callable_return')) {
                $this->innerTypeExpressions[] = [
                    'start_index' => strlen($this->value) - strlen(self::text($matches, 'callable_return')),
                    'expression' => new self(self::text($matches, 'callable_return')),
                ];
            }
        } elseif ('' !== self::text($matches, 'array_shape') && 0 === self::start($matches, 'array_shape')) {
            $this->innerTypeExpressions[] = [
                'start_index' => 0,
                'expression' => new self(self::text($matches, 'array_shape_name')),
            ];

            $nextIndex = strlen(self::text($matches, 'array_shape_name')) + strlen(self::text($matches, 'array_shape_start'));

            $this->parseArrayShapeInnerTypes(
                $nextIndex,
                self::text($matches, 'array_shape_inners'),
            );

            if ('' !== self::text($matches, 'array_shape_unsealed_type')) {
                $nextIndex +=
                    strlen(self::text($matches, 'array_shape_inners'))
                    + strlen(self::text($matches, 'array_shape_unsealed_variadic'))
                    + strlen(self::text($matches, 'array_shape_unsealed_type_start'));

                $this->innerTypeExpressions[] = [
                    'start_index' => $nextIndex,
                    'expression' => new self(self::text($matches, 'array_shape_unsealed_type_a')),
                ];

                if ('' !== self::text($matches, 'array_shape_unsealed_type_b')) {
                    $nextIndex +=
                        strlen(self::text($matches, 'array_shape_unsealed_type_a'))
                        + strlen(self::text($matches, 'array_shape_unsealed_type_comma'));

                    $this->innerTypeExpressions[] = [
                        'start_index' => $nextIndex,
                        'expression' => new self(self::text($matches, 'array_shape_unsealed_type_b')),
                    ];
                }
            }
        } elseif ('' !== self::text($matches, 'parenthesized') && 0 === self::start($matches, 'parenthesized')) {
            $index = strlen(self::text($matches, 'parenthesized_start'));

            if ('' !== self::text($matches, 'conditional')) {
                if ('' !== self::text($matches, 'conditional_cond_left_types')) {
                    $this->innerTypeExpressions[] = [
                        'start_index' => $index,
                        'expression' => new self(self::text($matches, 'conditional_cond_left_types')),
                    ];
                }

                $index += strlen(self::text($matches, 'conditional_cond_left')) + strlen(self::text($matches, 'conditional_cond_middle'));

                $this->innerTypeExpressions[] = [
                    'start_index' => $index,
                    'expression' => new self(self::text($matches, 'conditional_cond_right_types')),
                ];

                $index += strlen(self::text($matches, 'conditional_cond_right_types')) + strlen(self::text($matches, 'conditional_true_start'));

                $this->innerTypeExpressions[] = [
                    'start_index' => $index,
                    'expression' => new self(self::text($matches, 'conditional_true_types')),
                ];

                $index += strlen(self::text($matches, 'conditional_true_types')) + strlen(self::text($matches, 'conditional_false_start'));

                $this->innerTypeExpressions[] = [
                    'start_index' => $index,
                    'expression' => new self(self::text($matches, 'conditional_false_types')),
                ];
            } else {
                $this->innerTypeExpressions[] = [
                    'start_index' => $index,
                    'expression' => new self(self::text($matches, 'parenthesized_types')),
                ];
            }
        } elseif ('' !== self::text($matches, 'class_constant')) {
            $this->innerTypeExpressions[] = [
                'start_index' => 0,
                'expression' => new self(self::text($matches, 'class_constant_name')),
            ];
        }
    }

    private function parseCommaSeparatedInnerTypes(int $startIndex, string $value): void
    {
        $index = 0;
        while (strlen($value) !== $index) {
            self::match(
                '{\G'.TypeExpression::REGEX_TYPES.'(?:\h*,[\h\v*]*|$)}',
                $value,
                $matches,
                0,
                $index,
            );

            $this->innerTypeExpressions[] = [
                'start_index' => $startIndex + $index,
                'expression' => new self(self::text($matches, 'types')),
            ];

            $index += self::consumed(strlen(self::text($matches, 0)));
        }
    }

    private function parseCallableTemplateInnerTypes(int $startIndex, string $value): void
    {
        $index = 0;
        while (strlen($value) !== $index) {
            self::match(
                '{\G(?:(?=1)0'.TypeExpression::REGEX_TYPES.'|(?<_callable_template_inner>(?&callable_template_inner))(?:\h*,\h*|$))}',
                $value,
                $prematches,
                0,
                $index,
            );
            $consumedValue = self::text($prematches, '_callable_template_inner');
            $consumedValueLength = strlen($consumedValue);
            $consumedCommaLength = strlen(self::text($prematches, 0)) - $consumedValueLength;

            $addedPrefix = 'Closure<';
            self::match(
                '{^'.TypeExpression::REGEX_TYPES.'$}',
                $addedPrefix.$consumedValue.'>(): void',
                $matches,
                \PREG_OFFSET_CAPTURE,
            );

            if ('' !== self::text($matches, 'callable_template_inner_b')) {
                $this->innerTypeExpressions[] = [
                    'start_index' =>
                        $startIndex + $index + self::start($matches, 'callable_template_inner_b_types')
                            - strlen($addedPrefix),
                    'expression' => new self(self::text($matches, 'callable_template_inner_b_types')),
                ];
            }

            if ('' !== self::text($matches, 'callable_template_inner_d')) {
                $this->innerTypeExpressions[] = [
                    'start_index' =>
                        $startIndex + $index + self::start($matches, 'callable_template_inner_d_types')
                            - strlen($addedPrefix),
                    'expression' => new self(self::text($matches, 'callable_template_inner_d_types')),
                ];
            }

            $index += self::consumed($consumedValueLength + $consumedCommaLength);
        }
    }

    private function parseCallableArgumentTypes(int $startIndex, string $value): void
    {
        $index = 0;
        while (strlen($value) !== $index) {
            self::match(
                '{\G(?:(?=1)0'.TypeExpression::REGEX_TYPES.'|(?<_callable_argument>(?&callable_argument))(?:\h*,\h*|$))}',
                $value,
                $prematches,
                0,
                $index,
            );
            $consumedValue = self::text($prematches, '_callable_argument');
            $consumedValueLength = strlen($consumedValue);
            $consumedCommaLength = strlen(self::text($prematches, 0)) - $consumedValueLength;

            $addedPrefix = 'Closure(';
            self::match(
                '{^'.TypeExpression::REGEX_TYPES.'$}',
                $addedPrefix.$consumedValue.'): void',
                $matches,
                \PREG_OFFSET_CAPTURE,
            );

            $this->innerTypeExpressions[] = [
                'start_index' => $startIndex + $index,
                'expression' => new self(self::text($matches, 'callable_argument_type')),
            ];

            $index += self::consumed($consumedValueLength + $consumedCommaLength);
        }
    }

    private function parseArrayShapeInnerTypes(int $startIndex, string $value): void
    {
        $index = 0;
        while (strlen($value) !== $index) {
            self::match(
                '{\G(?:(?=1)0'.TypeExpression::REGEX_TYPES.'|(?<_array_shape_inner>(?&array_shape_inner))(?:\h*,[\h\v*]*|$))}',
                $value,
                $prematches,
                0,
                $index,
            );
            $consumedValue = self::text($prematches, '_array_shape_inner');
            $consumedValueLength = strlen($consumedValue);
            $consumedCommaLength = strlen(self::text($prematches, 0)) - $consumedValueLength;

            $addedPrefix = 'array{';
            self::match(
                '{^'.TypeExpression::REGEX_TYPES.'$}',
                $addedPrefix.$consumedValue.'}',
                $matches,
                \PREG_OFFSET_CAPTURE,
            );

            $this->innerTypeExpressions[] = [
                'start_index' =>
                    $startIndex + $index + self::start($matches, 'array_shape_inner_value')
                        - strlen($addedPrefix),
                'expression' => new self(self::text($matches, 'array_shape_inner_value')),
            ];

            $index += self::consumed($consumedValueLength + $consumedCommaLength);
        }
    }

    /** @throws \UnexpectedValueException when a part of a type could not be matched */
    private static function consumed(int $length): int
    {
        return $length > 0 ? $length : throw new \UnexpectedValueException('Unable to parse a part of a PHPDoc type.');
    }

    /**
     * The expression for one type, which {@see TypeExpression} keeps to itself.
     */
    private static function singleType(): string
    {
        /** @var string|null $pattern */
        static $pattern = null;

        return $pattern ??= (string) (new \ReflectionClassConstant(TypeExpression::class, 'REGEX_TYPE'))->getValue();
    }

    /**
     * As {@see Preg::match()}, with flags.
     *
     * @param 0|256                        $flags   0 or `PREG_OFFSET_CAPTURE`
     * @param array<array-key, mixed>|null $matches
     *
     * @param-out array<array-key, mixed> $matches
     */
    private static function match(string $pattern, string $subject, ?array &$matches, int $flags = 0, int $offset = 0): void
    {
        if (false === preg_match($pattern.'u', $subject, $matches, $flags, $offset)) {
            preg_match($pattern, $subject, $matches, $flags, $offset);
        }
    }

    /**
     * What a group matched, with or without offsets; empty when it did not take part.
     *
     * @param array<array-key, mixed> $matches
     */
    private static function text(array $matches, int|string $group): string
    {
        $match = $matches[$group] ?? '';
        $match = is_array($match) ? $match[0] ?? '' : $match;

        return is_string($match) ? $match : '';
    }

    /**
     * Where a group matched, for matches with offsets.
     *
     * @param array<array-key, mixed> $matches
     */
    private static function start(array $matches, string $group): int
    {
        $match = $matches[$group] ?? null;

        return is_array($match) && is_int($match[1] ?? null) ? $match[1] : -1;
    }
}
