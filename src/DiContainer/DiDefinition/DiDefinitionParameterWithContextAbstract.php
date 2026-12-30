<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition;

use Kaspi\DiContainer\Exception\DiDefinitionException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;

use function is_string;
use function sprintf;

abstract class DiDefinitionParameterWithContextAbstract
{
    protected ?string $context = null;

    public function setContext(?string $context): static
    {
        $this->context = $context;

        return $this;
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    public function reset(): void
    {
        $this->context = null;
    }

    abstract public function getDefinition(): string;

    /**
     * @return non-empty-string
     *
     * @throws DiDefinitionException
     */
    protected function nameWithContext(mixed $context): string
    {
        if ('' !== $this->getDefinition()) {
            return $this->getDefinition();
        }

        if (is_string($this->context) && '' !== $this->context) {
            return $this->context;
        }

        if (is_string($context) && '' !== $context) {
            return $context;
        }

        throw new DiDefinitionException(
            sprintf(
                'The parameter name must be a non-empty string. '
                .'It may be set via the $context argument in %s::resolve() or %s::setContext(), '
                .'got %s for $context.',
                DiDefinitionParameter::class,
                DiDefinitionParameter::class,
                ExceptionValueFormatter::formatValue($context),
            )
        );
    }
}
