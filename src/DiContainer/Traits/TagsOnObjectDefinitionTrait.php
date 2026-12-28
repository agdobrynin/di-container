<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Traits;

use Generator;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Throwable;

use function array_key_exists;
use function is_callable;
use function is_int;
use function is_string;
use function sprintf;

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

        $metadataSrc = $this->getTag($name) ?? [];

        if (isset($metadataSrc[TAG_PRIORITY_METHOD])) {
            $entryId = $context instanceof TagMetadataResolver
                ? $context->entryId
                : null;

            $priorityMethodSrc = $metadataSrc[TAG_PRIORITY_METHOD];

            if ($context instanceof TagMetadataResolver) {
                try {
                    $priorityMethod = $context->parameters->resolveValue($priorityMethodSrc);
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                    throw TagsException::metadataIsInvalid($name, $context, $e);
                }
            } else {
                $priorityMethod = $priorityMethodSrc;
            }

            if (!Helper::isValidMethodName($priorityMethod)) {
                // Where is the value for the priority method set? A variable required for the exception message.
                $methodViaAttribute = array_key_exists(TAG_PRIORITY_METHOD, $this->tagsByAttribute[$name] ?? []);

                throw TagsException::priorityMethodIsInvalidType(
                    $name,
                    $priorityMethod,
                    $methodViaAttribute,
                    $entryId,
                    $priorityMethodSrc,
                );
            }

            $callableName = '';

            if (!is_callable([$this->getDefinitionIdentifier(), $priorityMethod], callable_name: $callableName)) {
                // Where is the value for the priority method set? A variable required for the exception message.
                $methodViaAttribute = array_key_exists(TAG_PRIORITY_METHOD, $this->tagsByAttribute[$name] ?? []);

                throw TagsException::priorityMethodNotFound(
                    $name,
                    $callableName,
                    $methodViaAttribute,
                    $entryId,
                );
            }

            if ($context instanceof TagMetadataResolver) {
                try {
                    $metadata = $context->parameters->resolveValue($metadataSrc);
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                    throw TagsException::metadataIsInvalid($name, $context, $e);
                }
            } else {
                $metadata = $metadataSrc;
            }

            return $this->getPriorityFromMethod($callableName, $name, $metadata, 'the priority method', $entryId);
        }

        $callableName = '';

        if (!$context instanceof TagMetadataResolver
            || false === $context->priorityDefaultMethod
            || !is_callable([$this->getDefinitionIdentifier(), $context->priorityDefaultMethod], callable_name: $callableName)
        ) {
            return null;
        }

        try {
            $metadata = $context->parameters->resolveValue($metadataSrc);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            throw TagsException::metadataIsInvalid($name, $context, $e);
        }

        return $this->getPriorityFromMethod($callableName, $name, $metadata, 'the default priority method', $context->entryId);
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

    /**
     * @param callable-string          $callable
     * @param non-empty-string         $tag
     * @param ArraySourceParameterType $metadata
     * @param non-empty-string         $humanReadableMethodName
     * @param null|non-empty-string    $entryId
     *
     * @return null|int|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getPriorityFromMethod(
        callable $callable,
        string $tag,
        array $metadata,
        string $humanReadableMethodName,
        ?string $entryId
    ): int|string|null {
        try {
            $priority = $callable($tag, $metadata);
        } catch (Throwable $e) {
            throw TagsException::invokeMethod($tag, $humanReadableMethodName, $callable, $entryId, $e);
        }

        if (is_int($priority) || null === $priority || (is_string($priority) && '' !== $priority)) {
            return $priority;
        }

        $reason = sprintf(
            '"%s()" must return a non-empty string, an integer, or null, %s returned.',
            $callable,
            ExceptionValueFormatter::formatValue($priority)
        );

        throw TagsException::invalidReturnType($tag, $humanReadableMethodName, $entryId, $reason);
    }
}
