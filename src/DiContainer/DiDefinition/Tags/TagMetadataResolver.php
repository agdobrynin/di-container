<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Tags;

use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;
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

    /**
     * @param non-empty-string $tag
     *
     * @return ArraySourceParameterType
     *
     * @throws ParameterExceptionInterface
     * @throws ParameterNotFoundExceptionInterface
     */
    public function resolveMetadataForMethod(DiTaggedDefinitionInterface $definition, string $tag): array
    {
        $metadata = self::metadataForMethod($definition, $tag);

        return $this->parameters->resolveValue($metadata);
    }

    /**
     * @param non-empty-string $tag
     *
     * @return TagOptions
     */
    public static function metadataForMethod(DiTaggedDefinitionInterface $definition, string $tag): array
    {
        $metadata = $definition->getTag($tag);

        if (null === $metadata) {
            return [];
        }

        unset($metadata[TAG_PRIORITY], $metadata[TAG_PRIORITY_METHOD]);

        return $metadata;
    }
}
