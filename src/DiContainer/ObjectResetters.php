<?php

declare(strict_types=1);

namespace Kaspi\DiContainer;

use Kaspi\DiContainer\Exception\ResetterException;
use Kaspi\DiContainer\Interfaces\Exceptions\ResetterExceptionInterface;
use Kaspi\DiContainer\Interfaces\ObjectResettersInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;

use function is_callable;
use function is_object;
use function is_string;

final class ObjectResetters implements ObjectResettersInterface
{
    /**
     * The iterator key provides the container identifier,
     *  which is used to retrieve a PHP object from the container
     *  using the `\Psr\Container\ContainerInterface::get()` method.
     *
     * @var array<non-empty-string, callable(object): void|non-empty-string>
     */
    private array $resetters = [];

    public function __construct(private readonly ContainerInterface $container) {}

    public function setup(iterable $resetters): void
    {
        $this->resetters = [];

        foreach ($resetters as $id => $resetter) {
            if (!is_string($id) || '' === $id) {
                throw ResetterException::invalidId($id, $resetter);
            }

            if (!is_callable($resetter) && !is_string($resetter)) {
                throw ResetterException::invalidResetter($id, $resetter);
            }

            $this->resetters[$id] = $resetter;
        }
    }

    public function resetters(): iterable
    {
        yield from $this->resetters;
    }

    public function reset(): void
    {
        foreach ($this->resetters as $id => $resetter) {
            $this->resetService($id, $resetter);
        }
    }

    /**
     * @param non-empty-string          $id
     * @param callable|non-empty-string $resetter
     *
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws ResetterExceptionInterface
     */
    private function resetService(string $id, callable|string $resetter): void
    {
        $object = $this->container->get($id);

        if (!is_object($object)) {
            throw ResetterException::invalidGetObject($id, $object);
        }

        if (is_string($resetter) && is_callable($callable = [$object, $resetter])) {
            ($callable)();

            return;
        }

        if (is_callable($resetter)) {
            ($resetter)($object);

            return;
        }

        throw ResetterException::unknownResetter($id, $object, $resetter);
    }
}
