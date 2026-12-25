<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Exception\DiDefinitionException;

use function count;
use function get_debug_type;
use function is_array;
use function is_string;
use function sprintf;
use function trim;

/**
 * @internal
 *
 * Formatted exceptions for `DiContainer::invoke()` method
 *
 * @see \Kaspi\DiContainer\DiContainer::invoke()
 */
final class InvokeMethodException extends DiDefinitionException
{
    /**
     * @param mixed[]|string $definition
     */
    public static function invalidDefinition(array|string $definition): self
    {
        return new self(
            sprintf('Cannot create callable from %s.', self::debugType($definition))
        );
    }

    public static function invalidClassObject(string $id, mixed $value): self
    {
        return new self(
            sprintf(
                'The entry retrieved from the container via the identifier "%s" must be an object, got %s.',
                $id,
                self::debugType($value)
            )
        );
    }

    private static function debugType(mixed $value): string
    {
        if (is_string($value)) {
            return match (true) {
                '' === $value => 'an empty string',
                '' === trim($value) => 'a whitespace string',
                default => 'string "'.$value.'"',
            };
        }

        return match (true) {
            [] === $value => 'an empty array',
            is_array($value) => '"array('.count($value).'){}"',
            default => '"'.get_debug_type($value).'"',
        };
    }
}
