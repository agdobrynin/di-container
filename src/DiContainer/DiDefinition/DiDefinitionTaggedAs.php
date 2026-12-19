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
use Throwable;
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
    /**
     * @var non-empty-string
     */
    private string $keyValid;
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

        /** @var TaggedAsItem $taggedAsItem */
        foreach ($filteredDefinitions as $taggedAsItem) {
            yield $taggedAsItem->collectionKey => $taggedAsItem->entryId;
        }
    }

    public function reset(): void
    {
        $this->callingByDefinition = null;
        unset($this->keyValid, $this->flippedContainerIdExclude, $this->resolvedKeyDefaultMethod);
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

        foreach ($definitions as $entryId => $definition) {
            if (isset($this->flippedContainerIdExclude[$entryId])) {
                continue;
            }

            $context = new TagMetadataResolver($parameters, $this->priorityDefaultMethod, $entryId);
            $priority = $definition->getTagPriority($this->tag, $context);

            $collectionKey = $this->isUseKeys
                ? $this->getTagKeyFromTagOptionsOrFromClassMethod($entryId, $definition, $context)
                : $index++;

            $TaggedAsItemCollection[] = new TaggedAsItem($priority, $collectionKey, $entryId);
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
     * @param non-empty-string $entryId
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagKeyFromTagOptionsOrFromClassMethod(string $entryId, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface $taggedAs, TagMetadataResolver $context): string
    {
        if (null !== $this->key) {
            if (!isset($this->keyValid)) {
                $this->keyValid = '' !== trim($this->key)
                    ? $this->key
                    : throw ExTaggedAs::paramKey($entryId, $this->tag);
            }

            $metadataSrc = $taggedAs->getTag($this->tag) ?? [];

            if (isset($metadataSrc[$this->keyValid])) {
                $keySrc = $metadataSrc[$this->keyValid];

                if (!is_string($keySrc) || '' === $keySrc) {
                    throw ExTaggedAs::keyInvalidType($entryId, $this->tag, $this->keyValid, $keySrc);
                }

                try {
                    $metadataResolved = $context->parameters->resolveValue($metadataSrc);
                } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                    throw ExTaggedAs::invalidMetadata($entryId, $this->tag, $e);
                }

                $keyResolved = $metadataResolved[$this->keyValid];

                if (!is_string($keyResolved) || '' === $keyResolved) {
                    throw ExTaggedAs::keyInvalidType($entryId, $this->tag, $this->keyValid, $keyResolved, $keySrc);
                }

                if (!($taggedAs instanceof DiTaggedObjectDefinitionInterface) || !str_starts_with($keyResolved, 'self::')) {
                    return $keyResolved;
                }

                $methodGettingItemId = explode('::', $keyResolved)[1];
                $callableGetItemId = [$taggedAs->getDefinitionIdentifier(), $methodGettingItemId];

                if (!is_callable($callableGetItemId)) {
                    throw ExTaggedAs::methodGettingItemId(
                        $entryId,
                        $this->tag,
                        $this->keyValid,
                        $keyResolved,
                        $keySrc,
                        $taggedAs->getDefinitionIdentifier(),
                    );
                }

                try {
                    return $this->getTagKeyFromClassMethod($callableGetItemId, $metadataResolved);
                } catch (Throwable $e) {
                    throw ExTaggedAs::cannotExecMethodGettingItemId(
                        $entryId,
                        $this->tag,
                        $this->keyValid,
                        $keyResolved,
                        $keySrc,
                        $e,
                    );
                }
            }
        }

        if (!($taggedAs instanceof DiTaggedObjectDefinitionInterface)
            || null === $this->keyDefaultMethod || '' === trim($this->keyDefaultMethod)) {
            return $entryId;
        }

        if (!isset($this->resolvedKeyDefaultMethod)) {
            try {
                $resolvedKeyDefaultMethod = $context->parameters->resolveValue($this->keyDefaultMethod);

                if (!is_string($resolvedKeyDefaultMethod)
                    || '' === $resolvedKeyDefaultMethod
                    || '' === trim($resolvedKeyDefaultMethod)) {
                    $gotType = match (true) {
                        !is_string($resolvedKeyDefaultMethod) => '"'.get_debug_type($resolvedKeyDefaultMethod).'"',
                        '' === $resolvedKeyDefaultMethod => 'an empty string',
                        default => 'whitespace string',
                    };

                    throw new UnexpectedValueException(
                        sprintf('The $keyDefaultMethod parameter must be a non-empty, non-whitespace string, got %s.', $gotType)
                    );
                }
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
                throw ExTaggedAs::resolvePlaceholderKeyDefaultMethod($entryId, $this->tag, $this->keyDefaultMethod, $e);
            }

            $this->resolvedKeyDefaultMethod = $resolvedKeyDefaultMethod;
        }

        $callableDefaultGetItemId = [$taggedAs->getDefinitionIdentifier(), $this->resolvedKeyDefaultMethod];

        if (!is_callable($callableDefaultGetItemId)) {
            return $entryId;
        }

        try {
            $metadataResolved = $context->parameters->resolveValue($taggedAs->getTag($this->tag) ?? []);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            throw ExTaggedAs::invalidMetadata($entryId, $this->tag, $e);
        }

        try {
            return $this->getTagKeyFromClassMethod($callableDefaultGetItemId, $metadataResolved);
        } catch (Throwable $e) {
            throw ExTaggedAs::cannotExecDefaultMethodGettingItemId(
                $entryId,
                $this->tag,
                $this->keyDefaultMethod,
                $this->resolvedKeyDefaultMethod,
                $e,
            );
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

        if (!is_string($itemIdentifier) || '' === $itemIdentifier) {
            $actualValue = is_string($itemIdentifier)
                ? 'an empty string'
                : 'type "'.get_debug_type($itemIdentifier).'"';

            throw new UnexpectedValueException(sprintf('The method "%s::%s()" must return a non-empty string, %s returned.', $callable[0], $callable[1], $actualValue));
        }

        return $itemIdentifier;
    }
}
