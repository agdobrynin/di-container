<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Throwable;

use function rtrim;
use function sprintf;
use function trim;

final class ParameterNotFoundException extends NotFoundException implements ParameterNotFoundExceptionInterface
{
    /**
     * @param string $name parameter name
     */
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null, string $name = '')
    {
        if ('' !== $name) {
            $notFoundMessage = sprintf('Parameter name "%s" was not found.', $name);

            $message = '' !== trim($message)
                ? rtrim($message, '.').'. '.$notFoundMessage
                : $notFoundMessage;
        }

        parent::__construct($message, $code, $previous);
    }
}
