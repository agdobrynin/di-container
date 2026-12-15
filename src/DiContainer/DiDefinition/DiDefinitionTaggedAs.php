<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition;

use Generator;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException as ExTaggedAs;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionNoArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTaggedAsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedObjectDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\ResetInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;
use UnexpectedValueException;

use function array_flip;
use function array_map;
use function explode;
use function get_debug_type;
use function is_array;
use function is_callable;
use function is_string;
use function sprintf;
use function str_starts_with;
use function trim;
use function usort;

/**
 * @phpstan-import-type ArraySourceParameterType from SourceParametersMutableInterface
 */
final class DiDefinitionTaggedAs implements DiDefinitionTaggedAsInterface, DiDefinitionNoArgumentsInterface, ResetInterface
{
    private bool $keyChecked;
    private readonly bool $isUseKeys;

    /**
     * @var non-empty-string
     */
    private string $resolvedKeyDefaultMethod;

    /**
     * @var array<non-empty-string, int>|false
     */
    private array|false $flippedContainerIdExclude;

    private ?DiTaggedObjectDefinitionInterface $callingByDefinition = null;

    /**
     * @param non-empty-string              $tag
     * @param null|non-empty-string         $priorityDefaultMethod priority from class::method()
     * @param null|non-empty-string         $key                   identifier of tagged definition from tag options (meta-data)
     * @param null|non-empty-string         $keyDefaultMethod      if $key not found in tag options - try get it from class::method()
     * @param list<non-empty-string>|string $containerIdExclude    exclude container identifiers from collection
     * @param bool                          $selfExclude           exclude the php calling class from the collection
     */
    public function __construct(
        private readonly string $tag,
        private readonly bool $isLazy = true,
        private readonly ?string $priorityDefaultMethod = null,
        bool $useKeys = true,
        private readonly ?string $key = null,
        private readonly ?string $keyDefaultMethod = null,
        private readonly array|string $containerIdExclude = '',
        private readonly bool $selfExclude = true,
    ) {
        $this->isUseKeys = $useKeys || null !== $key || null !== $keyDefaultMethod;
    }

    public function resolve(DiContainerInterface $container, mixed $context = null): iterable
    {
        return $this->isLazy
            ? new LazyDefinitionIterator($container, [...$this->exposeContainerIdentifiers($container, $context)])
            : array_map($container->get(...), [...$this->exposeContainerIdentifiers($container, $context)]);
    }

    public function getDefinition(): string
    {
        return $this->tag;
    }

    public function isLazy(): bool
    {
        return $this->isLazy;
    }

    public function exposeContainerIdentifiers(DiContainerInterface $container, mixed $context = null): iterable
    {
        if ($context instanceof DiTaggedObjectDefinitionInterface) {
            if ($context !== $this->callingByDefinition) {
                unset($this->flippedContainerIdExclude);
            }

            $this->callingByDefinition = $context;
        }

        if (!isset($this->flippedContainerIdExclude)) {
            $this->flippedContainerIdExclude = false;
            $tmpFlippedContainerIdExclude = null;

            if (is_array($this->containerIdExclude) && [] !== $this->containerIdExclude) {
                $tmpFlippedContainerIdExclude = $this->containerIdExclude;
            }

            if ($this->selfExclude
                && null !== $this->callingByDefinition
                && '' !== $this->callingByDefinition->getDefinitionIdentifier()) {
                $tmpFlippedContainerIdExclude[] = $this->callingByDefinition->getDefinitionIdentifier();
            }

            if (is_string($this->containerIdExclude) && '' !== $this->containerIdExclude) {
                $tmpFlippedContainerIdExclude[] = $this->containerIdExclude;
            }

            if (null !== $tmpFlippedContainerIdExclude) {
                $this->flippedContainerIdExclude = array_flip($tmpFlippedContainerIdExclude);
            }
        }

        $definitions = $container->findTaggedDefinitions($this->tag);
        $filteredDefinitions = $this->filterByExcludeAndPrioritizationItems($definitions, $container->parameters());

        foreach ($filteredDefinitions as $taggedAsItem) {
            yield $taggedAsItem->collectionKey => $taggedAsItem->containerIdentifier;
        }
    }

    public function reset(): void
    {
        $this->callingByDefinition = null;
        unset($this->keyChecked, $this->flippedContainerIdExclude);
    }

    /**
     * @param iterable<non-empty-string, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface> $definitions
     *
     * @return Generator<TaggedAsItem>
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function filterByExcludeAndPrioritizationItems(iterable $definitions, SourceParametersMutableInterface $parameters): Generator
    {
        if ($definitions instanceof Generator && !$definitions->valid()) {
            return;
        }

        /** @var list<TaggedAsItem> $TaggedAsItemCollection */
        $TaggedAsItemCollection = [];
        $index = 0;

        foreach ($definitions as $containerIdentifier => $definition) {
            if (isset($this->flippedContainerIdExclude[$containerIdentifier])) {
                continue;
            }

            $context = new TagMetadataResolver($parameters, $this->priorityDefaultMethod);
            $priority = $definition->getTagPriority($this->tag, $context);

            $collectionKey = $this->isUseKeys
                ? $this->getTagKeyFromTagOptionsOrFromClassMethod($containerIdentifier, $definition, $context)
                : $index++;

            $TaggedAsItemCollection[] = new TaggedAsItem($priority, $collectionKey, $containerIdentifier);
        }

        if ([] === $TaggedAsItemCollection) {
            return;
        }

        usort($TaggedAsItemCollection, static fn (TaggedAsItem $a, TaggedAsItem $b) => $b->priority <=> $a->priority);

        if (!$this->isUseKeys) {
            yield from $TaggedAsItemCollection;

            return;
        }

        /** @var null|array<non-empty-string, true> $tmpComputedCollectionKeys */
        $tmpComputedCollectionKeys = null;

        foreach ($TaggedAsItemCollection as $taggedAsItem) {
            if (isset($tmpComputedCollectionKeys[$taggedAsItem->collectionKey])) {
                continue;
            }

            $tmpComputedCollectionKeys[$taggedAsItem->collectionKey] = true;

            yield $taggedAsItem;
        }
    }

    /**
     * @param non-empty-string $containerIdentifier
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagKeyFromTagOptionsOrFromClassMethod(string $containerIdentifier, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface $taggedAs, TagMetadataResolver $context): string
    {
        if (null !== $this->key) {
            if (!isset($this->keyChecked)) {
                if ('' === trim($this->key)) {
                    throw ExTaggedAs::paramKey($this->tag);
                }

                $this->keyChecked = true;
            }

            $metadataValue = $taggedAs->getTag($this->tag)[$this->key] ?? null;

            if (null !== $metadataValue) {
                if (!is_string($metadataValue) || '' === trim($metadataValue)) {
                    throw ExTaggedAs::metadataValueStr($containerIdentifier, $this->tag, $this->key, $metadataValue);
                }

                if (!($taggedAs instanceof DiTaggedObjectDefinitionInterface)
                    || !str_starts_with($metadataValue, 'self::')) {
                    try {
                        $itemId = $context->parameters->resolveValue($metadataValue);
                    } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                        throw ExTaggedAs::resolvePlaceholder($containerIdentifier, $this->tag, $this->key, $metadataValue, $e);
                    }

                    if (is_string($itemId) && '' !== trim($itemId)) {
                        return $itemId;
                    }

                    throw ExTaggedAs::resolvedValueStrByPlaceholder($containerIdentifier, $this->tag, $this->key, $metadataValue, $itemId);
                }

                $methodGetItemId = explode('::', $metadataValue)[1];

                if ('' === trim($methodGetItemId)) {
                    throw ExTaggedAs::methodGettingItemId($containerIdentifier, $this->tag, $this->key, $metadataValue, $taggedAs->getDefinitionIdentifier());
                }

                try {
                    $resolvedMethodGetItemId = $context->parameters->resolveValue($methodGetItemId);
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                    throw ExTaggedAs::resolvePlaceholder($containerIdentifier, $this->tag, $this->key, $methodGetItemId, $e);
                }

                if (!is_string($resolvedMethodGetItemId) || '' === trim($resolvedMethodGetItemId)) {
                    throw ExTaggedAs::metadataValueStr($containerIdentifier, $this->tag, $this->key, $resolvedMethodGetItemId);
                }

                $callableGetItemId = [$taggedAs->getDefinitionIdentifier(), $resolvedMethodGetItemId];

                if (!is_callable($callableGetItemId)) {
                    throw ExTaggedAs::notCallableMethodGettingItemId($containerIdentifier, $this->tag, $this->key, $callableGetItemId);
                }

                try {
                    return $this->getTagKeyFromClassMethod(
                        $callableGetItemId,
                        $context->resolveMetadataForMethod($taggedAs, $this->tag),
                    );
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
                    throw ExTaggedAs::cannotExecMethodGettingItemId($containerIdentifier, $this->tag, $this->key, $callableGetItemId, $e);
                }
            }
        }

        if (null === $this->keyDefaultMethod || '' === $this->keyDefaultMethod || !($taggedAs instanceof DiTaggedObjectDefinitionInterface)) {
            return $containerIdentifier;
        }

        if (!isset($this->resolvedKeyDefaultMethod)) {
            try {
                $resolvedKeyDefaultMethod = $context->parameters->resolveValue($this->keyDefaultMethod);
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                throw ExTaggedAs::resolvePlaceholderKeyDefaultMethod($this->tag, $this->keyDefaultMethod, $e);
            }

            if (!is_string($resolvedKeyDefaultMethod) || '' === trim($resolvedKeyDefaultMethod)) {
                throw ExTaggedAs::keyDefaultMethodValueStr($this->tag, $this->keyDefaultMethod, $resolvedKeyDefaultMethod);
            }

            $this->resolvedKeyDefaultMethod = $resolvedKeyDefaultMethod;
        }

        $callableDefaultGetItemId = [$taggedAs->getDefinitionIdentifier(), $this->resolvedKeyDefaultMethod];

        if (!is_callable($callableDefaultGetItemId)) {
            return $containerIdentifier;
        }

        try {
            return $this->getTagKeyFromClassMethod(
                $callableDefaultGetItemId,
                $context->resolveMetadataForMethod($taggedAs, $this->tag),
            );
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
            throw ExTaggedAs::cannotExecDefaultMethodGettingItemId($containerIdentifier, $this->tag, $callableDefaultGetItemId, $e);
        }
    }

    /**
     * @param array{class-string, non-empty-string}&callable $callable
     * @param ArraySourceParameterType                       $metadata
     *
     * @return non-empty-string
     *
     * @throws UnexpectedValueException
     */
    private function getTagKeyFromClassMethod(callable $callable, array $metadata): string
    {
        $itemIdentifier = $callable($this->tag, $metadata);

        if (!is_string($itemIdentifier) || '' === trim($itemIdentifier)) {
            $actualValue = is_string($itemIdentifier)
                ? 'an empty string'
                : 'type "'.get_debug_type($itemIdentifier).'"';

            throw new UnexpectedValueException(sprintf('Method "%s::%s()" must return a non-empty string, %s returned', $callable[0], $callable[1], $actualValue));
        }

        return $itemIdentifier;
    }
}
