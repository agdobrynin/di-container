<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Attributes;

use Attribute;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\Exception\AutowireAttributeException;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface;

use function trim;

/**
 * @phpstan-import-type TagOptions from DiDefinitionTagArgumentInterface
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Tag
{
    /**
     * Tag's metadata.
     *
     * @var TagOptions
     */
    public readonly array $options;

    /**
     * @param non-empty-string                                                                    $name    tag name
     * @param array<non-empty-string, null|array<non-empty-string, null|scalar>|Parameter|scalar> $options tag's metadata
     */
    public function __construct(
        public readonly string $name,
        array $options = [],
        public readonly int|string|null $priority = null,
        public readonly ?string $priorityMethod = null
    ) {
        if ('' === trim($name)) {
            throw new AutowireAttributeException('The $name parameter must be a non-empty string.');
        }

        if ([] === $options) {
            $this->options = [];
        } else {
            $tmpOptions = [];

            foreach ($options as $optionName => $option) {
                $tmpOptions[$optionName] = $option instanceof Parameter
                    ? new DiDefinitionParameter($option->name)
                    : $option;
            }

            $this->options = $tmpOptions;
        }
    }
}
