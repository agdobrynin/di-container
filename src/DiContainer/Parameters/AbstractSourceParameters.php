<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Parameters;

use Iterator;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use Kaspi\DiContainer\Exception\ParameterException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use UnitEnum;

use function array_key_exists;
use function array_key_first;
use function array_key_last;
use function array_keys;
use function count;
use function implode;
use function is_array;
use function is_int;
use function is_numeric;
use function is_scalar;
use function is_string;
use function preg_match;
use function preg_replace_callback;
use function sprintf;
use function str_contains;

/**
 * @phpstan-import-type SourceParameterType from SourceParametersMutableInterface
 */
abstract class AbstractSourceParameters implements SourceParametersMutableInterface
{
    /**
     * @var array<non-empty-string, true>
     */
    protected array $nameCircularCallWatcher = [];

    public function reset(): void
    {
        foreach ($this->initializerParameters() as $parameter) {
            if ($parameter->isMutable) {
                unset($this->initializerParameters()[$parameter->name]);
            } else {
                $parameter->reset();
            }
        }
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->initializerParameters());
    }

    public function get(string $name): array|bool|float|int|string|UnitEnum|null
    {
        if (!$this->has($name)) {
            $message = 0 < count($this->nameCircularCallWatcher)
                ? sprintf('%s: getting the container parameter via the placeholder "{%s}".', $this->getExceptionPartMessage(), $name)
                : '';

            throw new ParameterNotFoundException($message, name: $name);
        }

        try {
            if (isset($this->nameCircularCallWatcher[$name])) {
                throw new ParameterCallCircularException(names: [...array_keys($this->nameCircularCallWatcher), $name]);
            }

            $this->nameCircularCallWatcher[$name] = true;
            $parameterItem = $this->initializerParameters()[$name];

            if ($parameterItem->src instanceof ParameterExceptionInterface
                || $parameterItem->src instanceof ParameterNotFoundExceptionInterface) {
                throw $parameterItem->src;
            }

            return $parameterItem->isResolved()
                ? $parameterItem->getResolved()
                : $parameterItem->setResolved($this->resolveValue($parameterItem->src))->getResolved();
        } finally {
            unset($this->nameCircularCallWatcher[$name]);
        }
    }

    public function set(string $name, mixed $value): void
    {
        if ($this->has($name)) {
            throw new ParameterException(
                sprintf('The container parameter "%s" is already defined.', $name)
            );
        }

        $this->initializerParameters()[$name] = new SourceParameterItem($name, $value, true);
    }

    public function add(iterable $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $this->set($name, $value);
        }
    }

    public function parameters(?callable $fallback = null): Iterator
    {
        foreach ($this->initializerParameters() as $parameter) {
            try {
                yield $parameter->name => $this->get($parameter->name);
            } catch (ParameterExceptionInterface|ParameterNotFoundExceptionInterface $e) {
                if (null === $fallback) {
                    throw $e;
                }

                yield $parameter->name => $fallback($parameter->name, $e);
            }
        }
    }

    public function resolveValue(mixed $value): array|bool|float|int|string|UnitEnum|null
    {
        if (is_string($value)) {
            return $this->resolveString($value);
        }

        if (is_array($value)) {
            $arrValue = [];

            foreach ($value as $k => $v) {
                if (!is_array($v) && !is_scalar($v) && null !== $v && !($v instanceof UnitEnum)) {
                    throw $this->unsupportedValueType($v, $value);
                }

                $rK = is_string($k) ? $this->resolveString($k) : $k;

                if (!is_int($rK) && !is_string($rK)) {
                    $suffix = null === array_key_last($this->nameCircularCallWatcher)
                        ? sprintf(' Raw value passed for resolution: %s', ExceptionValueFormatter::formatValue($value))
                        : '';

                    throw new ParameterException(
                        sprintf(
                            '%s: array key "%s" must resolve to an integer or a string, got %s.%s',
                            $this->getExceptionPartMessage(),
                            $k,
                            ExceptionValueFormatter::formatValue($rK),
                            $suffix
                        )
                    );
                }

                $arrValue[$rK] = $this->resolveValue($v);
            }

            return $arrValue; // @phpstan-ignore return.type
        }

        if (!is_scalar($value) && null !== $value && !($value instanceof UnitEnum)) {
            throw $this->unsupportedValueType($value, $value);
        }

        return $value;
    }

    /**
     * @param string $value parameter value
     *
     * @return SourceParameterType
     *
     * @throws ParameterNotFoundExceptionInterface
     * @throws ParameterExceptionInterface
     */
    protected function resolveString(string $value): array|bool|float|int|string|UnitEnum|null
    {
        if (!str_contains($value, '{')) {
            return $value;
        }

        if (1 === preg_match('/^{([^{\s]+)}$/', $value, $match)) {
            return $this->get($match[1]);
        }

        /**
         * @param list<non-empty-string> $match
         */
        $replaceCallback = function (array $match): string {
            if (!isset($match[1])) {
                return '{';
            }

            /**
             * @var non-empty-string $placeHolder
             * @var non-empty-string $paramName
             */
            [$placeHolder, $paramName] = $match;

            $partValue = $this->get($paramName);

            if (!is_numeric($partValue) && !is_string($partValue)) {
                throw new ParameterException(
                    sprintf(
                        '%s: cannot concatenate the value from parameter placeholder "%s" into a string, got %s. '
                        .'Each part must be a number or a string.',
                        $this->getExceptionPartMessage(),
                        $placeHolder,
                        ExceptionValueFormatter::formatValue($partValue),
                    )
                );
            }

            return (string) $partValue;
        };

        return (string) preg_replace_callback('/{([^{\s]+)}|{{/', $replaceCallback, $value);
    }

    protected function unsupportedValueType(mixed $value, mixed $srcValue): ParameterException
    {
        $resolvingName = array_key_last($this->nameCircularCallWatcher);

        if (null === $resolvingName) {
            if (!is_array($srcValue)) {
                return new ParameterException(
                    sprintf(
                        'Unsupported container parameter type: expected scalar, enum, or null, got %s.',
                        ExceptionValueFormatter::formatValue($srcValue)
                    )
                );
            }

            return new ParameterException(
                sprintf(
                    'The array contains an unsupported value: %s. '
                    .'It must contain scalar, enum, or null values, got %s.',
                    ExceptionValueFormatter::formatValue($value),
                    ExceptionValueFormatter::formatValue($srcValue)
                )
            );
        }

        return new ParameterException(
            sprintf(
                '%s: unsupported value type. Expected scalar, an enum, or null, got %s.',
                $this->getExceptionPartMessage(),
                ExceptionValueFormatter::formatValue($value),
            )
        );
    }

    protected function getExceptionPartMessage(): string
    {
        if (1 < count($this->nameCircularCallWatcher)) {
            return sprintf('Failed to resolve container parameters "%s"', implode('" -> "', array_keys($this->nameCircularCallWatcher)));
        }

        $paramName = array_key_first($this->nameCircularCallWatcher);

        return is_string($paramName)
            ? sprintf('Failed to resolve container parameter "%s"', $paramName)
            : 'Failed to resolve value from container parameters';
    }

    /**
     * @return array<non-empty-string, SourceParameterItem>
     */
    abstract protected function &initializerParameters(): array;
}
