<?php

declare(strict_types=1);

namespace Tests\Tag\DefaultPriorityMethod\Fixtures;

use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Tag;
use Psr\Container\ContainerInterface;
use stdClass;

#[Autowire(
    tags: [
        // ✅
        new Tag('bar'),
        // ❌
        new Tag('bar1', options: ['foo' => 'bar1', 'foo2' => new stdClass()]),
        // ❌
        new Tag('bar2', options: ['foo' => '{bar}']),
        // ✅
        new Tag('bar3', options: ['foo' => '{bar}']),
    ]
)]
final class BarPriorityDefaultMethod
{
    public static function getPriorityDefault(string $tag, array $metadata): int|string|null
    {
        if (isset($metadata['foo']['int'])) {
            return 1;
        }

        if (isset($metadata['foo']['str'])) {
            return 'group:001';
        }

        return null;
    }

    public static function getPriorityDefaultUnexpectedVal(string $tag, array $metadata): mixed
    {
        return $metadata['foo'] ?? (object) [];
    }

    public static function getPriorityDefaultWithArgumentError(ContainerInterface $container): string
    {
        return $container->get('service_id');
    }

    public static function getPriorityDefaultWithInternalError(mixed $val): string
    {
        return $val::class;
    }
}
