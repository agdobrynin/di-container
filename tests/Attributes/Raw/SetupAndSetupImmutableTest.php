<?php

declare(strict_types=1);

namespace Tests\Attributes\Raw;

use Generator;
use Kaspi\DiContainer\Attributes\Setup;
use Kaspi\DiContainer\Attributes\SetupImmutable;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\Exceptions\AutowireExceptionInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Kaspi\DiContainer\diGet;

/**
 * @internal
 */
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(SetupImmutable::class)]
#[CoversClass(Setup::class)]
#[CoversClass(DiDefinitionGet::class)]
#[CoversClass(ExceptionValueFormatter::class)]
#[CoversClass(Helper::class)]
#[CoversFunction('Kaspi\DiContainer\diGet')]
class SetupAndSetupImmutableTest extends TestCase
{
    public function testFailSetupNotSetMethod(): void
    {
        $this->expectException(AutowireExceptionInterface::class);

        (new Setup())->getMethod();
    }

    public function testFailSetupImmutableNotSetMethod(): void
    {
        $this->expectException(AutowireExceptionInterface::class);

        (new SetupImmutable())->getMethod();
    }

    #[DataProvider('dataProviderMethod')]
    public function testFailSetupSetMethod(string $method, string $expectMessage): void
    {
        $this->expectException(AutowireExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $s = new Setup();
        $s->setMethod($method);
    }

    #[DataProvider('dataProviderMethod')]
    public function testFailSetupImmutableSetMethod(string $method, string $expectMessage): void
    {
        $this->expectException(AutowireExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $s = new SetupImmutable();
        $s->setMethod($method);
    }

    public static function dataProviderMethod(): Generator
    {
        yield 'empty string' => ['', 'The $method parameter must be a valid method name, got empty string.'];

        yield 'string with spaces' => ['   ', 'The $method parameter must be a valid method name, got whitespace string (length: 3).'];

        yield 'not valid string "11111"' => ['11111', 'The $method parameter must be a valid method name, got string "11111".'];

        yield 'not valid string "1method"' => ['1method', 'The $method parameter must be a valid method name, got string "1method".'];

        yield 'not valid string "method method"' => ['method method', 'The $method parameter must be a valid method name, got string "method method".'];

        yield 'not valid string " method"' => [' method', 'The $method parameter must be a valid method name, got string " method".'];

        yield 'not valid string "method" and null byte' => ["method\0", 'The $method parameter must be a valid method name, got string "method\0".'];

        yield 'not valid string "class::method"' => ['class::method', 'The $method parameter must be a valid method name, got string "class::method".'];

        yield 'not valid string tab and CR' => ["\t\n", 'The $method parameter must be a valid method name, got string "\t\n".'];
    }

    #[DataProvider('dataProviderSuccessMethod')]
    public function testSuccessSetupSetMethod(string $method): void
    {
        $s = new Setup();
        $s->setMethod($method);

        self::assertEquals($method, $s->getMethod());
        self::assertEquals([], $s->arguments);
    }

    #[DataProvider('dataProviderSuccessMethod')]
    public function testSuccessSetupImmutableSetMethod(string $method): void
    {
        $s = new SetupImmutable();
        $s->setMethod($method);

        self::assertEquals($method, $s->getMethod());
        self::assertEquals([], $s->arguments);
    }

    public static function dataProviderSuccessMethod(): Generator
    {
        yield 'success name #1' => ['withLogger'];

        yield 'success name #2' => ['setLogger'];

        yield 'success name #3' => ['set2'];

        yield 'success name #4' => ['with1'];

        yield 'success name #5' => ['a'];
    }

    public function testSetupNamedArgument(): void
    {
        $s = new Setup(one: 'first', two: 'second');

        self::assertEquals(['one' => 'first', 'two' => 'second'], $s->arguments);
    }

    public function testSetupImmutableNamedArgument(): void
    {
        $s = new SetupImmutable(one: 'first', two: 'second');

        self::assertEquals(['one' => 'first', 'two' => 'second'], $s->arguments);
    }

    public function testSetupMixedNamedArgument(): void
    {
        $s = new Setup('first', two: 'second');

        self::assertEquals([0 => 'first', 'two' => 'second'], $s->arguments);
    }

    public function testSetupImmutableMixedNamedArgument(): void
    {
        $s = new SetupImmutable('first', two: 'second');

        self::assertEquals([0 => 'first', 'two' => 'second'], $s->arguments);
    }

    public function testSetupMixedNamedArgumentWithValueAsObject(): void
    {
        $s = new Setup('first', two: diGet('service.one'));

        self::assertEquals([0 => 'first', 'two' => diGet('service.one')], $s->arguments);
    }

    public function testSetupImmutableMixedNamedArgumentWithValueAsObject(): void
    {
        $s = new SetupImmutable('first', two: diGet('service.one'));

        self::assertEquals([0 => 'first', 'two' => diGet('service.one')], $s->arguments);
    }
}
