<?php

declare(strict_types=1);

namespace Tests\DiDefinition\BuildArguments;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\DiRuntime;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionRuntime;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionRuntimeInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ArgumentBuilderExceptionInterface;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use Tests\DiDefinition\BuildArguments\Fixtures\Bat;
use Tests\DiDefinition\BuildArguments\Fixtures\Quux;
use Tests\DiDefinition\BuildArguments\Fixtures\QuuxInterface;

/**
 * @internal
 */
#[CoversClass(ArgumentBuilder::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(DiRuntime::class)]
#[CoversClass(DiDefinitionRuntime::class)]
#[UsesClass(DiContainerConfig::class)]
#[UsesClass(Helper::class)]
#[UsesClass(FreezeTrait::class)]
#[UsesClass(NotFoundException::class)]
class BuildArgumentsForDiRuntimeAttributeTest extends TestCase
{
    private DiContainerInterface $mockContainer;

    public function setUp(): void
    {
        $this->mockContainer = $this->createMock(DiContainerInterface::class);
        $this->mockContainer->method('getConfig')
            ->willReturn(
                new DiContainerConfig(
                    useAttribute: true
                )
            )
        ;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        unset($this->mockContainer);
    }

    public function testOnParameterFromTypeHints(): void
    {
        $fn = static function (#[DiRuntime(message: 'Foo bar')] Bat $bar) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Bat')
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, false);
        $args = $ba->build();

        /** @var DiDefinitionRuntimeInterface $definition */
        $definition = $args[0];

        self::assertNull($definition->getDefinition());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Bat', $definition->getIdentifier());
        self::assertEquals('Foo bar', $definition->getMessage());
    }

    public function testAsArgFromTypeHints(): void
    {
        $fn = static function (Bat $bar) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Bat')
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder([new DiRuntime()], new ReflectionFunction($fn), $this->mockContainer, true);
        $args = $ba->build();

        /** @var DiDefinitionRuntimeInterface $definition */
        $definition = $args[0];

        self::assertNull($definition->getDefinition());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Bat', $definition->getIdentifier());
        self::assertNull($definition->getMessage());
    }

    public function testOnParameterWithDirectType(): void
    {
        $fn = static function (#[DiRuntime(Quux::class)] QuuxInterface $bar) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Quux')
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, true);
        $args = $ba->build();

        /** @var DiDefinitionRuntime $definition */
        $definition = $args[0];

        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $definition->getDefinitionIdentifier());
        self::assertNull($definition->getMessage());
    }

    public function testOnParameterWithIdAndClassDefinition(): void
    {
        $fn = static function (#[DiRuntime('services.foo', classDefinition: Bat::class)] mixed $foo) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('services.foo')
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, true);
        $args = $ba->build();

        /** @var DiDefinitionRuntime $definition */
        $definition = $args[0];

        self::assertEquals('services.foo', $definition->getIdentifier());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Bat', $definition->getDefinitionIdentifier());
        self::assertNull($definition->getMessage());
    }

    public function testAsArgDirectClass(): void
    {
        $fn = static function (QuuxInterface $bar) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Quux')
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder([new DiRuntime(Quux::class)], new ReflectionFunction($fn), $this->mockContainer, true);
        $args = $ba->build();

        /** @var DiDefinitionRuntime $definition */
        $definition = $args[0];

        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $definition->getDefinitionIdentifier());
        self::assertNull($definition->getMessage());
    }

    public function testOnParameterVariadic(): void
    {
        $fn = static function (
            #[DiRuntime('services.foo', classDefinition: Bat::class)]
            #[DiRuntime(Quux::class)]
            mixed ...$variadic
        ) {
            // ...
        };

        $this->mockContainer->method('has')
            ->willReturnMap([
                ['services.foo', true],
                ['Tests\DiDefinition\BuildArguments\Fixtures\Quux', true],
            ])
        ;

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, false);

        /** @var list<DiDefinitionRuntime> $args */
        $args = $ba->build();

        self::assertCount(2, $args);

        self::assertEquals('services.foo', $args[0]->getIdentifier());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Bat', $args[0]->getDefinitionIdentifier());
        self::assertNull($args[0]->getMessage());

        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $args[1]->getIdentifier());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $args[1]->getDefinitionIdentifier());
    }

    public function testAsArgOnVariadic(): void
    {
        $fn = static function (mixed ...$variadic) {
            // ...
        };

        $this->mockContainer->method('has')
            ->willReturnMap([
                ['services.foo', true],
                ['Tests\DiDefinition\BuildArguments\Fixtures\Quux', true],
            ])
        ;

        $bindArgs = [
            new DiRuntime('services.foo', classDefinition: Bat::class),
            new DiRuntime(Quux::class),
        ];
        $ba = new ArgumentBuilder($bindArgs, new ReflectionFunction($fn), $this->mockContainer, true);

        /** @var list<DiDefinitionRuntime> $args */
        $args = $ba->build();

        self::assertCount(2, $args);

        self::assertEquals('services.foo', $args[0]->getIdentifier());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Bat', $args[0]->getDefinitionIdentifier());
        self::assertNull($args[0]->getMessage());

        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $args[1]->getIdentifier());
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Quux', $args[1]->getDefinitionIdentifier());
    }

    public function testOnParameterTypeMixedInvalid(): void
    {
        $fn = static function (#[DiRuntime] mixed $bar) {
            // ...
        };

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build argument via php attribute for Parameter #0');

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, true);
        $ba->build();
    }

    public function testAsArgTypeMixedInvalid(): void
    {
        $fn = static function (mixed $bar) {
            // ...
        };

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build argument via attribute');

        $ba = new ArgumentBuilder([new DiRuntime()], new ReflectionFunction($fn), $this->mockContainer, true);
        $ba->build();
    }

    public function testOnParameterTypeNotRegisteredInContainerInvalid(): void
    {
        $fn = static function (#[DiRuntime] Bat $bat) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Bat')
            ->willReturn(false)
        ;

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build argument via php attribute for Parameter #0');

        $ba = new ArgumentBuilder([], new ReflectionFunction($fn), $this->mockContainer, false);
        $ba->build();
    }

    public function testAsArgTypeNotRegisteredInContainerInvalid(): void
    {
        $fn = static function (Bat $bat) {
            // ...
        };

        $this->mockContainer->method('has')
            ->with('Tests\DiDefinition\BuildArguments\Fixtures\Bat')
            ->willReturn(false)
        ;

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Reason: No entry was found for \'Tests\\\DiDefinition\\\BuildArguments\\\Fixtures\\\Bat\' container identifier');

        $ba = new ArgumentBuilder([new DiRuntime()], new ReflectionFunction($fn), $this->mockContainer, true);
        $ba->build();
    }

    public function testInvalidContainerIdOnMixedType(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('The $containerIdentifier parameter for attribute Kaspi\DiContainer\Attributes\DiRuntime must be a non-empty string, or FQCN.');

        $ba = new ArgumentBuilder([new DiRuntime()], new ReflectionFunction(static fn () => true), $this->mockContainer, true);
        $ba->build();
    }
}
