<?php

declare(strict_types=1);

namespace Kaspi\DiContainer;

use Closure;
use Generator;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionFactory;
use Kaspi\DiContainer\DiDefinition\DiDefinitionRuntime;
use Kaspi\DiContainer\DTO\AutowirePriorityBoundConfiguration;
use Kaspi\DiContainer\DTO\PriorityBoundArguments;
use Kaspi\DiContainer\Exception\AutowireException;
use Kaspi\DiContainer\Exception\CallCircularDependencyException;
use Kaspi\DiContainer\Exception\ContainerException;
use Kaspi\DiContainer\Exception\ContainerIdentifierAlreadyRegisteredException;
use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Interfaces\DiContainerCallInterface;
use Kaspi\DiContainer\Interfaces\DiContainerConfigInterface;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiContainerSetterInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionAutowireInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionIdentifierInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionLinkInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionResetterInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionRuntimeInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionSingletonInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTaggedAsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedObjectDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\AutowireExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ContainerIdentifierAlreadyRegisteredExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ContainerIdentifierExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\ResetInterface;
use Kaspi\DiContainer\Interfaces\SourceDefinitionsMutableInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\SourceDefinitions\ImmediateSourceDefinitionsMutable;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionFunction;
use ReflectionMethod;

use function array_key_exists;
use function array_keys;
use function array_map;
use function class_exists;
use function count;
use function explode;
use function implode;
use function interface_exists;
use function is_array;
use function is_callable;
use function is_object;
use function sprintf;
use function str_contains;
use function trigger_error;
use function var_export;

/**
 * @phpstan-import-type NotParsedCallable from DiContainerCallInterface
 * @phpstan-import-type ParsedCallable from DiContainerCallInterface
 * @phpstan-import-type DiDefinitionType from DiDefinitionArgumentsInterface
 * @phpstan-import-type SourceParameterType from SourceParametersMutableInterface
 *
 * @phpstan-type TagName non-empty-string
 * @phpstan-type ContainerIdentifier non-empty-string
 */
class DiContainer implements DiContainerInterface, DiContainerSetterInterface, DiContainerCallInterface, ResetInterface
{
    protected readonly SourceDefinitionsMutableInterface $definitions;

    protected readonly SourceParametersMutableInterface $parameters;

    /**
     * @var array<class-string|string, DiDefinitionInterface>
     */
    protected array $diResolvedDefinition = [];

    /**
     * @var array<class-string|string, mixed>
     */
    protected array $resolved = [];

    /**
     * Watch circular call.
     *
     * @var array<class-string|string, true>
     */
    protected array $circularCallWatcher = [];

    /**
     * Memorizing a class or interface using zero-definition configuration.
     *
     * @see DiContainerConfigInterface::isUseZeroConfigurationDefinition()
     *
     * @var array<class-string|string, bool>
     */
    protected array $hasViaZeroConfig = [];

    /**
     * @var array<class-string, true>
     */
    protected readonly array $containerIds;

    /**
     * @var array<class-string, true>
     */
    private array $flippedObjectInterfaceNames;

    /**
     * @var array<TagName, array<ContainerIdentifier, DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface>>
     */
    private array $cacheOfTaggedDefinitions;

    /**
     * @param iterable<non-empty-string|non-negative-int, DiDefinitionIdentifierInterface|mixed> $definitions
     * @param iterable<class-string|non-empty-string>                                            $removedDefinitionIds
     * @param iterable<non-empty-string, SourceParameterType>|SourceParametersMutableInterface   $parameters
     *
     * @throws ContainerIdentifierExceptionInterface
     * @throws ContainerIdentifierAlreadyRegisteredExceptionInterface
     */
    public function __construct(
        iterable|SourceDefinitionsMutableInterface $definitions = [],
        protected DiContainerConfigInterface $config = new DiContainerNullConfig(),
        iterable $removedDefinitionIds = [],
        iterable|SourceParametersMutableInterface $parameters = [],
    ) {
        $this->definitions = !($definitions instanceof SourceDefinitionsMutableInterface)
            ? new ImmediateSourceDefinitionsMutable($definitions, $removedDefinitionIds)
            : $definitions;
        $this->parameters = !($parameters instanceof SourceParametersMutableInterface)
            ? new ImmediateSourceParameters($parameters)
            : $parameters;
        $this->containerIds = [ContainerInterface::class => true, DiContainerInterface::class => true, self::class => true];
    }

    public function get(string $id): mixed
    {
        return array_key_exists($id, $this->resolved)
            ? $this->resolved[$id]
            : $this->resolve($id);
    }

    public function has(string $id): bool
    {
        return $this->definitions->has($id)
            || array_key_exists($id, $this->resolved)
            || isset($this->containerIds[$id])
            || $this->hasViaZeroConfigurationDefinition($id);
    }

    public function set(string $id, mixed $definition): static
    {
        if (isset($this->containerIds[$id]) || ObjectResetters::class === $id) {
            throw new ContainerIdentifierAlreadyRegisteredException(id: $id);
        }

        $this->definitions->set($id, $definition);

        if (isset($this->cacheOfTaggedDefinitions)) {
            $srcDefinition = $this->definitions->get($id);

            if ($srcDefinition instanceof DiTaggedDefinitionInterface) {
                try {
                    $tagNames = $this->getTagNamesFromDefinition($srcDefinition);

                    foreach ($tagNames as $tagName) {
                        if (isset($this->cacheOfTaggedDefinitions[$tagName])) {
                            $this->cacheOfTaggedDefinitions[$tagName][$id] = $srcDefinition;
                        }
                    }
                } catch (DiDefinitionExceptionInterface) {
                }
            }
        }

        return $this;
    }

    public function call(array|callable|string $definition, mixed ...$argument): mixed
    {
        @trigger_error('The call() method is deprecated, use the invoke() method instead. This method will be removed in the next major release.', E_USER_DEPRECATED);

        return $this->invoke($definition, $argument); // @phpstan-ignore argument.type, argument.type
    }

    public function invoke(array|callable|string $definition, array $arguments = []): mixed
    {
        $callableName = '';

        if (is_callable($definition, callable_name: $callableName)) {
            $reflection = match (true) {
                $definition instanceof Closure => new ReflectionFunction($definition),
                !str_contains($callableName, '::') => new ReflectionFunction($callableName),
                default => new ReflectionMethod(...explode('::', $callableName, 2)),
            };

            $args = (new ArgumentBuilder($arguments, $reflection, $this, false))->resolve();

            if ($reflection instanceof ReflectionFunction) {
                return $reflection->invokeArgs($args);
            }

            $object = match (true) {
                is_object($definition) => $definition,
                is_array($definition) && is_object($definition[0]) => $definition[0],
                default => null,
            };

            return $reflection->invokeArgs($object, $args);
        }

        $reflection = null;

        if (is_array($definition)
            && isset($definition[0], $definition[1])
            && Helper::isValidClassName($definition[0])
            && Helper::isValidMethodName($definition[1])
        ) {
            try {
                $reflection = new ReflectionMethod($definition[0], $definition[1]);
            } catch (ReflectionException $e) {
                throw new DiDefinitionException(
                    sprintf('Cannot create callable from ["%s", "%s"].', $definition[0], $definition[1]),
                    previous: $e,
                );
            }
        } elseif (Helper::isValidClassName($definition)) {
            [$class, $method] = [$definition, '__invoke'];

            try {
                $reflection = new ReflectionMethod($class, $method);
            } catch (ReflectionException $e) {
                throw new DiDefinitionException(
                    sprintf('Cannot create callable from "%s".', $definition),
                    previous: $e
                );
            }
        } elseif (Helper::isValidClassMethodNames($definition)) {
            [$class, $method] = explode('::', $definition, 2);

            try {
                $reflection = new ReflectionMethod($class, $method);
            } catch (ReflectionException $e) {
                throw new DiDefinitionException(
                    sprintf('Cannot create callable from "%s".', $definition),
                    previous: $e
                );
            }
        }

        if (null === $reflection) {
            throw new DiDefinitionException(
                sprintf('Cannot create callable from %s.', ExceptionValueFormatter::formatValue($definition))
            );
        }

        try {
            $object = $this->get($reflection->class);
        } catch (ContainerExceptionInterface $e) {
            throw new DiDefinitionException(
                sprintf(
                    'Cannot get entry via container identifier "%s" for create callable definition.',
                    $reflection->class
                ),
                previous: $e
            );
        }

        if (!is_object($object)) {
            throw new DiDefinitionException(
                sprintf(
                    'The entry retrieved from the container via the identifier "%s" must be an object, got %s.',
                    $reflection->class,
                    ExceptionValueFormatter::formatValue($object)
                )
            );
        }

        if ($object::class !== $reflection->class) {
            throw new DiDefinitionException(
                sprintf(
                    'The entry retrieved from the container via the identifier "%s" '
                    .'must be an instance of the class "%s", got "%s".',
                    $reflection->class,
                    $reflection->class,
                    $object::class
                )
            );
        }

        $args = (new ArgumentBuilder($arguments, $reflection, $this, false))->resolve();

        return $reflection->invokeArgs($object, $args);
    }

    /**
     * @return iterable<class-string|non-empty-string, DiDefinitionRuntimeInterface|DiDefinitionType>
     */
    public function getDefinitions(): iterable
    {
        foreach ($this->definitions->getIterator() as $id => $definition) {
            if (!isset($this->containerIds[$id])) {
                yield $id => $definition;
            }
        }

        if ($this->config->isConfigureObjectResettersFromDefinitions() && !$this->definitions->has(ObjectResetters::class)) {
            yield ObjectResetters::class => $this->autoconfigureObjectResettersDefinition();
        }
    }

    public function getConfig(): DiContainerConfigInterface
    {
        return $this->config;
    }

    public function findTaggedDefinitions(string $tag): iterable
    {
        if (isset($this->cacheOfTaggedDefinitions[$tag])) {
            yield from $this->cacheOfTaggedDefinitions[$tag];

            return;
        }

        foreach ($this->definitions->getIterator() as $containerIdentifier => $definition) {
            if ($definition instanceof DiTaggedDefinitionInterface) {
                $tagNames = $this->getTagNamesFromDefinition($definition);

                foreach ($tagNames as $tagName) {
                    $this->cacheOfTaggedDefinitions[$tagName][$containerIdentifier] = $definition;

                    if ($tagName === $tag) {
                        yield $containerIdentifier => $definition;
                    }
                }
            }
        }
    }

    /**
     * @return (DiDefinitionInterface&DiDefinitionType)|DiDefinitionRuntimeInterface
     */
    public function getDefinition(string $id): DiDefinitionInterface
    {
        if (isset($this->containerIds[$id]) || !$this->has($id)) {
            throw new NotFoundException(id: $id);
        }

        try {
            return $this->resolveDefinition($id);
        } catch (AutowireExceptionInterface $e) {
            throw new ContainerException(
                sprintf('Cannot create definition via container identifier %s.', var_export($id, true)),
                previous: $e
            );
        }
    }

    public function getRemovedDefinitionIds(): iterable
    {
        yield from $this->definitions->getRemovedDefinitionIds();
    }

    public function parameters(): SourceParametersMutableInterface
    {
        return $this->parameters;
    }

    public function reset(): void
    {
        $this->definitions->reset();
        $this->parameters->reset();
        $this->diResolvedDefinition = $this->resolved = $this->hasViaZeroConfig = [];
        unset($this->cacheOfTaggedDefinitions, $this->flippedObjectInterfaceNames);
    }

    /**
     * Resolve dependencies.
     *
     * @param class-string|string $id
     *
     * @throws ContainerExceptionInterface|NotFoundExceptionInterface
     */
    protected function resolve(string $id): mixed
    {
        try {
            if (isset($this->containerIds[$id])) {
                return $this;
            }

            if (!$this->has($id)) {
                throw new NotFoundException($this->getMessageChainResolving($id), id: $id);
            }

            $this->checkCyclicalDependencyCall($id);
            $this->circularCallWatcher[$id] = true;

            $diDefinition = $this->resolveDefinition($id);

            if ($diDefinition instanceof DiDefinitionLinkInterface) {
                $this->resolve($diDefinition->getDefinition());
            }

            $resolvedEntry = $diDefinition->resolve($this, $this);

            if ($diDefinition instanceof DiDefinitionSingletonInterface
                && !($diDefinition->isSingleton() ?? $this->config->isSingletonServiceDefault())) {
                return $resolvedEntry;
            }

            return $this->resolved[$id] = $resolvedEntry;
        } finally {
            unset($this->circularCallWatcher[$id]);
        }
    }

    /**
     * @param class-string|string $id
     *
     * @throws AutowireException|NotFoundException
     */
    protected function resolveDefinition(string $id): DiDefinitionAutowireInterface|DiDefinitionInterface|DiDefinitionLinkInterface|DiDefinitionSingletonInterface|DiDefinitionTaggedAsInterface
    {
        $sourceDefinition = $this->definitions->get($id);

        if (null !== $sourceDefinition) {
            return $sourceDefinition;
        }

        if (isset($this->diResolvedDefinition[$id])) {
            return $this->diResolvedDefinition[$id];
        }

        if (ObjectResetters::class === $id && $this->config->isConfigureObjectResettersFromDefinitions()) {
            $resetter = $this->autoconfigureObjectResettersDefinition();
            $this->definitions->set(ObjectResetters::class, $resetter);

            return $this->diResolvedDefinition[ObjectResetters::class] = $resetter;
        }

        try {
            $reflectionClass = new ReflectionClass($id); // @phpstan-ignore argument.type
        } catch (ReflectionException $e) {
            throw new NotFoundException($this->getMessageChainResolving($id), previous: $e, id: $id);
        }

        if ($reflectionClass->isInterface()) {
            if ($this->config->isUseAttribute()
                && null !== ($service = AttributeReader::getServiceAttribute($reflectionClass))) {
                $findId = $service->id;

                try {
                    do {
                        $this->circularCallWatcher[$findId] = true;
                        $definition = $this->resolveDefinition($findId);

                        if ($definition instanceof DiDefinitionLinkInterface) {
                            $findId = $definition->getDefinition();
                            $this->checkCyclicalDependencyCall($findId);
                        }
                    } while ($definition instanceof DiDefinitionLinkInterface);
                } finally {
                    unset($this->circularCallWatcher[$findId]);
                }

                return $this->diResolvedDefinition[$id] = $this->getDiDefinitionWrapper($definition, $service->isSingleton);
            }

            throw new AutowireException(sprintf('Attempting to resolve interface "%s". An interface that is not bound to a definition.', $id));
        }

        if ($this->config->isUseAttribute()) {
            if (null !== ($factory = AttributeReader::getDiFactoryAttributeOnClass($reflectionClass))) {
                $priorityBoundArguments = new PriorityBoundArguments($factory->arguments);
                $definitionFactory = new DiDefinitionFactory($factory->definition, $factory->isSingleton, $priorityBoundArguments);
                $definitionFactory->freeze();

                return $this->diResolvedDefinition[$id] = $definitionFactory;
            }

            if (($autowires = AttributeReader::getAutowireAttribute($reflectionClass))->valid()) {
                foreach ($autowires as $autowire) {
                    if ('' === $autowire->id || $autowire->id === $reflectionClass->name) {
                        $priorityBoundConfiguration = new AutowirePriorityBoundConfiguration($autowire->arguments, $autowire->setups, $autowire->tags, $autowire->getResetter());
                        $definitionAutowire = new DiDefinitionAutowire($reflectionClass, $autowire->isSingleton, $autowire->isLazy, $priorityBoundConfiguration);
                        $definitionAutowire->setContainerIdentifier($reflectionClass->name);
                        $definitionAutowire->freeze();

                        return $this->diResolvedDefinition[$id] = $definitionAutowire;
                    }
                }
            }

            if (($diRuntimes = AttributeReader::getDiRuntimeAttribute($reflectionClass))->valid()) {
                foreach ($diRuntimes as $diRuntime) {
                    if ('' === $diRuntime->containerIdentifier || $diRuntime->containerIdentifier === $reflectionClass->name) {
                        $definitionRuntime = new DiDefinitionRuntime($reflectionClass->name, $diRuntime->message);
                        $definitionRuntime->setResetter($diRuntime->getResetter());
                        $definitionRuntime->freeze();

                        return $this->diResolvedDefinition[$id] = $definitionRuntime;
                    }
                }
            }
        }

        $definitionAutowire = new DiDefinitionAutowire($reflectionClass, $this->config->isSingletonServiceDefault());
        $definitionAutowire->setContainerIdentifier($reflectionClass->name);
        $definitionAutowire->freeze();

        return $this->diResolvedDefinition[$id] = $definitionAutowire;
    }

    protected function getMessageChainResolving(string $currentResolveId): string
    {
        if (1 < count($this->circularCallWatcher)) {
            $chainIds = array_map(
                static fn (string $i) => var_export($i, true),
                [...array_keys($this->circularCallWatcher), ...[$currentResolveId]]
            );

            return sprintf('Chain resolving container identifiers: %s.', implode(' -> ', $chainIds));
        }

        return '';
    }

    protected function hasViaZeroConfigurationDefinition(string $id): bool
    {
        if (ObjectResetters::class === $id) {
            return $this->config->isConfigureObjectResettersFromDefinitions();
        }

        if (!$this->config->isUseZeroConfigurationDefinition()) {
            return false;
        }

        if (isset($this->hasViaZeroConfig[$id])) {
            return $this->hasViaZeroConfig[$id];
        }

        if ($this->definitions->isRemovedDefinition($id)) { // @phpstan-ignore argument.type
            return false;
        }

        if (class_exists($id) || interface_exists($id)) {
            return $this->hasViaZeroConfig[$id] = (!$this->config->isUseAttribute()
                || !AttributeReader::isAutowireExclude(new ReflectionClass($id)));
        }

        return $this->hasViaZeroConfig[$id] = false;
    }

    protected function checkCyclicalDependencyCall(string $id): void
    {
        if (array_key_exists($id, $this->circularCallWatcher)) {
            throw new CallCircularDependencyException(callIds: [...array_keys($this->circularCallWatcher), $id]);
        }
    }

    protected function autoconfigureObjectResettersDefinition(): DiDefinitionAutowire
    {
        $resetters = [];

        foreach ($this->definitions as $entryId => $definition) {
            if ($definition instanceof DiDefinitionResetterInterface
                && false !== ($definitionResetter = $definition->getResetter())) {
                $resetters[$entryId] = $definitionResetter;
            }
        }

        $definitionAutowireObjectResetter = new DiDefinitionAutowire(ObjectResetters::class, true);
        $definitionAutowireObjectResetter->setup('setup', [$resetters]);
        $definitionAutowireObjectResetter->setContainerIdentifier(ObjectResetters::class);
        $definitionAutowireObjectResetter->freeze();

        return $definitionAutowireObjectResetter;
    }

    /**
     * @return Generator<TagName>
     *
     * @throws DiDefinitionExceptionInterface
     */
    private function getTagNamesFromDefinition(DiTaggedDefinitionInterface|DiTaggedObjectDefinitionInterface $definition): Generator
    {
        if ($definition instanceof DiTaggedObjectDefinitionInterface) {
            // Pass container with configuration for determinate using php attribute or not.
            $definition->setContainer($this);

            foreach ($definition->getInterfaceNames() as $interfaceName) {
                $this->flippedObjectInterfaceNames[$interfaceName] = true;

                yield $interfaceName;
            }

            foreach ($definition->getTags() as $tagName => $options) {
                if (isset($this->flippedObjectInterfaceNames[$tagName])) {
                    continue;
                }

                if (interface_exists($tagName)) {
                    $this->flippedObjectInterfaceNames[$tagName] = true;

                    continue;
                }

                yield $tagName;
            }
        } else {
            foreach ($definition->getTags() as $tagName => $options) {
                yield $tagName;
            }
        }
    }

    private function getDiDefinitionWrapper(DiDefinitionAutowireInterface|DiDefinitionInterface $definition, ?bool $singleton): DiDefinitionSingletonInterface
    {
        return new class($definition, $singleton) implements DiDefinitionSingletonInterface {
            public function __construct(
                private readonly DiDefinitionAutowireInterface|DiDefinitionInterface $definition,
                private readonly ?bool $isSingleton
            ) {}

            public function getDefinition(): DiDefinitionAutowireInterface|DiDefinitionInterface
            {
                return $this->definition; // @codeCoverageIgnore
            }

            public function resolve(DiContainerInterface $container, mixed $context = null): mixed
            {
                return $this->definition->resolve($container, $context);
            }

            public function isSingleton(): ?bool
            {
                return $this->isSingleton;
            }
        };
    }
}
