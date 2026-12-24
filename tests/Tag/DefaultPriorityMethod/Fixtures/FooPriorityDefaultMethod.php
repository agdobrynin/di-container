<?php

declare(strict_types=1);

namespace Tests\Tag\DefaultPriorityMethod\Fixtures;

use Psr\Container\ContainerInterface;

final class FooPriorityDefaultMethod
{
    public static function getPriorityDefault(string $tag, array $metadata): int|string|null
    {
        if (isset($metadata['int'])) {
            return 1;
        }

        if (isset($metadata['str'])) {
            return 'group:001';
        }

        return null;
    }

    public static function getPriorityDefaultUnexpectedVal(string $tag, array $metadata): mixed
    {
        return $metadata['typeVal'] ?? (object) [];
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
