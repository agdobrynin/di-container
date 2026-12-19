<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;

use function get_debug_type;
use function is_string;
use function lcfirst;
use function rtrim;
use function sprintf;

final class DiDefinitionTaggedAsException extends DiDefinitionException
{
    public static function paramKey(string $entryId, string $tag): self
    {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata: '
                .'the value of the $key parameter must be a non-empty, non-whitespace string. '
                .'The $key parameter may be defined via the helper function "\Kaspi\DiContainer\diTagged()" or the "%s" attribute '
                .'and passed into the "%s" container definition.',
                $entryId,
                $tag,
                TaggedAs::class,
                DiDefinitionTaggedAs::class,
            )
        );
    }

    public static function keyInvalidType(
        string $entryId,
        string $tag,
        string $metadataName,
        mixed $metadataValue,
        ?string $placeholder = null,
    ): self {
        $placeHolderMessage = null !== $placeholder
            ? sprintf(' The metadata "%s" was resolved from placeholder "%s".', $metadataName, $placeholder)
            : '';

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata "%s": '
                .'the value must be a non-empty string, got %s.%s',
                $entryId,
                $tag,
                $metadataName,
                self::nonEmptyStringOrType($metadataValue),
                $placeHolderMessage,
            )
        );
    }

    public static function invalidMetadata(string $entryId, string $tag, Throwable $e): self
    {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata: %s',
                $entryId,
                $tag,
                self::metadataCauseBy($e),
            ),
            previous: $e
        );
    }

    public static function methodGettingItemId(
        string $entryId,
        string $tag,
        string $metadataName,
        string $metadataValue,
        string $placeholder,
        string $classString
    ): self {
        $placeHolderMessage = $metadataValue !== $placeholder
            ? sprintf(' The metadata value was resolved from placeholder "%s".', $placeholder)
            : '';

        return new self(
            sprintf(
                'The container entry with identifier "%s" with tag "%s" has invalid metadata "%s": '
                .'the method name for getting the collection item identifier must be a string in the format "self::methodName", '
                .'where "methodName" is an existing public static method on class "%s", got "%s".%s',
                $entryId,
                $tag,
                $metadataName,
                $classString,
                $metadataValue,
                $placeHolderMessage,
            ),
        );
    }

    public static function cannotExecMethodGettingItemId(
        string $entryId,
        string $tag,
        string $metadataName,
        string $metadataValue,
        string $placeholder,
        Throwable $e,
    ): self {
        $placeHolderMessage = $metadataValue !== $placeholder
            ? sprintf(' The metadata value was resolved from placeholder "%s".', $placeholder)
            : '';

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" '
                .'cannot invoke method to get the collection item identifier: '
                .'%s. The metadata "%s" has value "%s".%s',
                $entryId,
                $tag,
                lcfirst(rtrim($e->getMessage(), '.')),
                $metadataName,
                $metadataValue,
                $placeHolderMessage,
            ),
            previous: $e,
        );
    }

    public static function resolvePlaceholderKeyDefaultMethod(
        string $entryId,
        string $tag,
        string $metadataValue,
        Throwable $e,
    ): self {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" cannot resolve placeholder "%s" for '
                .'the $keyDefaultMethod parameter: %s. '
                .'The $keyDefaultMethod parameter may be defined via '
                .'the helper function "\Kaspi\DiContainer\diTagged()" or the "%s" attribute '
                .'and passed into the "%s" container definition.',
                $entryId,
                $tag,
                $metadataValue,
                lcfirst(rtrim($e->getMessage(), '.')),
                TaggedAs::class,
                DiDefinitionTaggedAs::class,
            ),
            previous: $e,
        );
    }

    public static function cannotExecDefaultMethodGettingItemId(
        string $entryId,
        string $tag,
        string $keyDefaultMethod,
        string $resolvedKeyDefaultMethod,
        Throwable $e,
    ): self {
        $placeHolderMessage = $resolvedKeyDefaultMethod !== $keyDefaultMethod
            ? sprintf(' The method name was resolved from placeholder "%s".', $keyDefaultMethod)
            : '';

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" '
                .'cannot invoke default method "%s()" to get the collection item identifier: %s.%s'
                .'The $keyDefaultMethod parameter may be defined via '
                .'the helper function "\Kaspi\DiContainer\diTagged()" or the "%s" attribute '
                .'and passed into the "%s" container definition.',
                $entryId,
                $tag,
                $resolvedKeyDefaultMethod,
                rtrim($e->getMessage(), '.'),
                $placeHolderMessage,
                TaggedAs::class,
                DiDefinitionTaggedAs::class,
            ),
            previous: $e,
        );
    }

    private static function metadataCauseBy(Throwable $e): string
    {
        if ($e instanceof ParameterNotFoundExceptionInterface) {
            return 'a container parameter was not found while resolving a placeholder';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'an error occurred while resolving a container parameter';
        }

        return lcfirst(rtrim($e->getMessage(), '.'));
    }

    private static function nonEmptyStringOrType(mixed $metadataValue): string
    {
        return is_string($metadataValue)
            ? 'an empty string'
            : 'type "'.get_debug_type($metadataValue).'"';
    }
}
