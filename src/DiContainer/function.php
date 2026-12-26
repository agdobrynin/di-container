<?php

declare(strict_types=1);

namespace Kaspi\DiContainer;

use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionCallable;
use Kaspi\DiContainer\DiDefinition\DiDefinitionFactory;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure;
use Kaspi\DiContainer\DiDefinition\DiDefinitionRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionValue;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionNoArgumentsInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionResetterSetterInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionSetupAutowireInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;

use function function_exists;

if (!function_exists('Kaspi\DiContainer\diAutowire')) { // @codeCoverageIgnore
    /**
     * @param class-string $definition Fully Qualified Class Name
     * @param bool         $isLazy     Lazy object for PHP 8.4 and later
     */
    function diAutowire(string $definition, ?bool $isSingleton = null, bool $isLazy = false): DiDefinitionResetterSetterInterface&DiDefinitionSetupAutowireInterface&DiDefinitionTagArgumentInterface
    {
        return new DiDefinitionAutowire($definition, $isSingleton, $isLazy);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diFactory')) { // @codeCoverageIgnore
    /**
     * @param array{0: class-string|non-empty-string, 1: non-empty-string}|class-string|non-empty-string $definition
     */
    function diFactory(array|string $definition, ?bool $isSingleton = null): DiDefinitionArgumentsInterface
    {
        return new DiDefinitionFactory($definition, $isSingleton);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diCallable')) { // @codeCoverageIgnore
    function diCallable(callable $definition, ?bool $isSingleton = null): DiDefinitionArgumentsInterface&DiDefinitionTagArgumentInterface
    {
        return new DiDefinitionCallable($definition, $isSingleton);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diProxyClosure')) { // @codeCoverageIgnore
    /**
     * @param class-string $containerIdentifier Fully Qualified Class Name
     */
    function diProxyClosure(string $containerIdentifier, ?bool $isSingleton = null): DiDefinitionTagArgumentInterface
    {
        return new DiDefinitionProxyClosure($containerIdentifier, $isSingleton);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diGet')) { // @codeCoverageIgnore
    /**
     * @param non-empty-string $containerIdentifier
     */
    function diGet(string $containerIdentifier): DiDefinitionNoArgumentsInterface
    {
        return new DiDefinitionGet($containerIdentifier);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diValue')) { // @codeCoverageIgnore
    function diValue(mixed $value): DiDefinitionTagArgumentInterface
    {
        return new DiDefinitionValue($value);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diTaggedAs')) { // @codeCoverageIgnore
    /**
     * @param non-empty-string              $tag
     * @param null|non-empty-string         $priorityDefaultMethod priority from class::method()
     * @param null|non-empty-string         $key                   identifier of tagged definition from tag options (meta-data)
     * @param null|non-empty-string         $keyDefaultMethod      if $key not found in tag options - try get it from class::method()
     * @param list<non-empty-string>|string $containerIdExclude    exclude container identifiers from collection
     * @param bool                          $selfExclude           exclude the php calling class from the collection
     */
    function diTaggedAs(string $tag, bool $isLazy = true, ?string $priorityDefaultMethod = null, bool $useKeys = true, ?string $key = null, ?string $keyDefaultMethod = null, array|string $containerIdExclude = '', bool $selfExclude = true): DiDefinitionNoArgumentsInterface
    {
        return new DiDefinitionTaggedAs($tag, $isLazy, $priorityDefaultMethod, $useKeys, $key, $keyDefaultMethod, $containerIdExclude, $selfExclude);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diParameter')) { // @codeCoverageIgnore
    function diParameter(string $name = ''): DiDefinitionNoArgumentsInterface
    {
        return new DiDefinitionParameter($name);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diParameterRuntime')) { // @codeCoverageIgnore
    function diParameterRuntime(string $name = '', ?string $message = null): DiDefinitionNoArgumentsInterface
    {
        return new DiDefinitionParameterRuntime($name, $message);
    }
} // @codeCoverageIgnore

if (!function_exists('Kaspi\DiContainer\diRuntime')) { // @codeCoverageIgnore
    /**
     * @param class-string|non-empty-string $containerIdentifierOrClass
     * @param null|class-string             $classDefinition
     */
    function diRuntime(string $containerIdentifierOrClass, ?string $message = null, ?string $classDefinition = null): DiDefinitionResetterSetterInterface&DiDefinitionTagArgumentInterface
    {
        return new DiDefinitionRuntime($containerIdentifierOrClass, $message, $classDefinition);
    }
} // @codeCoverageIgnore
