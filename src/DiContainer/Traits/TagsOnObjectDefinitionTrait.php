<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Traits;

use Generator;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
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

        $metadataSrc = $this->getTag($name) ?? [];

        if (isset($metadataSrc[TAG_PRIORITY_METHOD])) {
            $priorityMethodSrc = $metadataSrc[TAG_PRIORITY_METHOD];
            $entryId = $context instanceof TagMetadataResolver
                ? $context->entryId
                : null;

            if ($context instanceof TagMetadataResolver) {
                try {
                    $metadata = $context->parameters->resolveValue($metadataSrc);
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                    throw TagsException::metadataIsInvalid($name, $context, $e);
                }
            } else {
                $metadata = $metadataSrc;
            }

            $priorityMethod = $metadata[TAG_PRIORITY_METHOD];

            if (!is_string($priorityMethod) || '' === trim($priorityMethod)) {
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

            try {
                return $this->getPriorityFromMethod($callableName, $name, $metadata);
            } catch (UnexpectedValueException $e) {
                throw TagsException::invalidReturnType($name, 'the priority method', $entryId, $e);
            } catch (Throwable $e) {
                throw TagsException::invokeMethod($name, 'the priority method', $callableName, $entryId, $e);
            }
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

        try {
            return $this->getPriorityFromMethod($callableName, $name, $metadata);
        } catch (UnexpectedValueException $e) {
            throw TagsException::invalidReturnType($name, 'the default priority method', $context->entryId, $e);
        } catch (Throwable $e) {
            throw TagsException::invokeMethod(
                $name,
                'the default priority method',
                $callableName,
                $context->entryId,
                $e,
            );
        }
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

        throw new UnexpectedValueException(
            sprintf(
                '"%s()" must return a non-empty string, an integer, or null, %s returned.',
                $callable,
                ExceptionValueFormatter::formatValue($priority)
            )
        );
    }
}
