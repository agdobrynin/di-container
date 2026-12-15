<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Tags;

use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;

use const Kaspi\DiContainer\TAG_PRIORITY;
use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

/**
 * @internal
 *
 * @phpstan-import-type ArraySourceParameterType from SourceParametersMutableInterface
 */
final class TagMetadataResolver
{
    public function __construct(
        public readonly SourceParametersMutableInterface $parameters,
        public readonly ?string $priorityDefaultMethod,
    ) {}

    /**
     * @param non-empty-string $tag
     *
     * @return ArraySourceParameterType
     *
     * @throws ParameterExceptionInterface
     * @throws ParameterNotFoundExceptionInterface
     */
    public function resolveMetadata(DiTaggedDefinitionInterface $definition, string $tag): array
    {
        $metadata = $definition->getTag($tag);

        if ([] === $metadata || null === $metadata) {
            return [];
        }

        unset($metadata[TAG_PRIORITY], $metadata[TAG_PRIORITY_METHOD]);

        return $this->parameters->resolveValue($metadata);
    }
}
