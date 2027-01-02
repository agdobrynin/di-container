<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Attributes;

use Attribute;
use Kaspi\DiContainer\Exception\AutowireAttributeException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface;

use function count;
use function is_array;
use function is_string;
use function sprintf;

/**
 * @phpstan-import-type DiDefinitionType from DiDefinitionArgumentsInterface
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final class DiFactory
{
    /**
     * @param array{0: class-string|non-empty-string, 1: non-empty-string}|class-string|non-empty-string $definition
     * @param array<non-empty-string|non-negative-int, DiDefinitionType|mixed>                           $arguments  arguments for a factory method or callable type
     */
    public function __construct(
        public readonly array|string $definition,
        public readonly ?bool $isSingleton = null,
        public readonly array $arguments = [],
    ) {
        if (is_array($this->definition)) {
            if (2 !== count($this->definition)
                || !isset($this->definition[0], $this->definition[1])
                || !is_string($this->definition[0])
                || !is_string($this->definition[1])
                || '' === $this->definition[0]
                || '' === $this->definition[1]
            ) {
                throw new AutowireAttributeException(
                    sprintf(
                        'The $definition parameter for attribute #[\%s] is invalid: '
                        .'the array must contain two non-empty strings at keys 0 and 1, %s given.',
                        self::class,
                        ExceptionValueFormatter::formatValue($this->definition, maxDepth: 1, maxItems: 3),
                    )
                );
            }
        } elseif ('' === $this->definition) {
            throw new AutowireAttributeException(
                sprintf(
                    'The $definition parameter for attribute #[\%s] is invalid: '
                    .'the string must be non-empty.',
                    self::class,
                )
            );
        }
    }
}
