<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Arguments;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\DiFactory;
use Kaspi\DiContainer\Attributes\DiRuntime;
use Kaspi\DiContainer\Attributes\Inject;
use Kaspi\DiContainer\Attributes\InjectByCallable;
use Kaspi\DiContainer\Attributes\Parameter;
use Kaspi\DiContainer\Attributes\ParameterRuntime;
use Kaspi\DiContainer\Attributes\ProxyClosure;
use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionCallable;
use Kaspi\DiContainer\DiDefinition\DiDefinitionFactory;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure;
use Kaspi\DiContainer\DiDefinition\DiDefinitionRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DTO\AutowirePriorityBoundConfiguration;
use Kaspi\DiContainer\DTO\PriorityBoundArguments;
use Kaspi\DiContainer\Exception\ArgumentBuilderException;
use Kaspi\DiContainer\Exception\AutowireParameterTypeException;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\Arguments\ArgumentBuilderInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionParameterWithContextInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\AutowireExceptionInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionFunctionAbstract;
use ReflectionParameter;
use Throwable;

use function array_key_exists;
use function array_slice;
use function class_exists;
use function count;
use function is_int;
use function is_object;
use function is_string;
use function sprintf;
use function var_export;

/**
 * @phpstan-import-type DiDefinitionType from DiDefinitionArgumentsInterface
 * @phpstan-import-type BindArgumentsType from DiDefinitionArgumentsInterface
 */
final class ArgumentBuilder implements ArgumentBuilderInterface
{
    /**
     * @var array<non-empty-string, int>
     */
    private array $flippedParamNames;

    /**
     * @param BindArgumentsType $bindArguments
     * @param bool              $forcingPriorityUsingBindingArguments binding arguments as highest priority, then Php attributes
     */
    public function __construct(
        private readonly array $bindArguments,
        private readonly ReflectionFunctionAbstract $functionOrMethod,
        private readonly DiContainerInterface $container,
        private readonly bool $forcingPriorityUsingBindingArguments,
    ) {}

    public function getBindArguments(): array
    {
        return $this->bindArguments;
    }

    public function getFunctionOrMethod(): ReflectionFunctionAbstract
    {
        return $this->functionOrMethod;
    }

    public function getContainer(): DiContainerInterface
    {
        return $this->container;
    }

    public function build(): array
    {
        if (!$this->container->getConfig()->isUseAttribute()) {
            return $this->basedOnBindArguments();
        }

        return $this->forcingPriorityUsingBindingArguments
            ? $this->basedOnBindArgumentsAsPriorityAndPhpAttributes()
            : $this->basedOnPhpAttributes();
    }

    public function resolve(?DiDefinitionInterface $context = null): array
    {
        $resolvedArgs = [];
        $args = $this->build();

        foreach ($args as $argNameOrIndex => $arg) {
            try {
                $resolvedArgs[$argNameOrIndex] = $arg instanceof DiDefinitionInterface
                    ? $arg->resolve($this->container, $context)
                    : $arg;
            } catch (ContainerExceptionInterface $e) {
                if (is_int($argNameOrIndex)) {
                    $param = $this->functionOrMethod->getParameters()[$argNameOrIndex] ?? null;
                    $argPresentedBy = null !== $param && array_key_exists($param->getName(), $this->bindArguments)
                        ? $param->getName()
                        : $argNameOrIndex;
                } else {
                    $argPresentedBy = $argNameOrIndex;
                }

                $argMessage = is_int($argPresentedBy)
                    ? sprintf('at position #%d', $argPresentedBy)
                    : sprintf('by named argument $%s', $argPresentedBy);

                throw new ArgumentBuilderException(
                    message: sprintf('Cannot resolve parameter %s in %s.', $argMessage, Helper::functionName($this->functionOrMethod)),
                    previous: $e
                );
            }
        }

        return $resolvedArgs;
    }

    /**
     * @return BindArgumentsType
     *
     * @throws ArgumentBuilderException
     */
    private function basedOnBindArguments(): array
    {
        $args = [];

        foreach ($this->functionOrMethod->getParameters() as $param) {
            if (false !== $this->pushFromBindArguments($args, $param)) {
                continue;
            }

            $this->pushFromParameterType($args, $param);
        }

        foreach ($this->getTailArguments() as $arg) {
            $args[] = $arg;
        }

        return $args;
    }

    /**
     * @return BindArgumentsType
     *
     * @throws ArgumentBuilderException
     */
    private function basedOnPhpAttributes(): array
    {
        $args = [];

        foreach ($this->functionOrMethod->getParameters() as $param) {
            try {
                $attributes = AttributeReader::getAttributeOnParameter($param);

                if ($attributes->valid()) {
                    /** @var null|class-string $paramType */
                    $paramType = null;
                    foreach ($attributes as $attr) {
                        $args[] = $this->convertArgumentObjectToDiDefinition($attr, $param, $paramType);
                    }

                    continue;
                }
            } catch (AutowireExceptionInterface $e) {
                throw new ArgumentBuilderException(
                    message: sprintf('Cannot build argument via php attribute for %s in %s.', $param, Helper::functionName($param->getDeclaringFunction())),
                    previous: $e
                );
            }

            if (false !== $this->pushFromBindArguments($args, $param)) {
                continue;
            }

            $this->pushFromParameterType($args, $param);
        }

        foreach ($this->getTailArguments() as $arg) {
            $args[] = $this->convertArgumentObjectToDiDefinition($arg);
        }

        return $args;
    }

    /**
     * @return BindArgumentsType
     *
     * @throws ArgumentBuilderException
     */
    private function basedOnBindArgumentsAsPriorityAndPhpAttributes(): array
    {
        $args = [];

        foreach ($this->functionOrMethod->getParameters() as $param) {
            if (false !== $this->pushFromBindArguments($args, $param)) {
                continue;
            }

            try {
                $attributes = AttributeReader::getAttributeOnParameter($param);

                if ($attributes->valid()) {
                    /** @var null|class-string $paramType */
                    $paramType = null;
                    foreach ($attributes as $attr) {
                        $args[] = $this->convertArgumentObjectToDiDefinition($attr, $param, $paramType);
                    }

                    continue;
                }
            } catch (AutowireExceptionInterface $e) {
                throw new ArgumentBuilderException(
                    message: sprintf('Cannot build argument via php attribute for %s in %s.', $param, Helper::functionName($param->getDeclaringFunction())),
                    previous: $e
                );
            }

            $this->pushFromParameterType($args, $param);
        }

        foreach ($this->getTailArguments() as $arg) {
            $args[] = $this->convertArgumentObjectToDiDefinition($arg);
        }

        return $args;
    }

    /**
     * @param BindArgumentsType $args
     *
     * @throws ArgumentBuilderException
     */
    private function pushFromParameterType(array &$args, ReflectionParameter $param): void
    {
        if ($param->isDefaultValueAvailable()) {
            return;
        }

        try {
            $strType = Helper::getParameterTypeHint($param, $this->container);

            if (!$this->container->has($strType)) {
                throw new NotFoundException(id: $strType);
            }

            $args[$param->getPosition()] = new DiDefinitionGet($strType); // @phpstan-ignore parameterByRef.type
        } catch (AutowireParameterTypeException|NotFoundExceptionInterface $e) {
            throw new ArgumentBuilderException(
                message: sprintf('Cannot build argument via type hint for %s in %s.', $param, Helper::functionName($param->getDeclaringFunction())),
                previous: $e
            );
        }
    }

    /**
     * @param BindArgumentsType $args
     *
     * @return bool when argument found return true
     */
    private function pushFromBindArguments(array &$args, ReflectionParameter $param): bool
    {
        $argNameOrIndex = match (true) {
            array_key_exists($param->name, $this->bindArguments) => $param->name,
            array_key_exists($param->getPosition(), $this->bindArguments) => $param->getPosition(),
            default => false,
        };

        if (false !== $argNameOrIndex) {
            if ($param->isVariadic()) {
                foreach ($this->capturingVariadicArguments($argNameOrIndex) as $argKey => $variadicArgument) {
                    $paramType = null;
                    $args[$argKey] = $definition = $this->convertArgumentObjectToDiDefinition($variadicArgument, $param, $paramType);
                    $this->setContainerParameterContext($argKey, $definition, $param);
                }

                return true; // Variadic Parameter has last position
            }

            // @phpstan-ignore parameterByRef.type
            $args[$param->getPosition()] = $definition = $this->convertArgumentObjectToDiDefinition($this->bindArguments[$argNameOrIndex], $param);
            $this->setContainerParameterContext($argNameOrIndex, $definition, $param);

            return true;
        }

        /*
         * Even if the binding argument is not found by position or named argument,
         * it is possible to pass a named argument by any name.
         */
        if ($param->isVariadic()) {
            foreach ($this->capturingVariadicArguments($param->name) as $argKey => $variadicArgument) {
                $paramType = null;
                $args[$argKey] = $definition = $this->convertArgumentObjectToDiDefinition($variadicArgument, $param, $paramType);
                $this->setContainerParameterContext($argKey, $definition, $param);
            }

            return true; // Variadic Parameter has last position
        }

        return false;
    }

    /**
     * Add unused bind arguments.
     * This can be useful for functions without arguments or tail argument
     * that use functions like `func_get_args()` or any `func_*()`.
     *
     * @return BindArgumentsType
     *
     * @throws ArgumentBuilderException
     */
    private function getTailArguments(): array
    {
        if (!$this->functionOrMethod->isVariadic()
            && (count($this->bindArguments) > ($c = count($this->functionOrMethod->getParameters())))) {
            $tailArgs = array_slice($this->bindArguments, $c, preserve_keys: true);

            foreach ($tailArgs as $key => $value) {
                if (is_string($key)) {
                    throw new ArgumentBuilderException(
                        sprintf('Cannot build arguments for %s. Does not accept unknown named parameter $%s.', Helper::functionName($this->functionOrMethod), $key)
                    );
                }
            }

            return $tailArgs;
        }

        return [];
    }

    /**
     * @return BindArgumentsType
     */
    private function capturingVariadicArguments(int|string $argumentNameOrIndex): array
    {
        if (is_int($argumentNameOrIndex)) {
            return array_slice($this->bindArguments, $argumentNameOrIndex, preserve_keys: true);
        }

        if (!isset($this->flippedParamNames)) {
            $this->flippedParamNames = [];
            foreach ($this->functionOrMethod->getParameters() as $index => $param) {
                $this->flippedParamNames[$param->getName()] = $index;
            }
        }

        $tailArgs = [];

        foreach ($this->bindArguments as $nameOrIndex => $value) {
            if (!isset($this->flippedParamNames[$nameOrIndex]) || $nameOrIndex === $argumentNameOrIndex) {
                $tailArgs[$nameOrIndex] = $value;
            }
        }

        return $tailArgs;
    }

    private function setContainerParameterContext(int|string $argKey, mixed $definition, ReflectionParameter $param): void
    {
        if (!($definition instanceof DiDefinitionParameterWithContextInterface) || '' !== $definition->getDefinition()) {
            return;
        }

        if ($param->isVariadic()) {
            $paramContext = is_string($argKey)
                ? $argKey
                : $param->name;
            $definition->setContext($paramContext);
        } else {
            $definition->setContext($param->name);
        }
    }

    private function invalidTailArgument(string $message): ArgumentBuilderException
    {
        return new ArgumentBuilderException(
            sprintf('Cannot build arguments for %s. %s', Helper::functionName($this->functionOrMethod), $message)
        );
    }

    /**
     * @param null|class-string $paramType
     *
     * @throws ArgumentBuilderException
     */
    private function convertArgumentObjectToDiDefinition(mixed $value, ?ReflectionParameter $reflectionParameter = null, ?string &$paramType = null): mixed
    {
        if (!is_object($value) || !$this->container->getConfig()->isUseAttribute()) {
            return $value;
        }

        if (Autowire::class === $value::class) {
            /** @var class-string $definition */
            $definition = $value->id;

            if (null === $reflectionParameter && (!class_exists($definition) || !$this->container->has($definition))) {
                throw $this->invalidTailArgument(
                    sprintf('The $id parameter with value %s for the %s attribute must point to a declared container definition.', var_export($definition, true), Autowire::class)
                );
            }

            if (null !== $reflectionParameter && '' === $definition) {
                $definition = $paramType ??= Helper::getParameterTypeHint($reflectionParameter, $this->container);
            }

            $priorityBoundConfiguration = new AutowirePriorityBoundConfiguration($value->arguments, $value->setups, $value->tags, $value->getResetter());
            $definitionAutowire = new DiDefinitionAutowire($definition, $value->isSingleton, $value->isLazy, $priorityBoundConfiguration);
            $definitionAutowire->freeze();

            return $definitionAutowire;
        }

        if (DiFactory::class === $value::class) {
            $priorityBoundArguments = new PriorityBoundArguments($value->arguments);
            $definitionFactory = new DiDefinitionFactory($value->definition, priorityBoundArguments: $priorityBoundArguments);
            $definitionFactory->freeze();

            return $definitionFactory;
        }

        if (Inject::class === $value::class) {
            $containerIdentifier = $value->id;

            if (null === $reflectionParameter && '' === $containerIdentifier) {
                throw $this->invalidTailArgument(
                    sprintf('The $id parameter for the %s attribute must be a non-empty string.', Inject::class)
                );
            }

            if (null !== $reflectionParameter && '' === $containerIdentifier) {
                $containerIdentifier = $paramType ??= Helper::getParameterTypeHint($reflectionParameter, $this->container);
            }

            return new DiDefinitionGet($containerIdentifier);
        }

        if (InjectByCallable::class === $value::class) {
            $definitionCallable = new DiDefinitionCallable($value->getCallable());
            $definitionCallable->bindArguments(...$value->arguments);
            $definitionCallable->freeze();

            return $definitionCallable;
        }

        if (ProxyClosure::class === $value::class) {
            return new DiDefinitionProxyClosure($value->id);
        }

        if (TaggedAs::class === $value::class) {
            return new DiDefinitionTaggedAs(
                $value->name,
                $value->isLazy,
                $value->priorityDefaultMethod,
                $value->useKeys,
                $value->key,
                $value->keyDefaultMethod,
                $value->containerIdExclude,
                $value->selfExclude,
            );
        }

        if (Parameter::class === $value::class) {
            $parameter = new DiDefinitionParameter($value->name);

            if (null !== $reflectionParameter) {
                $parameter->setContext('' === $value->name ? $reflectionParameter->name : null);
            }

            return $parameter;
        }

        if (ParameterRuntime::class === $value::class) {
            $parameterRuntime = new DiDefinitionParameterRuntime($value->name, $value->message);

            if (null !== $reflectionParameter) {
                $parameterRuntime->setContext('' === $value->name ? $reflectionParameter->name : null);
            }

            return $parameterRuntime;
        }

        if (DiRuntime::class === $value::class) {
            $containerIdentifier = $value->containerIdentifier;

            if ('' === $containerIdentifier) {
                if (null === $reflectionParameter) {
                    throw $this->invalidTailArgument(
                        sprintf('The $containerIdentifier parameter for attribute %s must be a non-empty string, or FQCN.', DiRuntime::class)
                    );
                }

                try {
                    $containerIdentifier = $paramType ??= Helper::getParameterTypeHint($reflectionParameter, $this->container);
                } catch (AutowireParameterTypeException $e) {
                    throw $this->invalidParameterTypeHintForConverter($reflectionParameter, $value::class, $e);
                }
            }

            if (!$this->container->has($containerIdentifier)) {
                throw new ArgumentBuilderException(
                    sprintf('Cannot build arguments for %s. The $containerIdentifier parameter for attribute %s must point to a declared container definition. Reason: No entry was found for %s container identifier.', Helper::functionName($this->functionOrMethod), DiRuntime::class, var_export($containerIdentifier, true)),
                    previous: new NotFoundException(id: $containerIdentifier)
                );
            }

            $diRuntime = new DiDefinitionRuntime($containerIdentifier, $value->message, $value->classDefinition);
            $diRuntime->freeze();

            return $diRuntime;
        }

        return $value;
    }

    private function invalidParameterTypeHintForConverter(ReflectionParameter $param, string $attributeClass, Throwable $e): ArgumentBuilderException
    {
        return new ArgumentBuilderException(
            sprintf('Cannot build argument via attribute %s for the %s in %s.', $attributeClass, $param, Helper::functionName($this->functionOrMethod)),
            previous: $e,
        );
    }
}
