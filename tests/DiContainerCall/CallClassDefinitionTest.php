<?php

declare(strict_types=1);

namespace Tests\DiContainerCall;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\DiContainer;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiContainerFactory;
use Kaspi\DiContainer\DiContainerNullConfig;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionCallable;
use Kaspi\DiContainer\DiDefinition\DiDefinitionValue;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\SourceDefinitions\AbstractSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\ImmediateSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\SourceDefinitionItem;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\DiContainerCall\Fixtures\ClassWithSimplePublicProperty;
use Tests\DiContainerCall\Fixtures\Foo;

use function Kaspi\DiContainer\diAutowire;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversClass(AttributeReader::class)]
#[CoversClass(DiContainer::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiContainerFactory::class)]
#[CoversClass(ArgumentBuilder::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionCallable::class)]
#[CoversClass(DiDefinitionValue::class)]
#[CoversClass(Helper::class)]
#[CoversClass(AbstractSourceDefinitionsMutable::class)]
#[CoversClass(ImmediateSourceDefinitionsMutable::class)]
#[CoversClass(ImmediateSourceParameters::class)]
#[CoversClass(SourceDefinitionItem::class)]
#[CoversClass(FreezeTrait::class)]
#[UsesClass(DiContainerNullConfig::class)]
class CallClassDefinitionTest extends TestCase
{
    public function testCallWithArgumentsInvokeClassWithoutPhpAttribute(): void
    {
        $config = new DiContainerConfig(useAttribute: false);
        $container = new DiContainer([
            diAutowire(ClassWithSimplePublicProperty::class)
                // bind by name
                ->bindArguments(publicProperty: 'Ready'),
        ], $config);

        $res = $container->invoke(ClassWithSimplePublicProperty::class, ['append' => '🚀']);

        $this->assertEquals('Ready invoke 🚀', $res);
    }

    public function testCallInvokeClassArgumentDefaultValueWithoutPhpAttribute(): void
    {
        $config = new DiContainerConfig(useAttribute: false);
        $container = new DiContainer([
            diAutowire(ClassWithSimplePublicProperty::class)
                // bind by index
                ->bindArguments('Ready'),
        ], $config);

        $res = $container->invoke(ClassWithSimplePublicProperty::class);

        $this->assertEquals('Ready', $res);
    }

    public function testCallWithArgumentsClassWithNoneStaticMethodAsStringWithoutPhpAttribute(): void
    {
        $config = new DiContainerConfig(useAttribute: false);
        $container = new DiContainer([
            diAutowire(ClassWithSimplePublicProperty::class)
                ->bindArguments(publicProperty: 'Start'),
        ], $config);

        $res = $container->invoke(ClassWithSimplePublicProperty::class.'::method', ['append' => '🚩']);

        $this->assertEquals('Start method 🚩', $res);
    }

    public function testCallWithArgumentsFromStaticMethodAsString(): void
    {
        $container = (new DiContainerFactory())->make();
        $res = $container->invoke(ClassWithSimplePublicProperty::class.'::staticMethod', ['append' => '🗿']);

        $this->assertEquals('static method 🗿', $res);
    }

    public function testContainerReturnedObjectDiffersFromTheOneSpecifiedInInvokeMethod(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The entry retrieved from the container via the identifier "Tests\DiContainerCall\Fixtures\Foo" must be an instance of the class "Tests\DiContainerCall\Fixtures\Foo", got "Tests\DiContainerCall\Fixtures\ClassWithSimplePublicProperty".');

        $container = new DiContainer([
            Foo::class => diAutowire(ClassWithSimplePublicProperty::class)
                ->bindArguments('foo'),
        ]);

        $container->invoke([Foo::class, 'bar']);
    }

    public function testInvokeClassWithoutInvokeMethod(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot create callable from "Tests\DiContainerCall\Fixtures\Foo"');

        $container = new DiContainer([
            diAutowire(Foo::class)
                ->bindArguments('foo'),
        ]);

        $container->invoke(Foo::class);
    }
}
