<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionProxyClosure;

use Closure;
use Generator;
use Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(DiDefinitionProxyClosure::class)]
#[CoversClass(Helper::class)]
#[CoversClass(FreezeTrait::class)]
#[UsesClass(ExceptionValueFormatter::class)]
class MainTest extends TestCase
{
    #[DataProvider('successDefinitionDataProvider')]
    public function testDefinitionSuccess(string $id, string $expect): void
    {
        $this->assertEquals($expect, (new DiDefinitionProxyClosure($id))->getDefinition());
    }

    public static function successDefinitionDataProvider(): Generator
    {
        yield 'string' => ['ok', 'ok'];

        yield 'string with space' => [' ok', ' ok'];

        yield 'string with spaces' => [' ok ', ' ok '];

        yield 'one space' => [' ', ' '];
    }

    public function testDefinitionFail(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('must be non-empty string');

        (new DiDefinitionProxyClosure(''))->getDefinition();
    }

    public function testContainerDefinitionHasNot(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->expects(self::once())->method('has')
            ->with('ok')
            ->willReturn(false)
        ;

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot get entry by container identifier "ok"');

        (new DiDefinitionProxyClosure('ok'))
            ->resolve($mockContainer)
        ;
    }

    public function testContainerDefinitionHas(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->expects(self::once())->method('has')
            ->with('ok')
            ->willReturn(true)
        ;

        $res = (new DiDefinitionProxyClosure('ok'))
            ->resolve($mockContainer)
        ;

        $this->assertInstanceOf(Closure::class, $res);
    }

    public function testContainerDefinitionHasAndResolveSuccess(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->expects(self::once())->method('has')
            ->with('ok')
            ->willReturn(true)
        ;
        $mockContainer->expects(self::once())->method('get')
            ->with('ok')
            ->willReturn('result of get')
        ;

        $res = (new DiDefinitionProxyClosure('ok'))
            ->resolve($mockContainer)
        ;

        $this->assertEquals('result of get', $res());
    }

    public function testFreeze(): void
    {
        $def = new DiDefinitionProxyClosure('ok');
        $def->bindTag('tags.foo');

        self::assertEquals(['tags.foo' => ['priority' => null]], $def->getTags());

        $def->freeze();

        self::assertEquals(['tags.foo' => ['priority' => null]], $def->getTags());

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot call \Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure::bindTag() on a frozen definition.');

        $def->bindTag('tags.bar');
    }
}
