<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;
use UnexpectedValueException;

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
        ?string $placeholder,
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
                self::gotType($metadataValue),
                $placeHolderMessage,
            )
        );
    }

    public static function invalidMetadata(
        string $entryId,
        string $tag,
        ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e
    ): self {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata: %s.',
                $entryId,
                $tag,
                self::causedByMessage($e),
            ),
            previous: $e
        );
    }

    public static function keyMethodNotFound(
        string $entryId,
        string $tag,
        string $metadataName,
        string $metadataValue,
        string $callableName,
        ?string $placeholder,
    ): self {
        $placeHolderMessage = null !== $placeholder
            ? sprintf(' The metadata value was resolved from placeholder "%s".', $placeholder)
            : '';

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata "%s": '
                .'the method for getting the collection item identifier must exist and be public and static, got "%s()".%s '
                .'The metadata value "%s" must be a string in the format "self::methodName", '
                .'where "methodName" is an existing public static method.',
                $entryId,
                $tag,
                $metadataName,
                $callableName,
                $placeHolderMessage,
                $metadataValue,
            ),
        );
    }

    public static function invalidReturnType(string $entryId, string $tag, UnexpectedValueException $e): self
    {
        $exceptionMessage = lcfirst($e->getMessage());

        return new self(
            sprintf(
                'The method for getting the collection item identifier returned an unexpected value '
                .'for the container entry with identifier "%s" and tag "%s": %s',
                $entryId,
                $tag,
                $exceptionMessage,
            ),
            previous: $e,
        );
    }

    public static function invokeMethod(
        string $entryId,
        string $tag,
        string $callableName,
        string $humanReadableMethodName,
        Throwable $e
    ): self {
        return new self(
            sprintf(
                'Cannot invoke %s "%s()" for getting the collection item identifier '
                .'on the container entry with identifier "%s" and tag "%s".',
                $humanReadableMethodName,
                $callableName,
                $entryId,
                $tag,
            ),
            previous: $e,
        );
    }

    public static function resolvePlaceholderKeyDefaultMethod(
        string $entryId,
        string $tag,
        string $metadataValue,
        ParameterExceptionInterface|ParameterNotFoundExceptionInterface|string $e,
    ): self {
        return new self(
            sprintf(
                'Cannot resolve placeholder "%s" for the default method for getting the collection item identifier: %s. '
                .'The default method is needed for the container entry with identifier "%s" and tag "%s". '
                .'The $keyDefaultMethod parameter may be defined via '
                .'the helper function "\Kaspi\DiContainer\diTagged()" or the "%s" attribute '
                .'and passed into a "%s" container definition.',
                $metadataValue,
                self::causedByMessage($e),
                $entryId,
                $tag,
                TaggedAs::class,
                DiDefinitionTaggedAs::class,
            ),
            previous: !is_string($e) ? $e : null,
        );
    }

    public static function gotType(mixed $value): string
    {
        return match (true) {
            !is_string($value) => '"'.get_debug_type($value).'"',
            '' === $value => 'an empty string',
            default => 'a whitespace string',
        };
    }

    private static function causedByMessage(ParameterExceptionInterface|ParameterNotFoundExceptionInterface|string $e): string
    {
        if ($e instanceof ParameterNotFoundExceptionInterface) {
            return 'a container parameter was not found while resolving a placeholder';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'an error occurred while resolving a container parameter';
        }

        return lcfirst(rtrim($e, '.'));
    }
}
