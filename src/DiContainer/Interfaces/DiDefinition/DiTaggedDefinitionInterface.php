<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Interfaces\DiDefinition;

use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;

/**
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 *
 * @phpstan-type Tags array<non-empty-string, TagOptions>
 */
interface DiTaggedDefinitionInterface
{
    public const TAG_PRIORITY_KEY = 'priority';

    /**
     * Get bound tags with options.
     *
     * @return Tags
     */
    public function getTags(): array;

    /**
     * Get tag options.
     *
     * @param non-empty-string $name
     *
     * @return null|TagOptions
     */
    public function getTag(string $name): ?array;

    /**
     * Has tag.
     *
     * @param non-empty-string $name
     */
    public function hasTag(string $name): bool;

    /**
     * Get priority for tag.
     *
     * @param non-empty-string $name
     *
     * @return null|int|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    public function getTagPriority(string $name, mixed $context = null): int|string|null;
}
