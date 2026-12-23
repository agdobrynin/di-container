<?php

declare(strict_types=1);

namespace Tests\SourceParameters;

use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ParameterCallCircularException::class)]
class ExceptionTest extends TestCase
{
    #[TestWith([
        '', ['foo', 'bar', 'foo'],
        'Circular reference detected while resolving container parameters: "foo" -> "bar" -> "foo".',
    ])]
    #[TestWith([
        'Lorem ipsum', ['foo', 'bar', 'foo'],
        'Lorem ipsum. Circular reference detected while resolving container parameters: "foo" -> "bar" -> "foo".',
    ])]
    #[TestWith([
        'Lorem ipsum.', ['foo', 'bar', 'foo'],
        'Lorem ipsum. Circular reference detected while resolving container parameters: "foo" -> "bar" -> "foo".',
    ])]
    public function testExceptionWithAdditionalMessage(string $message, array $names, string $expectMessage): void
    {
        $e = new ParameterCallCircularException($message, names: $names);

        self::assertEquals($expectMessage, $e->getMessage());
    }
}
