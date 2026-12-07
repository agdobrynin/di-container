<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DTO;

/**
 * @internal
 */
final class TaggedAsItem
{
    /**
     * @param non-empty-string|non-negative-int $collectionKey
     * @param non-empty-string                  $containerIdentifier
     */
    public function __construct(
        public readonly int|string|null $priority,
        public readonly int|string $collectionKey,
        public readonly string $containerIdentifier,
    ) {}
}
