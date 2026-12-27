<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition;

use Generator;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException as ExTaggedAs;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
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
use function is_array;
use function is_callable;
use function is_string;
use function sprintf;
use function str_starts_with;
use function substr;
use function trim;
use function usort;

/**
 * @phpstan-import-type ArraySourceParameterType from SourceParametersMutableInterface
 *
 * @phpstan-type DefinitionCollection iterable<non-empty-string, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface>
 */
final class DiDefinitionTaggedAs implements DiDefinitionTaggedAsInterface, DiDefinitionNoArgumentsInterface, ResetInterface
{
    /**
     * Method name prefix used to resolve the collection item identifier.
     */
    private const SELF_METHOD_PREFIX = 'self::';

    private const SELF_METHOD_PREFIX_LENGTH = 6;

    /**
     * @var non-empty-string
     */
    private string $keyValid;

    private readonly bool $isUseKeys;

    /**
     * @var false|non-empty-array<non-empty-string, int>
     */
    private array|false $flippedContainerIdExclude;

    private readonly TagDefaultMethodsResolver $defaultMethodsResolver;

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
        ?string $priorityDefaultMethod = null,
        bool $useKeys = true,
        private readonly ?string $key = null,
        ?string $keyDefaultMethod = null,
        private readonly array|string $containerIdExclude = '',
        private readonly bool $selfExclude = true,
    ) {
        $this->isUseKeys = $useKeys || null !== $key || null !== $keyDefaultMethod;
        $this->defaultMethodsResolver = new TagDefaultMethodsResolver($tag, $priorityDefaultMethod, $keyDefaultMethod);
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
        $taggedDefinitions = $container->findTaggedDefinitions($this->tag);

        if ([] === $taggedDefinitions || ($taggedDefinitions instanceof Generator && !$taggedDefinitions->valid())) {
            return [];
        }

        $newCallingDefinition = $context instanceof DiTaggedObjectDefinitionInterface ? $context : null;

        if ($newCallingDefinition !== $this->callingByDefinition) {
            unset($this->flippedContainerIdExclude);
            $this->callingByDefinition = $newCallingDefinition;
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

        $definitions = false !== $this->flippedContainerIdExclude
            ? self::filterExcludeIds($taggedDefinitions, $this->flippedContainerIdExclude)
            : $taggedDefinitions;

        $taggedAsItems = $this->isUseKeys
            ? $this->prioritizationCollectionItems($definitions, $container->parameters())
            : $this->prioritizationListItems($definitions, $container->parameters());

        foreach ($taggedAsItems as $taggedAsItem) {
            yield $taggedAsItem->collectionKey => $taggedAsItem->entryId;
        }
    }

    public function reset(): void
    {
        $this->callingByDefinition = null;
        unset($this->keyValid, $this->flippedContainerIdExclude);
    }

    /**
     * @param DefinitionCollection                   $definitions
     * @param non-empty-array<non-empty-string, int> $flippedContainerIdExclude
     *
     * @return Generator<non-empty-string, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface>
     */
    private static function filterExcludeIds(iterable $definitions, array $flippedContainerIdExclude): Generator
    {
        foreach ($definitions as $entryId => $definition) {
            if (!isset($flippedContainerIdExclude[$entryId])) {
                yield $entryId => $definition;
            }
        }
    }

    /**
     * @param DefinitionCollection $definitions
     *
     * @return Generator<TaggedAsItem>
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function prioritizationListItems(iterable $definitions, SourceParametersMutableInterface $params): Generator
    {
        /** @var list<TaggedAsItem> $taggedAsItemCollection */
        $taggedAsItemCollection = [];
        $index = 0;

        $priorityDefaultMethod = $this->defaultMethodsResolver->getPriorityDefaultMethod($params);

        foreach ($definitions as $entryId => $definition) {
            $context = new TagMetadataResolver($params, $priorityDefaultMethod, $entryId);
            $priority = $definition->getTagPriority($this->tag, $context);
            $taggedAsItemCollection[] = new TaggedAsItem($priority, $index++, $entryId);
        }

        usort(
            $taggedAsItemCollection,
            static fn (TaggedAsItem $a, TaggedAsItem $b) => $b->priority <=> $a->priority
        );

        yield from $taggedAsItemCollection;
    }

    /**
     * @param DefinitionCollection $definitions
     *
     * @return Generator<TaggedAsItem>
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function prioritizationCollectionItems(iterable $definitions, SourceParametersMutableInterface $params): Generator
    {
        /** @var list<TaggedAsItem> $taggedAsItemCollection */
        $taggedAsItemCollection = [];
        $priorityDefaultMethod = $this->defaultMethodsResolver->getPriorityDefaultMethod($params);
        $keyDefaultMethod = $this->defaultMethodsResolver->getKeyDefaultMethod($params);

        if (null === $this->key) {
            foreach ($definitions as $entryId => $definition) {
                $context = new TagMetadataResolver($params, $priorityDefaultMethod, $entryId);
                $priority = $definition->getTagPriority($this->tag, $context);

                $collectionKey = $definition instanceof DiTaggedObjectDefinitionInterface && false !== $keyDefaultMethod
                    ? $this->getKeyFromDefaultMethod($context, $definition, $keyDefaultMethod)
                    : $entryId;

                $taggedAsItemCollection[] = new TaggedAsItem($priority, $collectionKey, $entryId);
            }
        } else {
            $this->keyValid ??= '' !== trim($this->key)
                ? $this->key
                : throw ExTaggedAs::paramKey($this->tag, $this->key);

            foreach ($definitions as $entryId => $definition) {
                $context = new TagMetadataResolver($params, $priorityDefaultMethod, $entryId);
                $priority = $definition->getTagPriority($this->tag, $context);
                $collectionKey = $this->getTagKeyFromMetadataOrFromClassMethod(
                    $this->keyValid,
                    $context,
                    $definition,
                    $keyDefaultMethod,
                );

                $taggedAsItemCollection[] = new TaggedAsItem($priority, $collectionKey, $entryId);
            }
        }

        usort(
            $taggedAsItemCollection,
            static fn (TaggedAsItem $a, TaggedAsItem $b) => $b->priority <=> $a->priority
        );

        /** @var null|array<non-empty-string, true> $tmpComputedCollectionKeys */
        $tmpComputedCollectionKeys = null;

        foreach ($taggedAsItemCollection as $taggedAsItem) {
            if (isset($tmpComputedCollectionKeys[$taggedAsItem->collectionKey])) {
                continue;
            }

            $tmpComputedCollectionKeys[$taggedAsItem->collectionKey] = true;

            yield $taggedAsItem;
        }
    }

    /**
     * @param non-empty-string       $keyValid
     * @param false|non-empty-string $keyDefaultMethod
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagKeyFromMetadataOrFromClassMethod(
        string $keyValid,
        TagMetadataResolver $context,
        DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface $taggedAs,
        false|string $keyDefaultMethod,
    ): string {
        $metadataSrc = $taggedAs->getTag($this->tag) ?? [];

        if (!isset($metadataSrc[$keyValid])) {
            if (!($taggedAs instanceof DiTaggedObjectDefinitionInterface) || false === $keyDefaultMethod) {
                return $context->entryId;
            }

            return $this->getKeyFromDefaultMethod($context, $taggedAs, $keyDefaultMethod);
        }

        $keySrc = $metadataSrc[$keyValid];

        if (!is_string($keySrc) || '' === $keySrc) {
            throw ExTaggedAs::keyInvalidType($context->entryId, $this->tag, $keyValid, $keySrc, null);
        }

        try {
            $metadata = $context->parameters->resolveValue($metadataSrc);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            throw ExTaggedAs::invalidMetadata($context->entryId, $this->tag, $e);
        }

        $key = $metadata[$keyValid];

        if (!is_string($key) || '' === $key) {
            throw ExTaggedAs::keyInvalidType($context->entryId, $this->tag, $keyValid, $key, $keySrc);
        }

        if (!($taggedAs instanceof DiTaggedObjectDefinitionInterface)
            || !str_starts_with($key, self::SELF_METHOD_PREFIX)) {
            return $key;
        }

        $callable = [$taggedAs->getDefinitionIdentifier(), substr($key, self::SELF_METHOD_PREFIX_LENGTH)];
        $callableName = '';

        if (!is_callable($callable, callable_name: $callableName)) {
            $placeholder = $key !== $keySrc
                ? $keySrc
                : null;

            throw ExTaggedAs::keyMethodNotFound(
                $context->entryId,
                $this->tag,
                $keyValid,
                $key,
                $callableName,
                $placeholder,
            );
        }

        try {
            return $this->getTagKeyFromClassMethod($callableName, $metadata);
        } catch (UnexpectedValueException $e) {
            throw ExTaggedAs::invalidReturnType($context->entryId, $this->tag, $e);
        } catch (Throwable $e) {
            throw ExTaggedAs::invokeMethod($context->entryId, $this->tag, $callableName, 'the method', $e);
        }
    }

    /**
     * @param non-empty-string $keyDefaultMethod
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getKeyFromDefaultMethod(TagMetadataResolver $context, DiTaggedObjectDefinitionInterface $taggedAs, string $keyDefaultMethod): string
    {
        $callableName = '';

        if (!is_callable([$taggedAs->getDefinitionIdentifier(), $keyDefaultMethod], callable_name: $callableName)) {
            return $context->entryId;
        }

        try {
            $metadata = $context->parameters->resolveValue($taggedAs->getTag($this->tag) ?? []);
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
            throw ExTaggedAs::invalidMetadata($context->entryId, $this->tag, $e);
        }

        try {
            return $this->getTagKeyFromClassMethod($callableName, $metadata);
        } catch (UnexpectedValueException $e) {
            throw ExTaggedAs::invalidReturnType($context->entryId, $this->tag, $e);
        } catch (Throwable $e) {
            throw ExTaggedAs::invokeMethod($context->entryId, $this->tag, $callableName, 'the default method', $e);
        }
    }

    /**
     * @param callable-string          $callable
     * @param ArraySourceParameterType $metadata
     *
     * @return non-empty-string
     *
     * @throws UnexpectedValueException
     */
    private function getTagKeyFromClassMethod(callable $callable, array $metadata): string
    {
        $itemIdentifier = $callable($this->tag, $metadata);

        if (!is_string($itemIdentifier) || '' === $itemIdentifier) {
            throw new UnexpectedValueException(
                sprintf(
                    'The method "%s()" must return a non-empty string, %s returned.',
                    $callable,
                    ExceptionValueFormatter::formatValue($itemIdentifier),
                )
            );
        }

        return $itemIdentifier;
    }
}
