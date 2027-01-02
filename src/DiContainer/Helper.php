<?php

declare(strict_types=1);

namespace Kaspi\DiContainer;

use Kaspi\DiContainer\Exception\AutowireParameterTypeException;
use Kaspi\DiContainer\Exception\ContainerIdentifierException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionIdentifierInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ContainerIdentifierExceptionInterface;
use Psr\Container\ContainerInterface;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

use function count;
use function is_string;
use function preg_match;
use function sprintf;

final class Helper
{
    /**
     * @return class-string
     *
     * @throws AutowireParameterTypeException|NotFoundException
     */
    public static function getParameterTypeHint(ReflectionParameter $parameter, ContainerInterface $container): string
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            if (!$container->has($type->getName())) {
                throw new NotFoundException(
                    sprintf('Class %s has been excluded from the container via configuration.', $type->getName()),
                    id: $type->getName()
                );
            }

            return $type->getName(); // @phpstan-ignore-line
        }

        if ($type instanceof ReflectionUnionType) {
            /** @var list<class-string> $types */
            $types = [];
            foreach ($type->getTypes() as $t) {
                /**
                 * @phpstan-var ReflectionNamedType $t
                 * @phpstan-var class-string $name
                 */
                $name = $t->getName();

                if (!$t->isBuiltin() && $container->has($name)) {
                    $types[] = $name;
                }
            }

            return 1 === count($types)
                ? $types[0]
                : throw new AutowireParameterTypeException(sprintf('Cannot automatically resolve dependency in %s. Please specify the %s.', self::functionName($parameter->getDeclaringFunction()), $parameter));
        }

        throw new AutowireParameterTypeException(
            sprintf('Cannot automatically resolve dependency in %s. Please specify the %s.', self::functionName($parameter->getDeclaringFunction()), $parameter)
        );
    }

    public static function functionName(ReflectionFunctionAbstract $fn): string
    {
        $fnName = $fn->isClosure() && false !== $fn->getFileName() && false !== $fn->getStartLine()
            ? sprintf('%s{closure:%s:%d}()', $fn->inNamespace() ? $fn->getNamespaceName().'::' : '', $fn->getFileName(), $fn->getStartLine())
            : $fn->getName().'()';

        return $fn instanceof ReflectionMethod
            ? $fn->getDeclaringClass()->getName().'::'.$fnName
            : $fnName;
    }

    /**
     * @phpstan-return non-empty-string
     *
     * @throws ContainerIdentifierExceptionInterface
     */
    public static function getContainerIdentifier(mixed $identifier, mixed $definition): string
    {
        if (is_string($identifier) && '' !== $identifier) {
            return $identifier;
        }

        if ($definition instanceof DiDefinitionIdentifierInterface
            && '' !== ($definitionId = $definition->getIdentifier())) {
            return $definitionId;
        }

        throw new ContainerIdentifierException(
            sprintf(
                'Definition identifier must be a non-empty string. '
                .'Trying to get container identifier from %s for definition: %s.',
                ExceptionValueFormatter::formatValue($identifier),
                ExceptionValueFormatter::formatValue($definition)
            )
        );
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    public static function isValidMethodName(mixed $value): bool
    {
        return is_string($value) && 1 === preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/D', $value);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    public static function isValidClassName(mixed $value): bool
    {
        return is_string($value)
            && 1 === preg_match('/^\\\?[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*(?:\\\[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)*$/D', $value);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    public static function isValidClassMethodNames(mixed $value): bool
    {
        return is_string($value)
            && 1 === preg_match('/^\\\?[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*(?:\\\[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)*::[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/D', $value);
    }
}
