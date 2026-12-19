<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Traits;

use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use UnexpectedValueException;

use function get_debug_type;
use function is_int;
use function is_string;
use function sprintf;

use const Kaspi\DiContainer\TAG_PRIORITY;

/**
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 * @phpstan-import-type Tags from DiTaggedDefinitionInterface
 */
trait TagsTrait
{
    use FreezeTrait;

    /**
     * Binding tags using the `bindTag()` method.
     *
     * @var Tags
     *
     * @see \Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface::bindTag()
     */
    private array $tags = [];

    public function bindTag(string $name, array $options = [], int|string|null $priority = null): static
    {
        if ($this->isFrozen) {
            throw new DiDefinitionException(
                sprintf('Cannot call \%s::bindTag() on a frozen definition.', static::class)
            );
        }

        $this->tags[$name] = [TAG_PRIORITY => $priority] + $options;

        return $this;
    }

    /**
     * @return Tags
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function getTag(string $name): ?array
    {
        return $this->getTags()[$name] ?? null;
    }

    public function hasTag(string $name): bool
    {
        return isset($this->getTags()[$name]);
    }

    public function getTagPriority(string $name, mixed $context = null): int|string|null
    {
        $priority = $this->getTag($name)[TAG_PRIORITY] ?? null;

        if (null === $priority || is_int($priority)) {
            return $priority;
        }

        if (!is_string($priority) || '' === $priority) {
            $entryId = $context instanceof TagMetadataResolver
                ? $context->entryId
                : null;

            throw TagsException::priorityIsInvalidType($name, $entryId, $priority);
        }

        if (!$context instanceof TagMetadataResolver) {
            return $priority;
        }

        try {
            $resolvedPriority = $context->parameters->resolveValue($priority);

            if (null === $resolvedPriority || is_int($resolvedPriority)
                || (is_string($resolvedPriority) && '' !== $resolvedPriority)) {
                return $resolvedPriority;
            }

            $gotType = '' === $resolvedPriority
                ? 'an empty string'
                : '"'.get_debug_type($resolvedPriority).'"';

            throw new UnexpectedValueException(
                sprintf('The priority must be a non-empty string, an integer, or null, got %s', $gotType)
            );
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
            throw TagsException::resolvePriorityIsInvalidType($name, $context->entryId, $priority, $e);
        }
    }
}
