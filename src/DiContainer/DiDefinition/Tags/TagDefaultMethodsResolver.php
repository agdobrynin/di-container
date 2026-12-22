<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\DiDefinition\Tags;

use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException as ExTaggedAs;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use UnexpectedValueException;

use function is_string;
use function sprintf;
use function trim;

/**
 * @internal
 */
final class TagDefaultMethodsResolver
{
    /**
     * @var false|non-empty-string
     */
    private false|string $resolvedKeyDefaultMethod;

    /**
     * @var false|non-empty-string
     */
    private false|string $resolvedPriorityDefaultMethod;

    public function __construct(
        private readonly string $tag,
        private readonly ?string $priorityDefaultMethod,
        private readonly ?string $keyDefaultMethod,
    ) {}

    /**
     * @return false|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    public function getPriorityDefaultMethod(SourceParametersMutableInterface $parameters): false|string
    {
        if (isset($this->resolvedPriorityDefaultMethod)) {
            return $this->resolvedPriorityDefaultMethod;
        }

        if (null === $this->priorityDefaultMethod) {
            return $this->resolvedPriorityDefaultMethod = false;
        }

        try {
            return $this->resolvedPriorityDefaultMethod = $this->resolveMethod($parameters, $this->priorityDefaultMethod, '$priorityDefaultMethod');
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
            throw ExTaggedAs::resolvePlaceholderPriorityDefaultMethod(
                $this->tag,
                $this->priorityDefaultMethod,
                $e,
            );
        }
    }

    /**
     * @return false|non-empty-string
     *
     * @throws DiDefinitionExceptionInterface
     */
    public function getKeyDefaultMethod(SourceParametersMutableInterface $parameters): false|string
    {
        if (isset($this->resolvedKeyDefaultMethod)) {
            return $this->resolvedKeyDefaultMethod;
        }

        if (null === $this->keyDefaultMethod) {
            return $this->resolvedKeyDefaultMethod = false;
        }

        try {
            return $this->resolvedKeyDefaultMethod = $this->resolveMethod($parameters, $this->keyDefaultMethod, '$keyDefaultMethod');
        } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e) {
            throw ExTaggedAs::resolvePlaceholderKeyDefaultMethod(
                $this->tag,
                $this->keyDefaultMethod,
                $e,
            );
        }
    }

    /**
     * @return false|non-empty-string
     *
     * @throws ParameterExceptionInterface
     * @throws ParameterNotFoundExceptionInterface
     * @throws UnexpectedValueException
     */
    private function resolveMethod(SourceParametersMutableInterface $parameters, ?string $placeholder, string $paramName): false|string
    {
        if (null === $placeholder) {
            return false;
        }

        $resolvedMethod = $parameters->resolveValue($placeholder);

        if (!is_string($resolvedMethod) || '' === trim($resolvedMethod)) {
            throw new UnexpectedValueException(
                sprintf(
                    'The %s parameter must be a non-empty, non-whitespace string, got %s.',
                    $paramName,
                    ExTaggedAs::gotType($resolvedMethod)
                )
            );
        }

        return $resolvedMethod;
    }
}
