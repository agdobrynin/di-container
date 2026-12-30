<?php

declare(strict_types=1);

namespace Tests\Tag\Fixtures;

use Psr\Container\ContainerInterface;

final class Foo
{
    public static function getPriority(string $tag, array $metadata): int|string|null
    {
        if (isset($metadata['int'])) {
            return 1;
        }

        if (isset($metadata['str'])) {
            return 'group:001';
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
