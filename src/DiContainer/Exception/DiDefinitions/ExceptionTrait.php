<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception\DiDefinitions;

use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use UnexpectedValueException;

use function lcfirst;
use function rtrim;

trait ExceptionTrait
{
    private static function causedByMessage(ParameterExceptionInterface|ParameterNotFoundExceptionInterface|UnexpectedValueException $e): string
    {
        if ($e instanceof ParameterNotFoundExceptionInterface) {
            return 'a container parameter was not found';
        }

        if ($e instanceof ParameterExceptionInterface) {
            return 'an error occurred while resolving a container parameter';
        }

        return lcfirst(rtrim($e->getMessage(), '.'));
    }
}
