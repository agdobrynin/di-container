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
use function lcfirst;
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
                self::metadataCauseBy($e),
                $placeholder,
            ),
            previous: $e,
        );
    }

    public static function priorityMethodIsInvalidType(
        string $tag,
        mixed $priorityMethod,
        bool $viaAttribute,
        ?string $entryId,
        ?string $placeholder,
    ): self {
        $causedBy = sprintf(
            '%s must be a non-empty, non-whitespace string, got %s',
            self::wherePriorityMethodDefined($viaAttribute),
            self::gotType($priorityMethod),
        );

        $placeholderMessage = null !== $placeholder
            ? sprintf(' The priority method was specified via placeholder "%s".', $placeholder)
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

    public static function metadataIsInvalid(string $tag, string $entryId, Throwable $e): self
    {
        return new self(
            sprintf(
                'The container entry with identifier "%s" and tag "%s" has invalid metadata: %s.',
                $entryId,
                $tag,
                self::metadataCauseBy($e),
            ),
            previous: $e
        );
    }

    public static function priority()
    {

    }

    private static function wherePriorityMethodDefined(bool $viaAttribute): string
    {
        return $viaAttribute
            ? sprintf('the value passed via the $priorityMethod parameter of the "%s" attribute', Tag::class)
            : sprintf('the value passed via the "%s" key in the $options parameter of "bindTag()"', TAG_PRIORITY_METHOD);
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
            return 'container parameter not found when resolving placeholder';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'an error occurred while resolving a container parameter';
        }

        return lcfirst(rtrim($e->getMessage(), '.'));
    }
}
