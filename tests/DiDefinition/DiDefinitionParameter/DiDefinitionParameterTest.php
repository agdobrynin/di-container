<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionParameter;

use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterWithContextAbstract;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterExceptionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ParameterNotFoundExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;

/**
 * @internal
 */
#[CoversClass(DiDefinitionParameter::class)]
#[CoversClass(NotFoundException::class)]
#[CoversClass(ParameterNotFoundException::class)]
#[CoversClass(DiDefinitionParameterWithContextAbstract::class)]
#[CoversClass(ExceptionValueFormatter::class)]
class DiDefinitionParameterTest extends TestCase
{
    #[TestWith(['name' => '', 'expect' => ''])]
    #[TestWith(['name' => 'foo', 'expect' => 'foo'])]
    public function testParameterName(string $name, string $expect): void
    {
        self::assertEquals($expect, (new DiDefinitionParameter($name))->getDefinition());
    }

    public function testResolveExceptionEmptyNameEmptyContext(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The parameter name must be a non-empty string.');

        $container = $this->createMock(DiContainerInterface::class);
        (new DiDefinitionParameter(''))->resolve($container);
    }

    public function testResolveByContext(): void
    {
        $context = new ReflectionParameter(static fn (int $port) => $port, 0);

        $parameters = $this->createMock(SourceParametersMutableInterface::class);
        $parameters->method('get')->with('port')->willReturn(8080);
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('parameters')->willReturn($parameters);

        $paramValue = (new DiDefinitionParameter(''))->resolve($container, $context->name);

        self::assertEquals(8080, $paramValue);
    }

    public function testResolveExceptionFromSourceParametersParameterException(): void
    {
        $this->expectException(ParameterExceptionInterface::class);

        $parameters = $this->createMock(SourceParametersMutableInterface::class);
        $parameters->method('get')->with('foo.bar')->willThrowException(new ParameterException());

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('parameters')->willReturn($parameters);

        (new DiDefinitionParameter('foo.bar'))->resolve($container);
    }

    public function testResolveExceptionFromSourceParametersParameterNotFound(): void
    {
        $this->expectException(ParameterNotFoundExceptionInterface::class);

        $parameters = $this->createMock(SourceParametersMutableInterface::class);
        $parameters->method('get')->with('foo.bar')->willThrowException(new ParameterNotFoundException());

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('parameters')->willReturn($parameters);

        (new DiDefinitionParameter('foo.bar'))->resolve($container);
    }

    #[TestWith([null, null])]
    #[TestWith(['foo', 'foo'])]
    public function testGetParameterContext(?string $context, ?string $expected): void
    {
        $p = (new DiDefinitionParameter())->setContext($context);

        self::assertEquals($expected, $p->getContext());
    }

    public function testRest(): void
    {
        $p = (new DiDefinitionParameter())->setContext('foo');

        self::assertEquals('foo', $p->getContext());

        $p->reset();

        self::assertNull($p->getContext());
    }
}
