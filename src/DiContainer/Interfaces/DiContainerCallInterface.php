<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Interfaces;

use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @phpstan-type NotParsedCallable array{0: object|non-empty-string, 1:non-empty-string}|class-string|callable|callable-string|non-empty-string
 * @phpstan-type ParsedCallable array{0: object|non-empty-string, 1:non-empty-string}|callable|callable-string
 */
interface DiContainerCallInterface
{
    /**
     * @param NotParsedCallable|ParsedCallable $definition
     * @param DiDefinitionInterface|mixed      ...$argument
     *
     * @throws ContainerExceptionInterface
     * @throws DiDefinitionExceptionInterface
     * @throws NotFoundExceptionInterface
     *
     * @deprecated since kaspi/di-container v4.8.x, use `\Kaspi\DiContainer\Interfaces\DiContainerCallInterface::invoke()` method. This method will be removed in the next major release.
     */
    public function call(array|callable|string $definition, mixed ...$argument): mixed;

    /**
     * Invoking the container definition.
     *
     * @param array{0: class-string, 1: non-empty-string}|callable|callable-string|class-string $definition
     * @param array<non-empty-string|non-negative-int, mixed>                                   $arguments
     *
     * @throws ContainerExceptionInterface
     * @throws DiDefinitionExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function invoke(array|callable|string $definition, array $arguments = []): mixed;
}
