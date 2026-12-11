<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Traits;

use Generator;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedObjectDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;

use function array_key_exists;
use function get_debug_type;
use function is_callable;
use function is_int;
use function is_string;
use function sprintf;
use function trim;

/**
 * @phpstan-import-type Tags from DiTaggedDefinitionInterface
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 */
trait TagsOnObjectDefinitionTrait
{
    use TagsTrait {
        getTags as public getBoundTags;
        hasTag as private hasTagInternal;
        geTagPriority as private geTagPriorityInternal;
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

    public function geTagPriority(string $name, mixed $context = null): int|string|null
    {
        $priority = $this->geTagPriorityInternal($name, $context);

        if (null !== $priority) {
            return $priority; // @phpstan-ignore return.type
        }

        $priorityMethod = $this->getTag($name)[DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY] ?? null;

        if (null !== $priorityMethod) {
            if (!is_string($priorityMethod) || '' === trim($priorityMethod)) {
                if (array_key_exists(DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY, $this->tagsByAttribute[$name] ?? [])) {
                    $messageWherePriorityMethodDefined = sprintf('the parameter $priorityMethod via the php attribute %s', Tag::class);
                } else {
                    $messageWherePriorityMethodDefined = sprintf('value with key "%s" into the $options parameter pass via method %s::bindTag()', DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY, DiDefinitionTagArgumentInterface::class);
                }

                $message = sprintf('The name of the priority method is specified by %s. Priority method must be present non-empty string. Got type "%s".', $messageWherePriorityMethodDefined, get_debug_type($priorityMethod));

                throw $this->definitionException($name, $message);
            }

            return $this->getTagPriorityFromMethod($priorityMethod, $name, 'priority method', $context, true);
        }

        if ($context instanceof TagMetadataResolver && null !== $context->priorityDefaultMethod && '' !== $context->priorityDefaultMethod) {
            return $this->getTagPriorityFromMethod($context->priorityDefaultMethod, $name, 'default priority method', $context, false);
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
            // TODO refactor method transformTagOptions()!
            $metadataFromAttribute = [
                DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => $tagAttribute->priority,
                DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => $tagAttribute->priorityMethod,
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

    private function definitionException(string $tagName, string $message, ?Throwable $e = null): DiDefinitionException
    {
        return new DiDefinitionException(
            sprintf('Cannot get priority for tag name "%s" on class %s. %s', $tagName, $this->getDefinitionIdentifier(), $message),
            previous: $e,
        );
    }

    /**
     * @param non-empty-string $tag
     *
     * @return null|int|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagPriorityFromMethod(string $method, string $tag, string $humanReadableMethodDescription, mixed $context, bool $throwIsNotCallable): int|string|null
    {
        $resolvedPriorityMethod = $method;

        if ($context instanceof TagMetadataResolver) {
            try {
                $resolvedPriorityMethod = $context->parameters->resolveValue($method);
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                $message = sprintf('An error occurred while resolving placeholder "%s" for %s.', $method, $humanReadableMethodDescription);

                throw $this->definitionException($tag, $message, $e);
            }

            if (!is_string($resolvedPriorityMethod) || '' === trim($resolvedPriorityMethod)) {
                $message = sprintf('The %s is represented by the placeholder "%s". The result of getting the value must be a non-empty string. Got: %s', $humanReadableMethodDescription, $method, get_debug_type($resolvedPriorityMethod));

                throw $this->definitionException($tag, $message);
            }
        }

        $callable = [$this->getDefinitionIdentifier(), $resolvedPriorityMethod];

        if (!is_callable($callable)) {
            if ($throwIsNotCallable) {
                $message = sprintf('The %s must be declared with public and static modifiers. Got callable type [\'%s\', \'%s\'].', $humanReadableMethodDescription, $callable[0], $callable[1]);

                throw $this->definitionException($tag, $message);
            }

            return null;
        }

        $tagMetadata = $this->getTag($tag) ?? [];

        if ($context instanceof TagMetadataResolver) {
            try {
                $tagMetadata = $context->parameters->resolveValue($tagMetadata);
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                $message = sprintf('An error occurred while resolving tag metadata for callable type [\'%s\', \'%s\'] used as a %s.', $callable[0], $callable[1], $humanReadableMethodDescription);

                throw $this->definitionException($tag, $message, $e);
            }
        }

        $priority = $callable($tag, $tagMetadata);

        if ((is_string($priority) && '' !== $priority) || is_int($priority) || null === $priority) {
            return $priority;
        }

        $message = sprintf('Callable type [\'%s\', \'%s\'] used as a %s must return type int, non-empty-string or null, but the return type is "%s"', $callable[0], $callable[1], $humanReadableMethodDescription, get_debug_type($priority));

        throw $this->definitionException($tag, $message);
    }
}
