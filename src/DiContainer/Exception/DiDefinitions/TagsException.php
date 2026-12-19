<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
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
use function ucfirst;

use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

/**
 * @internal
 *
 * Formatted exceptions for traits associated with tagged definitions
 */
final class TagsException extends DiDefinitionException
{
    public static function priorityIsInvalidType(string $tag, ?string $entryId, mixed $priority): self
    {
        if (null === $entryId) {
            return new self(
                sprintf(
                    'The priority for tag "%s" must be a non-empty string, an integer, or null, got %s.',
                    $tag,
                    self::gotType($priority),
                )
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority: '
                .'the priority must be a non-empty string, an integer, or null, got %s.',
                $entryId,
                $tag,
                self::gotType($priority),
            )
        );
    }

    public static function resolvePriorityIsInvalidType(
        string $tag,
        string $entryId,
        string $placeholder,
        Throwable $e
    ): self {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority: %s. '
                .'The priority was specified via placeholder "%s".',
                $entryId,
                $tag,
                self::metadataCauseBy($e),
                $placeholder,
            ),
            previous: $e,
        );
    }

    public static function metadataIsInvalid(string $tag, TagMetadataResolver $context, Throwable $e): self
    {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata: %s.',
                $context->entryId,
                $tag,
                self::metadataCauseBy($e),
            ),
            previous: $e
        );
    }

    public static function priorityMethodIsInvalidType(
        string $tag,
        mixed $priorityMethod,
        bool $viaAttribute,
        ?string $entryId,
        mixed $priorityMethodSrc,
    ): self {
        $causedBy = sprintf(
            'the value for the priority method must be a non-empty, non-whitespace string, got %s. %s',
            self::gotType($priorityMethod),
            self::wherePriorityMethodDefined($viaAttribute),
        );

        $placeholderMessage = is_string($priorityMethodSrc) && '' !== $priorityMethod && $priorityMethod !== $priorityMethodSrc
            ? sprintf(' The priority method was resolved via placeholder "%s".', $priorityMethodSrc)
            : '';

        if (null === $entryId) {
            return new self(
                sprintf(
                    'The priority method name for tag "%s" is invalid: %s.%s',
                    $tag,
                    $causedBy,
                    $placeholderMessage,
                )
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority method: %s.%s',
                $entryId,
                $tag,
                $causedBy,
                $placeholderMessage,
            )
        );
    }

    public static function priorityMethodNotFound(
        string $tag,
        string $callableName,
        bool $viaAttribute,
        ?string $entryId,
    ): self {
        if (null === $entryId) {
            return new self(
                sprintf(
                    'The priority method must exist and be public and static for tag "%s", got "%s()". %s.',
                    $tag,
                    $callableName,
                    self::wherePriorityMethodDefined($viaAttribute),
                )
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority method: '
                .'method must exist and be public and static, got "%s()". %s.',
                $entryId,
                $tag,
                $callableName,
                self::wherePriorityMethodDefined($viaAttribute),
            )
        );
    }

    public static function invokeMethod(
        string $tag,
        string $humanReadableMethodName,
        string $callableName,
        ?string $entryId,
        Throwable $e
    ): self {
        if (null === $entryId) {
            return new self(
                sprintf(
                    'Cannot invoke %s "%s()" for tag "%s".',
                    $humanReadableMethodName,
                    $callableName,
                    $tag,
                ),
                previous: $e,
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" cannot invoke %s "%s()".',
                $entryId,
                $tag,
                $humanReadableMethodName,
                $callableName,
            ),
            previous: $e,
        );
    }

    public static function invalidReturnType(
        string $tag,
        string $humanReadableMethodName,
        ?string $entryId,
        UnexpectedValueException $e
    ): self {
        $exceptionMessage = lcfirst($e->getMessage());

        if (null === $entryId) {
            return new self(
                sprintf(
                    '%s returned an unexpected value for tag "%s": %s',
                    ucfirst($humanReadableMethodName),
                    $tag,
                    $exceptionMessage,
                ),
                previous: $e,
            );
        }

        return new self(
            sprintf(
                '%s returned an unexpected value for the container entry with identifier "%s" and tag "%s": %s',
                ucfirst($humanReadableMethodName),
                $entryId,
                $tag,
                $exceptionMessage,
            ),
            previous: $e,
        );
    }

    private static function wherePriorityMethodDefined(bool $viaAttribute): string
    {
        return $viaAttribute
            ? sprintf('The value for the priority method was passed via the $priorityMethod parameter of the "%s" attribute', Tag::class)
            : sprintf('The value for the priority method was passed via the "%s" key in the $options parameter of "bindTag()"', TAG_PRIORITY_METHOD);
    }

    private static function gotType(mixed $value): string
    {
        return match (true) {
            !is_string($value) => '"'.get_debug_type($value).'"',
            '' === $value => 'an empty string',
            default => 'a whitespace string',
        };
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
}
