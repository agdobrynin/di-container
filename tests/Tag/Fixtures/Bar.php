<?php

declare(strict_types=1);

namespace Tests\Tag\Fixtures;

use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Tag;
use Psr\Container\ContainerInterface;
use stdClass;

#[Autowire(
    tags: [
        // ✅
        new Tag('bar01', priorityMethod: 'getPriority'),
        // ✅
        new Tag('bar02', priorityMethod: '{part_name}'),
        // ✅
        new Tag('bar03', priorityMethod: 'getPriority'),
        // ❌
        new Tag('bar1', options: [new stdClass()], priorityMethod: 'getPriority'),
        // ❌
        new Tag('bar2', options: ['v' => '{param1}'], priorityMethod: 'getPriority'),
        // ❌
        new Tag('bar3', options: ['v' => '{param_not_defined}'], priorityMethod: 'getPriority'),
        // ❌
        new Tag('bar4', priorityMethod: '{priority_method}'),
        // ❌
        new Tag('bar5', priorityMethod: '{priority_method}'),
        // ❌
        new Tag('bar6', options: ['typeVal' => true], priorityMethod: 'getPriorityUnexpectedVal'),
        // ❌
        new Tag('bar7', options: ['typeVal' => [1, 2, 3]], priorityMethod: 'getPriorityUnexpectedVal'),
        // ❌
        new Tag('bar8', options: ['typeVal' => ''], priorityMethod: 'getPriorityUnexpectedVal'),
        // ❌
        new Tag('bar9', priorityMethod: 'getPriorityUnexpectedVal'),
        // ❌
        new Tag('bar10', priorityMethod: 'getPriorityWithArgumentError'),
        // ❌
        new Tag('bar11', priorityMethod: 'getPriorityWithInternalError'),
        // ❌
        new Tag('bar12', priorityMethod: 'undefinedMethod'),
    ]
)]
final class Bar
{
    public static function getPriority(string $tag): int|string|null
    {
        if ('bar01' === $tag) {
            return 1;
        }

        if ('bar02' === $tag) {
            return 'group:002';
        }

        return null;
    }

    public function getPriorityNonStatic(): int
    {
        return 1;
    }

    public static function getPriorityUnexpectedVal(string $tag, array $metadata): mixed
    {
        return $metadata['typeVal'] ?? (object) [];
    }

    public static function getPriorityWithArgumentError(ContainerInterface $container): string
    {
        return $container->get('service_id');
    }

    public static function getPriorityWithInternalError(mixed $val): string
    {
        return $val::class;
    }

    private static function getPriorityStaticProtected(): int
    {
        return 1;
    }
}
