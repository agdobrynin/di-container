<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Kaspi\DiContainer\Interfaces\Exceptions\ContainerIdentifierAlreadyRegisteredExceptionInterface;
use Throwable;

use function sprintf;

class ContainerIdentifierAlreadyRegisteredException extends ContainerException implements ContainerIdentifierAlreadyRegisteredExceptionInterface
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null, string $id = '')
    {
        if ('' !== $id) {
            $messageWithId = sprintf(
                'The container identifier %s is already registered in the source.',
                ExceptionValueFormatter::formatStr($id, skipEscapeChar: ['\\']),
            );

            $message = '' !== $message ? $messageWithId.' '.$message : $messageWithId;
        }

        parent::__construct($message, $code, $previous);
    }
}
