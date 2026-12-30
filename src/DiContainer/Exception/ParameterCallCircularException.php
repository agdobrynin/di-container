<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Throwable;

use function implode;
use function rtrim;
use function sprintf;
use function trim;

final class ParameterCallCircularException extends ContainerException implements ParameterExceptionInterface
{
    /**
     * @param string[] $names parameter names in circular call
     */
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null, array $names = [])
    {
        if ([] !== $names) {
            $circularMessage = sprintf('Circular reference detected while resolving container parameters: "%s".', implode('" -> "', $names));

            $message = '' !== trim($message)
                ? rtrim($message, '.').'. '.$circularMessage
                : $circularMessage;
        }

        parent::__construct($message, $code, $previous);
    }
}
