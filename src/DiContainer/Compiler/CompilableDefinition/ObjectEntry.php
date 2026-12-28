<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Compiler\CompilableDefinition;

use Closure;
use Kaspi\DiContainer\Compiler\CompiledEntry;
use Kaspi\DiContainer\Compiler\Helper;
use Kaspi\DiContainer\Enum\SetupConfigureMethod;
use Kaspi\DiContainer\Exception\DefinitionCompileException;
use Kaspi\DiContainer\Helper as CommonHelper;
use Kaspi\DiContainer\Interfaces\Compiler\CompilableDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Compiler\CompiledEntryInterface;
use Kaspi\DiContainer\Interfaces\Compiler\DiContainerDefinitionsInterface;
use Kaspi\DiContainer\Interfaces\Compiler\DiDefinitionTransformerInterface;
use Kaspi\DiContainer\Interfaces\Compiler\Exception\DefinitionCompileExceptionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionAutowireInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ArgumentBuilderExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\ObjectResettersInterface;

use function get_debug_type;
use function is_array;
use function is_iterable;
use function is_string;
use function reset;
use function sprintf;
use function str_starts_with;
use function var_export;

use const PHP_EOL;
use const PHP_VERSION_ID;

final class ObjectEntry implements CompilableDefinitionInterface
{
    public function __construct(
        private readonly DiDefinitionAutowireInterface $definition,
        private readonly DiContainerDefinitionsInterface $diContainerDefinitions,
        private readonly DiDefinitionTransformerInterface $transformer,
    ) {}

    public function compile(string $containerVar, array $scopeVars = [], mixed $context = null): CompiledEntryInterface
    {
        if (PHP_VERSION_ID < 80400 && $this->definition->isLazy()) {
            throw new DefinitionCompileException(
                sprintf(
                    'The definition "%s" is a lazy object. '
                    .'Lazy objects require PHP 8.4 or higher, and the current PHP version is %s. '
                    .'For PHP versions below 8.4, you can implement lazy objects using the helper function '
                    .'"\Kaspi\DiContainer\diProxyClosure()" or the "\Kaspi\DiContainer\Attributes\ProxyClosure" attribute.',
                    $this->definition->getIdentifier(),
                    PHP_VERSION,
                )
            );
        }

        try {
            $argBuilderConstructor = $this->definition->exposeArgumentBuilder(
                $this->diContainerDefinitions->getContainer()
            );
        } catch (DiDefinitionExceptionInterface $e) {
            throw new DefinitionCompileException(
                sprintf('Cannot provide constructor arguments to a object definition "%s".', $this->definition->getIdentifier()),
                previous: $e,
            );
        }

        try {
            $setupArgBuilders = $this->definition->exposeSetupArgumentBuilders(
                $this->diContainerDefinitions->getContainer()
            );
        } catch (DiDefinitionExceptionInterface $e) {
            throw new DefinitionCompileException(
                sprintf('Cannot provide setter method arguments to a object definition "%s".', $this->definition->getIdentifier()),
                previous: $e,
            );
        }

        $fullyQualifiedClassName = '\\'.$this->definition->getDefinition()->getName();
        $objectExpression = sprintf('new %s', $fullyQualifiedClassName);
        $isSingleton = $this->definition->isSingleton() ?? $this->diContainerDefinitions->isSingletonDefinitionDefault();

        $objectCompiledEntry = new CompiledEntry(
            isSingleton: $isSingleton,
            scopeVars: [...$scopeVars, $containerVar],
            returnType: $fullyQualifiedClassName
        );

        if (null === $argBuilderConstructor && [] === $setupArgBuilders) {
            return $this->definition->isLazy()
                ? $this->generateLazyProxy($objectCompiledEntry, $objectExpression)
                : $objectCompiledEntry->setExpression($objectExpression);
        }

        $argsConstructorExpression = '';

        if (null !== $argBuilderConstructor) {
            try {
                $constructorArgs = $argBuilderConstructor->build();
            } catch (ArgumentBuilderExceptionInterface $e) {
                throw new DefinitionCompileException(
                    sprintf('Cannot build arguments for constructor class "%s".', $this->definition->getDefinition()->getName()),
                    previous: $e,
                );
            }

            if ([] !== $constructorArgs) {
                try {
                    $argsConstructorExpression = Helper::compileArguments(
                        $objectCompiledEntry,
                        $containerVar,
                        $constructorArgs,
                        $this->transformer,
                        $this->diContainerDefinitions,
                        $context,
                    );
                } catch (DefinitionCompileExceptionInterface $e) {
                    throw new DefinitionCompileException(
                        sprintf('Cannot compile arguments for %s.', CommonHelper::functionName($argBuilderConstructor->getFunctionOrMethod())),
                        previous: $e
                    );
                }
            }
        }

        $compiledObjectConstructor = $objectExpression.$argsConstructorExpression;

        if ([] === $setupArgBuilders) {
            return $this->definition->isLazy()
                ? $this->generateLazyProxy($objectCompiledEntry, $compiledObjectConstructor)
                : $objectCompiledEntry->setExpression($compiledObjectConstructor);
        }

        $objectCreateStatement = sprintf('%s = %s', $objectCompiledEntry->getScopeServiceVar(), $compiledObjectConstructor);
        $objectCompiledEntry->addToStatements($objectCreateStatement);

        if ($this->definition->getDefinition()->implementsInterface(ObjectResettersInterface::class)) {
            foreach ($setupArgBuilders as $setupArgBuilder) {
                $setupArgs = $setupArgBuilder->argumentBuilder()->build();
                $argumentResetters = reset($setupArgs);

                if (!is_iterable($argumentResetters)) {
                    throw new DefinitionCompileException(
                        sprintf('The first argument for %s should be `iterable` type. Got argument type `%s`.', CommonHelper::functionName($setupArgBuilder->argumentBuilder()->getFunctionOrMethod()), get_debug_type($argumentResetters))
                    );
                }

                $methodName = $setupArgBuilder->argumentBuilder()->getFunctionOrMethod()->name;
                $serviceVar = $objectCompiledEntry->getScopeServiceVar();

                $codeResetters = "[\n";

                foreach ($argumentResetters as $entryId => $resetter) {
                    $codeResetters .= sprintf('  %s => ', var_export($entryId, true));

                    if ($resetter instanceof Closure) {
                        $codeResetters .= $this->transformer->getClosureParser()->getCode($resetter);
                    } elseif (is_array($resetter) && is_string($resetter[0])) {
                        $class = str_starts_with($resetter[0], '\\') ? $resetter[0] : '\\'.$resetter[0];
                        $codeResetters .= sprintf('[%s, %s]', var_export($class, true), var_export($resetter[1], true));
                    } elseif (is_string($resetter)) {
                        $codeResetters .= sprintf('%s', var_export($resetter, true));
                    } else {
                        throw new DefinitionCompileException(
                            sprintf('The resetter for container identifier %s type should be is `callable` or `string`. Got type `%s`.', var_export($entryId, true), get_debug_type($resetter))
                        );
                    }

                    $codeResetters .= ",\n";
                }

                $codeResetters .= ']';

                $serviceSetupStatement = sprintf('%s->%s(%s)', $serviceVar, $methodName, $codeResetters);
                $objectCompiledEntry->addToStatements($serviceSetupStatement);
            }

            return $objectCompiledEntry->setExpression($objectCompiledEntry->getScopeServiceVar());
        }

        foreach ($setupArgBuilders as $setupArgBuilder) {
            try {
                $setupArgs = $setupArgBuilder->argumentBuilder()->build();
            } catch (ArgumentBuilderExceptionInterface $e) {
                throw new DefinitionCompileException(
                    sprintf('Cannot build arguments for setter method in definition %s.', CommonHelper::functionName($setupArgBuilder->argumentBuilder()->getFunctionOrMethod())),
                    previous: $e
                );
            }

            try {
                $argsSetupMethodExpression = Helper::compileArguments(
                    $objectCompiledEntry,
                    $containerVar,
                    $setupArgs,
                    $this->transformer,
                    $this->diContainerDefinitions,
                    $context,
                );
            } catch (DefinitionCompileExceptionInterface $e) {
                throw new DefinitionCompileException(
                    sprintf('Cannot compile arguments for %s.', CommonHelper::functionName($setupArgBuilder->argumentBuilder()->getFunctionOrMethod())),
                    previous: $e
                );
            }

            $methodName = $setupArgBuilder->argumentBuilder()->getFunctionOrMethod()->name;
            $serviceVar = $objectCompiledEntry->getScopeServiceVar();

            $serviceSetupStatement = SetupConfigureMethod::Mutable === $setupArgBuilder->setupType()
                ? sprintf('%s->%s%s', $serviceVar, $methodName, $argsSetupMethodExpression)
                : sprintf('%s = %s->%s%s', $serviceVar, $serviceVar, $methodName, $argsSetupMethodExpression);

            $objectCompiledEntry->addToStatements($serviceSetupStatement);
        }

        return $this->definition->isLazy()
            ? $this->generateLazyProxy($objectCompiledEntry, $objectCompiledEntry->getScopeServiceVar())
            : $objectCompiledEntry->setExpression($objectCompiledEntry->getScopeServiceVar());
    }

    public function getDiDefinition(): DiDefinitionAutowireInterface
    {
        return $this->definition;
    }

    /**
     * @param CompiledEntry $compiledEntry compiled object entry
     */
    private function generateLazyProxy(CompiledEntry $compiledEntry, string $returnExpression): CompiledEntry
    {
        $lazyInitializerStatements = '';

        foreach ($compiledEntry->getStatements() as $statement) {
            $lazyInitializerStatements .= sprintf('  %s;'.PHP_EOL, $statement);
        }

        if ('' !== $lazyInitializerStatements) {
            $lazyInitializerStatements .= PHP_EOL;
        }

        $lazyInitializerStatements .= sprintf('  return %s;', $returnExpression);

        $fullyQualifiedClassName = $compiledEntry->getReturnType();
        $expression = <<< EXPRESSION
new \\ReflectionClass({$fullyQualifiedClassName}::class)->newLazyProxy(function (): {$fullyQualifiedClassName} {
  {$lazyInitializerStatements}
})
EXPRESSION;

        return (new CompiledEntry(
            isSingleton: $compiledEntry->isSingleton(),
            returnType: $fullyQualifiedClassName,
        ))
            ->setExpression($expression)
        ;
    }
}
