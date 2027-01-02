<?php

declare(strict_types=1);

namespace Tests\Attributes\Raw;

use Generator;
use Kaspi\DiContainer\Attributes\DiFactory;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Interfaces\Exceptions\AutowireExceptionInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Attributes\Raw\Fixtures\Foo;
use Tests\Attributes\Raw\Fixtures\MyDiFactory;

use function spl_object_id;

/**
 * @internal
 */
#[CoversClass(DiFactory::class)]
#[UsesClass(ExceptionValueFormatter::class)]
class DiFactoryTest extends TestCase
{
    public function testDiFactoryDefaultSingleton(): void
    {
        $diFactory = new DiFactory(MyDiFactory::class);

        $this->assertNull($diFactory->isSingleton);
    }

    public function testDiFactoryDefinedSingletonValue(): void
    {
        $diFactory = new DiFactory(MyDiFactory::class, true);

        $this->assertTrue($diFactory->isSingleton);
    }

    #[DataProvider('dataProviderDiFactorySuccess')]
    public function testDiFactorySuccess(array|string $definition, array|string $expectDefinition): void
    {
        self::assertEquals($expectDefinition, (new DiFactory($definition))->definition);
    }

    public static function dataProviderDiFactorySuccess(): Generator
    {
        yield 'none empty string' => ['services.hoho', 'services.hoho'];

        yield 'class string' => [MyDiFactory::class, 'Tests\Attributes\Raw\Fixtures\MyDiFactory'];

        yield 'two elements with class string and method' => [[Foo::class, 'bar'], ['Tests\Attributes\Raw\Fixtures\Foo', 'bar']];

        yield 'two elements with container id and method' => [['services.hoho', 'make'], ['services.hoho', 'make']];

        yield 'string with semicolons for defined factory method' => [Foo::class.'::bar', 'Tests\Attributes\Raw\Fixtures\Foo::bar'];
    }

    #[DataProvider('dataProviderDiFactoryIsFail')]
    public function testDiFactoryIsFail(array|string $definition, string $expectMessage): void
    {
        $this->expectException(AutowireExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        new DiFactory($definition);
    }

    public static function dataProviderDiFactoryIsFail(): Generator
    {
        yield 'empty string' => [
            '',
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the string must be non-empty.',
        ];

        yield 'one element in array' => [
            [Foo::class],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, ["Tests\\\Attributes\\\Raw..."] given.',
        ];

        yield 'first and second element is empty string' => [
            ['', ''],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, ["", ""] given.',
        ];

        yield 'first element ok, second is empty string' => [
            [Foo::class, ''],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, ["Tests\\\Attributes\\\Raw...", ""] given.',
        ];

        yield 'first element empty, second ok' => [
            ['', 'make'],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, ["", "make"] given.',
        ];

        yield 'array with string key' => [
            ['class' => Foo::class, 'method' => 'bar'],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, ["class" => "Tests\\\Attributes\\\Raw...", "method" => "bar"] given.',
        ];

        $foo = new Foo();
        $splId = spl_object_id($foo);

        yield 'array with none string' => [
            [$foo, 'bar'],
            'The $definition parameter for attribute #[\Kaspi\DiContainer\Attributes\DiFactory] is invalid: the array must contain two non-empty strings at keys 0 and 1, [\Tests\Attributes\Raw\Fixtures\Foo#'.$splId.' {...}, "bar"] given.',
        ];
    }
}
