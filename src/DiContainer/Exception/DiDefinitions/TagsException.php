<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;

use function get_debug_type;
use function is_string;
use function rtrim;
use function sprintf;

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
                    self::nonEmptyStringOrType($priority),
                )
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority: '
                .'the priority must be a non-empty string, an integer, or null, got %s.',
                $entryId,
                $tag,
                self::nonEmptyStringOrType($priority),
            )
        );
    }

    public static function resolvePriorityInvalidType(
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
                rtrim(self::causeBy($e), '.'),
                $placeholder,
            ),
            previous: $e,
        );
    }

    public static function priorityMethodInvalidTypeByTagAttr(string $tag, mixed $priorityMethod, ?string $entryId): self
    {
        $gotType = match (true) {
            !is_string($priorityMethod) => '"'.get_debug_type($priorityMethod).'"',
            '' === $priorityMethod => 'an empty string',
            default => 'whitespace string',
        };

        $causedBy = sprintf(
            'the value was passed via the $priorityMethod parameter of the "%s" attribute '
            .'be a non-empty, non-whitespace string, got %s.',
            Tag::class,
            $gotType,
        );

        if (null === $entryId) {
            return new self(
                sprintf('Priority method name for tag "%s" is invalid: %s', $tag, $causedBy)
            );
        }

        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has an invalid priority method: %s',
                $entryId,
                $tag,
                $causedBy,
            )
        );
    }

    // TODO The code below hasn’t been refactored yet!

    public static function priorityMethodInvalidTypeByBindTag(string $tag, mixed $priorityMethod): self
    {
        return new self(
            sprintf(
                'Priority method name for tag "%s" must be a non-empty string, got %s.'
                .' The value was passed via the "%s" key in the $options parameter of "bindTag()".',
                $tag,
                self::nonEmptyStringOrType($priorityMethod),
                TAG_PRIORITY_METHOD,
            )
        );
    }

    /**
     * @param non-empty-string $tag
     * @param non-empty-string $placeholder
     * @param non-empty-string $humanReadableFor
     * @param non-empty-string $entryId
     */
    public static function cannotResolvePlaceholder(
        string $tag,
        string $placeholder,
        string $humanReadableFor,
        string $entryId,
        ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e
    ): self {
        return new self(
            sprintf(
                'Cannot resolve placeholder "%s" for the %s of the container entry with identifier "%s" and tag "%s".',
                $placeholder,
                $humanReadableFor,
                $entryId,
                $tag,
            ),
            previous: $e,
        );
    }

    /**
     * @param non-empty-string $tag
     * @param non-empty-string $placeholder
     * @param non-empty-string $entryId
     */
    public static function unsupportedTypeOfPriority(string $tag, string $placeholder, mixed $resolvedPriority, string $entryId): self
    {
        return new self(
            sprintf(
                'The container entry with identifier "%s" has an invalid resolved priority for tag "%s".'
                .' The priority value (represented by the placeholder "%s") must be a non-empty string, an integer, or null, got %s.',
                $entryId,
                $tag,
                $placeholder,
                self::nonEmptyStringOrType($resolvedPriority),
            )
        );
    }

    private static function causeBy(Throwable $e): string
    {
        if ($e instanceof ParameterNotFoundExceptionInterface) {
            return 'Container parameter not found when resolving placeholder.';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'An error occurred while resolving a container parameter.';
        }

        return $e->getMessage();
    }

    private static function nonEmptyStringOrType(mixed $metadataValue): string
    {
        return is_string($metadataValue)
            ? 'an empty string'
            : 'type "'.get_debug_type($metadataValue).'"';
    }
}
