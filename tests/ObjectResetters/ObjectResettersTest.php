<?php

declare(strict_types=1);

namespace Tests\ObjectResetters;

use Closure;
use Generator;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\ResetterException;
use Kaspi\DiContainer\Interfaces\Exceptions\ResetterExceptionInterface;
use Kaspi\DiContainer\ObjectResetters;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;

use function spl_object_id;

/**
 * @internal
 */
#[CoversClass(ObjectResetters::class)]
#[CoversClass(ResetterException::class)]
#[UsesClass(ExceptionValueFormatter::class)]
class ObjectResettersTest extends TestCase
{
    #[DataProvider('dataProviderObjectResettersSetupException')]
    public function testObjectResettersSetupException(iterable $setupResetters, string $expectExceptionMessage): void
    {
        $this->expectException(ResetterExceptionInterface::class);
        $this->expectExceptionMessage($expectExceptionMessage);

        (new ObjectResetters($this->createMock(ContainerInterface::class)))
            ->setup($setupResetters)
        ;
    }

    public static function dataProviderObjectResettersSetupException(): Generator
    {
        yield 'id as number' => [
            [0 => 'foo'],
            'Cannot set up resetters. The resetter identifier must be a non-empty string, 0 given for resetter value: string "foo".',
        ];

        yield 'id as empty string' => [
            ['' => 'foo'],
            'Cannot set up resetters. The resetter identifier must be a non-empty string, empty string given for resetter value: string "foo".',
        ];

        $std = new stdClass();
        $objId = spl_object_id($std);

        yield 'resetter as object' => [
            ['foo' => $std],
            'Cannot set up resetters. The resetter must be a "callable(object $object): void" or a non-empty string, \stdClass#'.$objId.' {} given. The resetter is defined with identifier "foo".',
        ];

        yield 'resetter as boolean' => [
            ['foo' => true],
            'Cannot set up resetters. The resetter must be a "callable(object $object): void" or a non-empty string, true given. The resetter is defined with identifier "foo".',
        ];
    }

    public function testObjectResettersGetConfiguresResetters(): void
    {
        $setupResetters = static function () {
            yield 'foo' => 'foo';

            yield 'bar' => static function ($object): void {
                $object->foo = [];
            };

            yield Fixtures\Foo::class => [Fixtures\FooResetter::class, 'doReset'];
        };

        $objectResetters = new ObjectResetters($this->createMock(ContainerInterface::class));
        $objectResetters->setup($setupResetters());

        $resetters = [...$objectResetters->resetters()];

        self::assertCount(3, $resetters);
        self::assertEquals('foo', $resetters['foo']);
        self::assertInstanceOf(Closure::class, $resetters['bar']);
        self::assertEquals([Fixtures\FooResetter::class, 'doReset'], $resetters[Fixtures\Foo::class]);

        // Deletes previous resetters and creates a new one when call `setup()` again.
        $objectResetters->setup([]);
        self::assertCount(0, [...$objectResetters->resetters()]);
    }

    #[DataProvider('dataProviderResetServiceException')]
    public function testResetServiceException($id, $containerGotResult, iterable $setup, string $expectMessage): void
    {
        $this->expectException(ResetterExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $containerMock = $this->createMock(ContainerInterface::class);
        $containerMock->method('get')
            ->with($id)
            ->willReturn($containerGotResult)
        ;

        $objectResetters = new ObjectResetters($containerMock);
        $objectResetters->setup($setup);
        $objectResetters->reset();
    }

    public static function dataProviderResetServiceException(): Generator
    {
        yield 'service is non-object' => [
            'id' => 'foo',
            'containerGotResult' => 'str',
            'setup' => ['foo' => 'doReset'],
            'expectMessage' => 'The entry retrieved from the container via identifier "foo" must be an object, got string "str".',
        ];

        $std = new stdClass();
        $std->id = 1000;
        $std->password = 'qwerty';
        $splId = spl_object_id($std);

        yield 'service has not public reset method' => [
            'id' => '"foo"',
            'containerGotResult' => $std,
            'setup' => ['"foo"' => 'doReset'],
            'expectMessage' => 'The resetter must be a "callable(object $object): void" or an existing public method on \stdClass#'.$splId.' {id: 1000, password: "***"}, got string "doReset" for container identifier "\"foo\"".',
        ];
    }

    #[DataProvider('dataProviderResetService')]
    public function testResetService(callable|string $resetter, string $expectFlushesValue): void
    {
        $foo = new Fixtures\Foo();
        $foo->foo = 'init long string';

        $containerMock = $this->createMock(ContainerInterface::class);
        $containerMock->method('get')
            ->with(Fixtures\Foo::class)
            ->willReturn($foo)
        ;

        $objectResetters = new ObjectResetters($containerMock);
        $objectResetters->setup([Fixtures\Foo::class => $resetter]);
        $objectResetters->reset();

        self::assertEquals($expectFlushesValue, $foo->foo);
    }

    public static function dataProviderResetService(): Generator
    {
        yield 'public static method in class' => [
            'resetter' => [Fixtures\FooResetter::class, 'doReset'],
            'expectFlushesValue' => 'foo',
        ];

        yield 'resetter as function' => [
            'resetter' => '\Tests\ObjectResetters\Fixtures\resetFoo',
            'expectFlushesValue' => 'fn',
        ];

        yield 'resetter as \Closure' => [
            'resetter' => static function (Fixtures\Foo $foo) {
                $foo->foo = 'closure empty';
            },
            'expectFlushesValue' => 'closure empty',
        ];

        yield 'resetter as method name in object class' => [
            'resetter' => 'flush',
            'expectFlushesValue' => 'null',
        ];
    }
}
