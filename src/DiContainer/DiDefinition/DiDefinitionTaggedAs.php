<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition;

use Generator;
use InvalidArgumentException;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\Exception\AutowireException;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionNoArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTaggedAsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedObjectDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\ResetInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;

use function array_flip;
use function array_map;
use function explode;
use function is_array;
use function is_callable;
use function is_string;
use function sprintf;
use function str_starts_with;
use function trim;
use function usort;
use function var_export;

final class DiDefinitionTaggedAs implements DiDefinitionTaggedAsInterface, DiDefinitionNoArgumentsInterface, ResetInterface
{
    private bool $keyChecked;
    private readonly bool $isUseKeys;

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

            $collectionKey = $this->isUseKeys
                ? $this->getTagKeyFromTagOptionsOrFromClassMethod($containerIdentifier, $definition)
                : $index++;

            $context = new TagMetadataResolver($parameters, $this->priorityDefaultMethod);
            $priority = $definition->getTagPriority($this->tag, $context);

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
     * @param non-empty-string $identifier
     *
     * @return non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagKeyFromTagOptionsOrFromClassMethod(string $identifier, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface $taggedAs): string
    {
        if (null !== $this->key) {
            if (!isset($this->keyChecked)) {
                if ('' === trim($this->key)) {
                    throw new DiDefinitionException(
                        sprintf('Parameter $key for %s::__construct() must be non-empty string. Tag is "%s".', self::class, $this->tag)
                    );
                }

                $this->keyChecked = true;
            }

            $optionKey = $taggedAs->getTag($this->tag)[$this->key] ?? null;

            if (null !== $optionKey) {
                if (!is_string($optionKey) || '' === trim($optionKey)) {
                    throw new DiDefinitionException(
                        sprintf('Cannot get key for tag "%s" via tag options. The value of option name "%s" must be non-empty string. Got value: %s', $this->tag, $this->key, var_export($optionKey, true))
                    );
                }

                if (!$taggedAs instanceof DiTaggedObjectDefinitionInterface) {
                    return $optionKey;
                }

                if (!str_starts_with($optionKey, 'self::')) {
                    return $optionKey;
                }

                try {
                    $method = explode('::', $optionKey)[1];

                    return $this->getTagKeyFromClassMethod($taggedAs->getDefinitionIdentifier(), $method, $taggedAs);
                } catch (AutowireException|InvalidArgumentException $e) {
                    throw new DiDefinitionException(
                        message: sprintf('Cannot get key for tag "%s" via method %s::%s(). Caused by: %s', $this->tag, $taggedAs->getDefinitionIdentifier(), $method, $e->getMessage()),
                        previous: $e
                    );
                }
            }
        }

        if (null === $this->keyDefaultMethod || !($taggedAs instanceof DiTaggedObjectDefinitionInterface)) {
            return $identifier;
        }

        try {
            return $this->getTagKeyFromClassMethod($taggedAs->getDefinitionIdentifier(), $this->keyDefaultMethod, $taggedAs);
        } catch (InvalidArgumentException) {
            return $identifier;
        } catch (AutowireException $e) {
            throw new DiDefinitionException(
                message: sprintf('Cannot get key for tag "%s" via default method %s::%s(). Caused by: %s', $this->tag, $taggedAs->getDefinitionIdentifier(), $this->keyDefaultMethod, $e->getMessage()),
                previous: $e
            );
        }
    }

    /**
     * @return non-empty-string
     *
     * @throws AutowireException|InvalidArgumentException
     */
    private function getTagKeyFromClassMethod(string $class, string $method, DiTaggedObjectDefinitionInterface $taggedAs): string
    {
        $callable = [$class, $method];

        if (!is_callable($callable)) {
            throw new InvalidArgumentException('Method must be exist and declared with public and static modifiers.');
        }

        $key = $callable($this->tag, $taggedAs->getTag($this->tag) ?? []);

        return is_string($key) && '' !== $key
            ? $key
            : throw new AutowireException(sprintf('Method must return non-empty string but return "%s"', var_export($key, true)));
    }
}
