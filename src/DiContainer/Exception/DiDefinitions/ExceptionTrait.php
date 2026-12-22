<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use UnexpectedValueException;

use function get_debug_type;
use function is_string;
use function lcfirst;
use function rtrim;

trait ExceptionTrait
{
    public static function gotType(mixed $value): string
    {
        return match (true) {
            !is_string($value) => '"'.get_debug_type($value).'"',
            '' === $value => 'an empty string',
            default => 'a whitespace string',
        };
    }

    private static function causedByMessage(ParameterExceptionInterface|ParameterNotFoundExceptionInterface|string|UnexpectedValueException $e): string
    {
        if ($e instanceof ParameterNotFoundExceptionInterface) {
            return 'a container parameter was not found';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'an error occurred while resolving a container parameter';
        }

        if ($e instanceof UnexpectedValueException) {
            return lcfirst(rtrim($e->getMessage(), '.'));
        }

        return lcfirst(rtrim($e, '.'));
    }
}
