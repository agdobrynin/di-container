<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Kaspi\DiContainer\Interfaces\Exceptions\ResetterExceptionInterface;

use function sprintf;

final class ResetterException extends ContainerException implements ResetterExceptionInterface
{
    public static function invalidId(int|string $id, mixed $resetter): self
    {
        return new self(
            sprintf(
                'Cannot set up resetters. The resetter identifier must be a non-empty string, %s given for resetter value: %s.',
                ExceptionValueFormatter::formatValue($id, false, skipEscapeChar: ['\\']),
                ExceptionValueFormatter::formatValue($resetter),
            )
        );
    }

    public static function invalidResetter(string $id, mixed $resetter): self
    {
        return new self(
            sprintf(
                'Cannot set up resetters. The resetter must be a "callable(object $object): void" or a non-empty string, %s given. '
                .'The resetter is defined with identifier %s.',
                ExceptionValueFormatter::formatValue($resetter),
                ExceptionValueFormatter::formatStr($id, skipEscapeChar: ['\\']),
            )
        );
    }

    public static function invalidGetObject(string $id, mixed $object): self
    {
        return new self(
            sprintf(
                'The entry retrieved from the container via identifier %s must be an object, got %s.',
                ExceptionValueFormatter::formatStr($id, skipEscapeChar: ['\\']),
                ExceptionValueFormatter::formatValue($object),
            )
        );
    }

    public static function unknownResetter(string $id, object $object, callable|string $resetter): self
    {
        return new self(
            sprintf(
                'The resetter must be a "callable(object $object): void" or an existing public method on %s, '
                .'got %s for container identifier %s.',
                ExceptionValueFormatter::formatValue($object, maxDepth: 1, maxItems: 3),
                ExceptionValueFormatter::formatValue($resetter),
                ExceptionValueFormatter::formatStr($id, skipEscapeChar: ['\\']),
            )
        );
    }
}
