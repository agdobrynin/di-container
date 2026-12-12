<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Interfaces\DiDefinition;

use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use UnitEnum;

/**
 * @phpstan-type TagOption null|scalar|UnitEnum|array<array-key, null|scalar|UnitEnum>
 * @phpstan-type TagOptions array<non-empty-string, TagOption>
 */
interface DiDefinitionTagArgumentInterface
{
    /**
     * Bind tag for services with metadata.
     *
     * @param non-empty-string $name    tag name
     * @param TagOptions       $options tag's metadata
     *
     * @return $this
     *
     * @throws DiDefinitionExceptionInterface
     */
    public function bindTag(string $name, array $options = [], int|string|null $priority = null): static;
}
