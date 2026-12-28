<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Attributes;

use Attribute;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface;
use UnitEnum;

/**
 * @phpstan-import-type DiDefinitionType from DiDefinitionArgumentsInterface
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final class InjectByCallable
{
    /**
     * @var callable
     */
    private $callable;

    /**
     * @param array<non-empty-string|non-negative-int, DiDefinitionType|scalar|scalar[]|UnitEnum> $arguments arguments for callable type
     */
    public function __construct(
        callable $callable,
        public readonly array $arguments = [],
    ) {
        $this->callable = $callable;
    }

    public function getCallable(): callable
    {
        return $this->callable;
    }
}
