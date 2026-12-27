<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;
use UnexpectedValueException;

use function lcfirst;
use function sprintf;

final class DiDefinitionTaggedAsException extends DiDefinitionException
{
    use ExceptionTrait;

    public static function paramKey(string $tag, string $key): self
    {
        return new self(
            sprintf(
                'The $key parameter for the tagged collection with tag "%s" is invalid: '
                .'its value must be a non-empty, non-whitespace string, got %s. '
                .'The $key parameter may be defined via the helper function "\Kaspi\DiContainer\diTagged()" or the "\%s" attribute '
                .'and passed into the "\%s" container definition.',
                $tag,
                ExceptionValueFormatter::formatString($key),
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
                ExceptionValueFormatter::formatValue($metadataValue),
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
        string $tag,
        string $methodName,
        ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e,
    ): self {
        return new self(
            sprintf(
                'Cannot resolve the default method name for getting the collection item identifier from placeholder "%s" '
                .'for items with tag "%s": %s. '
                .'The $keyDefaultMethod parameter may be defined via '
                .'the helper function "\Kaspi\DiContainer\diTagged()" or the "\%s" attribute.',
                $methodName,
                $tag,
                self::causedByMessage($e),
                TaggedAs::class,
            ),
            previous: $e,
        );
    }

    public static function resolvePlaceholderPriorityDefaultMethod(
        string $tag,
        string $methodName,
        ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e,
    ): self {
        return new self(
            sprintf(
                'Cannot resolve the default priority method name for the collection with tag "%s" from placeholder "%s": %s. '
                .'The $priorityDefaultMethod parameter may be defined via '
                .'the helper function "\Kaspi\DiContainer\diTagged()" or the "\%s" attribute.',
                $tag,
                $methodName,
                self::causedByMessage($e),
                TaggedAs::class,
            ),
            previous: $e,
        );
    }
}
