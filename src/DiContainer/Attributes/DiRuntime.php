<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Attributes;

use Attribute;
use Kaspi\DiContainer\Traits\ResetterTrait;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final class DiRuntime
{
    use ResetterTrait;

    /**
     * @param class-string|string                                   $containerIdentifier container identifier or FQCN
     * @param null|list<Tag>|Tag                                    $tags                tags bound to the current `DiRuntime` attribute
     * @param callable(object $object): void|false|non-empty-string $resetter            provides a reset mechanism for an object obtained via the container's `get()` method
     * @param null|class-string                                     $classDefinition     a parameter that further specifies the FQCN in cases where `$containerIdentifier` is not an FQCN
     */
    public function __construct(
        public readonly string $containerIdentifier = '',
        public readonly ?string $message = null,
        public readonly array|Tag|null $tags = null,
        callable|false|string $resetter = false,
        public readonly ?string $classDefinition = null,
    ) {
        $this->resetter = $resetter;
    }
}
