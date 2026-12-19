<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Tags;

use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;

/**
 * @internal
 *
 * @phpstan-import-type ArraySourceParameterType from SourceParametersMutableInterface
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 */
final class TagMetadataResolver
{
    /**
     * @param null|non-empty-string $priorityDefaultMethod valid string for method name
     * @param non-empty-string      $entryId               entry container identifier
     */
    public function __construct(
        public readonly SourceParametersMutableInterface $parameters,
        public readonly ?string $priorityDefaultMethod,
        public readonly string $entryId,
    ) {}
}
