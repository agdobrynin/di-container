<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Interfaces;

use Iterator;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;
use UnitEnum;

/**
 * @phpstan-type ArraySourceParameterType array<array-key, null|scalar|UnitEnum|array<array-key, null|scalar|UnitEnum>>
 * @phpstan-type SourceParameterType null|scalar|UnitEnum|ArraySourceParameterType
 */
interface SourceParametersMutableInterface extends ResetInterface
{
    /**
     * @param non-empty-string $name
     */
    public function has(string $name): bool;

    /**
     * @param non-empty-string $name
     *
     * @return SourceParameterType
     *
     * @throws ParameterExceptionInterface|ParameterNotFoundExceptionInterface
     */
    public function get(string $name): array|bool|float|int|string|UnitEnum|null;

    /**
     * @param non-empty-string $name
     *
     * @throws ParameterExceptionInterface
     */
    public function set(string $name, mixed $value): void;

    /**
     * @param iterable<non-empty-string, mixed> $parameters
     *
     * @throws ParameterExceptionInterface
     */
    public function add(iterable $parameters): void;

    /**
     * @param null|callable(string $parameterName, Throwable $e): mixed $fallback
     *
     * @return Iterator<non-empty-string, ($fallback is null ? SourceParameterType : mixed|SourceParameterType)>
     *
     * @throws ParameterExceptionInterface|ParameterNotFoundExceptionInterface
     */
    public function parameters(?callable $fallback = null): Iterator;

    /**
     * @return ($value is array ? ArraySourceParameterType : SourceParameterType)
     *
     * @throws ParameterNotFoundExceptionInterface
     * @throws ParameterExceptionInterface
     */
    public function resolveValue(mixed $value): array|bool|float|int|string|UnitEnum|null;
}
