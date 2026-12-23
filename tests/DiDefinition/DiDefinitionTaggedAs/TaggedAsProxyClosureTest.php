<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Closure;
use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiContainer;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiContainerFactory;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\LazyDefinitionIterator;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\SourceDefinitions\AbstractSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\ImmediateSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\SourceDefinitionItem;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\ClassWithHeavyDep;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\ClassWithHeavyDepAsArray;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\ClassWithHeavyDepByAttribute;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\HeavyDepOne;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\HeavyDepTwo;

use function Kaspi\DiContainer\diAutowire;
use function Kaspi\DiContainer\diProxyClosure;
use function Kaspi\DiContainer\diTaggedAs;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversFunction('\Kaspi\DiContainer\diProxyClosure')]
#[CoversFunction('\Kaspi\DiContainer\diTaggedAs')]
#[CoversClass(AttributeReader::class)]
#[CoversClass(TaggedAs::class)]
#[CoversClass(DiContainer::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiContainerFactory::class)]
#[CoversClass(ArgumentBuilder::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionProxyClosure::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(Helper::class)]
#[CoversClass(LazyDefinitionIterator::class)]
#[CoversClass(AbstractSourceDefinitionsMutable::class)]
#[CoversClass(ImmediateSourceDefinitionsMutable::class)]
#[CoversClass(ImmediateSourceParameters::class)]
#[CoversClass(SourceDefinitionItem::class)]
#[CoversClass(FreezeTrait::class)]
#[CoversClass(TaggedAsItem::class)]
#[UsesClass(TagMetadataResolver::class)]
#[UsesClass(TagDefaultMethodsResolver::class)]
class TaggedAsProxyClosureTest extends TestCase
{
    public function testGetTaggedByArgumentsLazy(): void
    {
        $container = $this->makeContainer(ClassWithHeavyDep::class, true);

        $service = $container->get(ClassWithHeavyDep::class)->getDep();

        $this->assertIsIterable($service);

        $this->assertInstanceOf(Closure::class, $service->current());
        $this->assertInstanceOf(HeavyDepTwo::class, ($service->current())());

        $service->next();

        $this->assertInstanceOf(Closure::class, $service->current());
        $this->assertInstanceOf(HeavyDepOne::class, ($service->current())());

        $service->next();

        $this->assertFalse($service->valid());
    }

    public function testGetTaggedByAttributesLazy(): void
    {
        $container = (new DiContainerFactory())->make([
            diAutowire(ClassWithHeavyDepByAttribute::class),
            'heavy.one' => diProxyClosure(HeavyDepOne::class)
                ->bindTag('tags.heavy.dep'),
            'heavy.two' => diProxyClosure(HeavyDepTwo::class)
                ->bindTag('tags.heavy.dep', priority: 100),
            'heavy.three' => diProxyClosure(HeavyDepTwo::class)
                ->bindTag('tags.other', priority: 0),
        ]);

        $service = $container->get(ClassWithHeavyDepByAttribute::class)->getDep();

        $this->assertIsIterable($service);

        $this->assertInstanceOf(Closure::class, $service->current());
        $this->assertInstanceOf(HeavyDepTwo::class, ($service->current())());

        $service->next();
        $secondService = $service->current();
        $this->assertInstanceOf(Closure::class, $secondService);
        $this->assertInstanceOf(HeavyDepOne::class, ($secondService)());

        $service->next();
        $this->assertFalse($service->valid());
    }

    public function testGetTaggedByArgumentsNotLazy(): void
    {
        $container = $this->makeContainer(ClassWithHeavyDepAsArray::class, false);

        $services = $container->get(ClassWithHeavyDepAsArray::class)->getDep();

        $this->assertCount(2, $services);

        // access by key as container identifier
        $this->assertInstanceOf(Closure::class, $services['heavy.two']);
        $this->assertInstanceOf(HeavyDepTwo::class, ($services['heavy.two'])());

        // access by key as container identifier
        $this->assertInstanceOf(Closure::class, $services['heavy.one']);
        $this->assertInstanceOf(HeavyDepOne::class, ($services['heavy.one'])());
    }

    protected function makeContainer(string $classWithHeavyDep, bool $isLazy): DiContainer
    {
        return (new DiContainerFactory())->make([
            diAutowire($classWithHeavyDep)
                ->bindArguments(diTaggedAs('tags.heavy.dep', $isLazy))
                ->bindTag('tags.ok-ko'),
            'heavy.one' => diProxyClosure(HeavyDepOne::class)
                ->bindTag('tags.heavy.dep'),
            'heavy.heavy-dep-too-class' => diProxyClosure(HeavyDepTwo::class)
                ->bindTag('tags.single'), // no tag 'tags.heavy.dep'
            'heavy.two' => diProxyClosure(HeavyDepTwo::class)
                ->bindTag('tags.heavy.dep', priority: 100),
        ]);
    }
}
