<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Tags;

use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;

/**
 * @internal
 */
final class TagMetadataResolver
{
    public function __construct(
        public readonly SourceParametersMutableInterface $parameters,
        public readonly ?string $priorityDefaultMethod,
    ) {}
}
