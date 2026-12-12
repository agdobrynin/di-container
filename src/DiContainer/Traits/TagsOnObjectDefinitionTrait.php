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
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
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

        $priorityMethod = $this->getTag($name)[DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY] ?? null;

        if (null !== $priorityMethod) {
            $this->assertValidPriorityMethod($priorityMethod, $name);

            return $this->getTagPriorityFromMethod($priorityMethod, $name, 'priority method', $context, true);
        }

        if ($context instanceof TagMetadataResolver && null !== $context->priorityDefaultMethod && '' !== trim($context->priorityDefaultMethod)) {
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

    private function definitionException(string $tag, string $exceptionMessage, ?Throwable $e = null): DiDefinitionException
    {
        return new DiDefinitionException(
            sprintf('%s Cannot get priority for tag name "%s" on class %s.', $exceptionMessage, $tag, $this->getDefinitionIdentifier()),
            previous: $e,
        );
    }

    /**
     * @phpstan-assert non-empty-string $priorityMethod
     */
    private function assertValidPriorityMethod(mixed $priorityMethod, string $tag): void
    {
        if (is_string($priorityMethod) && '' !== trim($priorityMethod)) {
            return;
        }

        $definedVia = array_key_exists(DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY, $this->tagsByAttribute[$tag] ?? [])
            ? sprintf('the parameter $priorityMethod via the PHP attribute %s', Tag::class)
            : sprintf('the value with key "%s" in the $options parameter passed via method %s::bindTag()', DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY, DiDefinitionTagArgumentInterface::class);

        $actualValue = is_string($priorityMethod)
            ? 'an empty string'
            : sprintf('"%s"', get_debug_type($priorityMethod));

        throw $this->definitionException(
            $tag,
            sprintf(
                'The priority method must be a non-empty string, got %s. The name of the priority method is specified by %s.',
                $actualValue,
                $definedVia,
            ),
        );
    }

    /**
     * @param non-empty-string $method
     * @param non-empty-string $tag
     *
     * @return null|int|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagPriorityFromMethod(string $method, string $tag, string $humanReadableMethodDescription, mixed $context, bool $throwIsNotCallable): int|string|null
    {
        $resolvedMethod = $this->resolvePriorityMethodName($method, $tag, $humanReadableMethodDescription, $context);
        $callable = [$this->getDefinitionIdentifier(), $resolvedMethod];

        if (!is_callable($callable)) {
            if (!$throwIsNotCallable) {
                return null;
            }

            $message = sprintf(
                'The %s must be declared with public and static modifiers. Got callable type [\'%s\', \'%s\'].',
                $humanReadableMethodDescription,
                $callable[0],
                $callable[1],
            );

            throw $this->definitionException($tag, $message);
        }

        $tagMetadata = $this->resolveTagMetadata($tag, $callable, $humanReadableMethodDescription, $context);
        $priority = $callable($tag, $tagMetadata);

        if (null === $priority || is_int($priority) || (is_string($priority) && '' !== $priority)) {
            return $priority;
        }

        $message = sprintf(
            'Callable type [\'%s\', \'%s\'] used as a %s must return type int, non-empty-string or null, but the return type is "%s".',
            $callable[0],
            $callable[1],
            $humanReadableMethodDescription,
            get_debug_type($priority),
        );

        throw $this->definitionException($tag, $message);
    }

    /**
     * @param non-empty-string $method
     * @param non-empty-string $tag
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function resolvePriorityMethodName(string $method, string $tag, string $humanReadableMethodDescription, mixed $context): string
    {
        if (!$context instanceof TagMetadataResolver) {
            return $method;
        }

        try {
            $resolvedMethod = $context->parameters->resolveValue($method);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            $message = sprintf('An error occurred while resolving placeholder "%s" for %s.', $method, $humanReadableMethodDescription);

            throw $this->definitionException($tag, $message, $e);
        }

        if (is_string($resolvedMethod) && '' !== trim($resolvedMethod)) {
            return $resolvedMethod;
        }

        $actual = is_string($resolvedMethod) ? 'an empty string' : sprintf('"%s"', get_debug_type($resolvedMethod));
        $message = sprintf(
            'The %s is represented by the placeholder "%s". The result of getting the value must be a non-empty string, got %s.',
            $humanReadableMethodDescription,
            $method,
            $actual,
        );

        throw $this->definitionException($tag, $message);
    }

    /**
     * @param non-empty-string      $tag
     * @param array{string, string} $callable
     *
     * @return ($context is TagMetadataResolver ? ArraySourceParameterType : TagOptions)
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function resolveTagMetadata(string $tag, array $callable, string $humanReadableMethodDescription, mixed $context): array
    {
        $tagMetadata = $this->getTag($tag) ?? [];
        unset($tagMetadata[self::TAG_PRIORITY_KEY], $tagMetadata[self::TAG_PRIORITY_METHOD_KEY]);

        if (!$context instanceof TagMetadataResolver) {
            return $tagMetadata;
        }

        try {
            return $context->parameters->resolveValue($tagMetadata);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            $message = sprintf(
                'An error occurred while resolving tag metadata for callable type [\'%s\', \'%s\'] used as a %s.',
                $callable[0],
                $callable[1],
                $humanReadableMethodDescription,
            );

            throw $this->definitionException($tag, $message, $e);
        }
    }
}
