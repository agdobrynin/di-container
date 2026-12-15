<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Throwable;

use function get_debug_type;
use function is_string;
use function sprintf;

final class DiDefinitionTaggedAsException extends DiDefinitionException
{
    public static function paramKey(string $tag): self
    {
        return new self(
            sprintf(
                '%s. Parameter $key for %s::__construct() must be non-empty string.',
                self::prefixMsg($tag),
                DiDefinitionTaggedAs::class
            )
        );
    }

    public static function resolvePlaceholderKeyDefaultMethod(string $tag, string $placeholder, Throwable $e): self
    {
        return new self(
            sprintf(
                '%s. An error occurred while resolving the placeholder "%s"'
                .' passed via the $keyDefaultMethod parameter to "%s::__construct()".',
                self::prefixMsg($tag),
                $placeholder,
                DiDefinitionTaggedAs::class,
            ),
            previous: $e,
        );
    }

    public static function metadataValueStr(string $containerIdentifier, string $tag, string $metadataName, mixed $metadataValue): self
    {
        return new self(
            sprintf(
                '%s. The metadata "%s" for container entry "%s" must be a non-empty string, got %s.',
                self::prefixMsg($tag),
                $metadataName,
                $containerIdentifier,
                self::nonEmptyStringOrType($metadataValue)
            )
        );
    }

    public static function resolvePlaceholder(string $containerIdentifier, string $tag, string $metadataName, string $placeholder, Throwable $e): self
    {
        return new self(
            sprintf(
                '%s. Cannot resolve placeholder "%s" in metadata "%s" for the container entry "%s".',
                self::prefixMsg($tag),
                $placeholder,
                $metadataName,
                $containerIdentifier,
            ),
            previous: $e,
        );
    }

    public static function resolvedValueStrByPlaceholder(string $containerIdentifier, string $tag, string $metadataName, string $placeholder, mixed $metadataValue): self
    {
        return new self(
            sprintf(
                '%s. The resolved value for placeholder "%s" in metadata "%s" for the container entry "%s"'
                .' must be a non-empty string, got %s.',
                self::prefixMsg($tag),
                $placeholder,
                $metadataName,
                $containerIdentifier,
                self::nonEmptyStringOrType($metadataValue),
            ),
        );
    }

    public static function methodGettingItemId(string $containerIdentifier, string $tag, string $metadataName, string $metadataValue, string $classString): self
    {
        return new self(
            sprintf(
                '%s. Invalid method name "%s" for container entry "%s".'
                .' Metadata "%s" must be a string in the format "self::methodName" referencing a method in class "%s".',
                self::prefixMsg($tag),
                $metadataValue,
                $containerIdentifier,
                $metadataName,
                $classString,
            ),
        );
    }

    /**
     * @param array{string, string} $callable
     */
    public static function cannotExecMethodGettingItemId(string $containerIdentifier, string $tag, string $metadataName, array $callable, Throwable $e): self
    {
        return new self(
            sprintf(
                '%s. Cannot invoke method "%s::%s()" from metadata "%s" to resolve the identifier for tagged container entry "%s".',
                self::prefixMsg($tag),
                $callable[0],
                $callable[1],
                $metadataName,
                $containerIdentifier,
            ),
            previous: $e,
        );
    }

    /**
     * @param array{string, string} $callable
     */
    public static function cannotExecDefaultMethodGettingItemId(string $containerIdentifier, string $tag, array $callable, Throwable $e): self
    {
        return new self(
            sprintf(
                '%s. Cannot invoke method "%s::%s()" passed via the $keyDefaultMethod parameter to "%s::__construct()"'
                .' to resolve the identifier for tagged container entry "%s".',
                self::prefixMsg($tag),
                $callable[0],
                $callable[1],
                DiDefinitionTaggedAs::class,
                $containerIdentifier,
            ),
            previous: $e,
        );
    }

    /**
     * @param array{string, string} $callable
     */
    public static function notCallableMethodGettingItemId(string $containerIdentifier, string $tag, string $metadataName, array $callable): self
    {
        return new self(
            sprintf(
                '%s. Cannot invoke method defined as default from metadata "%s" to resolve the identifier for tagged container entry "%s".'
                .' Method "%s::%s()" must exist and be public static.',
                self::prefixMsg($tag),
                $metadataName,
                $containerIdentifier,
                $callable[0],
                $callable[1],
            )
        );
    }

    public static function keyDefaultMethodValueStr(string $tag, string $keyDefaultMethodPlaceholder, mixed $value): self
    {
        return new self(
            sprintf(
                '%s. The resolved value for placeholder "%s"'
                .' passed via the $keyDefaultMethod parameter to "%s::__construct()"'
                .' must be a non-empty string, got %s.',
                self::prefixMsg($tag),
                $keyDefaultMethodPlaceholder,
                DiDefinitionTaggedAs::class,
                self::nonEmptyStringOrType($value)
            )
        );
    }

    private static function prefixMsg(string $tag): string
    {
        return sprintf('An error occurred in the collection for the tag "%s"', $tag);
    }

    private static function nonEmptyStringOrType(mixed $metadataValue): string
    {
        return is_string($metadataValue)
            ? 'an empty string'
            : 'type "'.get_debug_type($metadataValue).'"';
    }
}
