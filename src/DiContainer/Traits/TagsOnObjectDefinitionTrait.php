<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Traits;

use Generator;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Throwable;
use UnexpectedValueException;

use function array_key_exists;
use function get_debug_type;
use function is_callable;
use function is_int;
use function is_string;
use function sprintf;
use function trim;

use const Kaspi\DiContainer\TAG_PRIORITY;
use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

/**
 * @phpstan-import-type Tags from DiTaggedDefinitionInterface
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 * @phpstan-import-type ArraySourceParameterType from SourceParametersMutableInterface
 */
trait TagsOnObjectDefinitionTrait
{
    use TagsTrait {
        getTags as public getBoundTags;
        hasTag as private hasTagInternal;
        getTagPriority as private getTagPriorityInternal;
    }

    private DiContainerInterface $container;

    /**
     * Tags from php attributes on class.
     *
     * @var Tags
     */
    private array $tagsByAttribute;

    abstract public function getDefinitionIdentifier(): string;

    public function setContainer(DiContainerInterface $container): static
    {
        $this->container = $container;

        return $this;
    }

    public function getTags(): array
    {
        if (!$this->getContainer()->getConfig()->isUseAttribute()) {
            return $this->getBoundTags();
        }

        try {
            // 🚩 PHP attributes have higher priority than PHP definitions (see documentation.)
            return $this->getTagsByAttribute() + $this->getBoundTags();
        } catch (DiDefinitionExceptionInterface $e) {
            throw new DiDefinitionException(
                message: sprintf('Cannot get tags on class "%s".', $this->getDefinitionIdentifier()),
                previous: $e,
            );
        }
    }

    public function hasTag(string $name): bool
    {
        try {
            return isset($this->getTags()[$name]);
        } catch (DiDefinitionExceptionInterface $e) {
            throw new DiDefinitionException(
                message: sprintf('Cannot check exist tag "%s" on class "%s".', $name, $this->getDefinitionIdentifier()),
                previous: $e,
            );
        }
    }

    public function getTag(string $name): ?array
    {
        try {
            return $this->getTags()[$name] ?? null;
        } catch (DiDefinitionExceptionInterface $e) {
            throw new DiDefinitionException(
                message: sprintf('Cannot get tag "%s" on class "%s".', $name, $this->getDefinitionIdentifier()),
                previous: $e,
            );
        }
    }

    public function getTagPriority(string $name, mixed $context = null): int|string|null
    {
        $priority = $this->getTagPriorityInternal($name, $context);

        if (null !== $priority) {
            return $priority; // @phpstan-ignore return.type
        }

        $metadata = $this->getTag($name) ?? [];

        if (isset($metadata[TAG_PRIORITY_METHOD])) {
            $priorityMethod = $metadata[TAG_PRIORITY_METHOD];

            if (!is_string($priorityMethod) || '' === trim($priorityMethod)) {
                $entryId = $context instanceof TagMetadataResolver
                    ? $context->entryId
                    : null;

                throw array_key_exists(TAG_PRIORITY_METHOD, $this->tagsByAttribute[$name] ?? [])
                    ? TagsException::priorityMethodInvalidTypeByTagAttr($name, $priorityMethod, $entryId)
                    : TagsException::priorityMethodInvalidTypeByBindTag($name, $priorityMethod, $entryId);
            }

            if ($context instanceof TagMetadataResolver) {
                try {
                    $metadataResolved = $context->parameters->resolveValue($metadata);
                    $priorityMethodResolved = $metadataResolved[TAG_PRIORITY_METHOD];

                    if (!is_string($priorityMethodResolved) || '' === trim($priorityMethodResolved)) {
                        throw new UnexpectedValueException(
                            'Invalid resolved value for priority method.',
                        );
                    }
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
                    throw new DiDefinitionException('fail metadata', previous: $e);
                }

                $priorityMethod = $priorityMethodResolved;
                $metadata = $metadataResolved;
            }

            if (!is_callable([$this->getDefinitionIdentifier(), $priorityMethod])) {
                throw new DiDefinitionException('not callable');
            }

            try {
                return $this->getPriorityFromMethod([$this->getDefinitionIdentifier(), $priorityMethod], $name, $metadata);
            } catch (Throwable $e) {
                throw new DiDefinitionException('Invalid priority: xxx', previous: $e);
            }
        }

        if ($context instanceof TagMetadataResolver && is_callable([$this->getDefinitionIdentifier(), $context->priorityDefaultMethod])) {
            try {
                $metadata = $context->parameters->resolveValue($metadata);
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                throw new DiDefinitionException('fail metadata', previous: $e);
            }

            try {
                return $this->getPriorityFromMethod([$this->getDefinitionIdentifier(), $context->priorityDefaultMethod], $name, $metadata);
            } catch (Throwable $e) {
                throw new DiDefinitionException('Invalid priority: xxx', previous: $e);
            }
        }

        return null;
    }

    public function getTagsByAttribute(): array
    {
        if (isset($this->tagsByAttribute)) {
            return $this->tagsByAttribute;
        }

        $this->tagsByAttribute = [];

        foreach ($this->readTagAttributes() as $tagAttribute) {
            $metadataFromAttribute = [
                TAG_PRIORITY => $tagAttribute->priority,
                TAG_PRIORITY_METHOD => $tagAttribute->priorityMethod,
            ];

            $this->tagsByAttribute[$tagAttribute->name] = $metadataFromAttribute + $tagAttribute->options;
        }

        return $this->tagsByAttribute;
    }

    /**
     * @return Generator<Tag>
     *
     * @throws DiDefinitionExceptionInterface
     */
    abstract protected function readTagAttributes(): Generator;

    private function reset(): void
    {
        unset(
            $this->tagsByAttribute,
            $this->container,
        );
    }

    private function getContainer(): DiContainerInterface
    {
        if (!isset($this->container)) {
            throw new DiDefinitionException(
                sprintf('Need set container implementation. Use method %s::setContainer(). Definition identifier "%s".', self::class, $this->getDefinitionIdentifier())
            );
        }

        return $this->container;
    }

    private function definitionException(string $tag, string $exceptionMessage, ?Throwable $e = null): DiDefinitionException
    {
        return new DiDefinitionException(
            sprintf('%s Cannot get priority for tag name "%s" on class %s.', $exceptionMessage, $tag, $this->getDefinitionIdentifier()),
            previous: $e,
        );
    }

    /**
     * @param array{class-string, non-empty-string}&callable $callable
     * @param non-empty-string                               $tag
     * @param ArraySourceParameterType                       $metadata
     *
     * @return null|int|non-empty-string
     *
     * @throws UnexpectedValueException
     */
    private function getPriorityFromMethod(callable $callable, string $tag, array $metadata): int|string|null
    {
        $priority = $callable($tag, $metadata);

        if (is_int($priority) || null === $priority || (is_string($priority) && '' !== $priority)) {
            return $priority;
        }

        $actualValue = is_string($priority)
            ? 'an empty string'
            : '"'.get_debug_type($priority).'"';

        throw new UnexpectedValueException(sprintf('The method "%s::%s()" must return a non-empty string, an integer, or null, %s returned.', $callable[0], $callable[1], $actualValue));
    }
}
