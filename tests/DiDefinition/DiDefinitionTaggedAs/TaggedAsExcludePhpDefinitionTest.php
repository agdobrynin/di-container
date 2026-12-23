<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\Exclude\Definition\One;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\Exclude\Definition\TaggedAsCollection;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\Exclude\Definition\Three;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\Exclude\Definition\Two;

use function Kaspi\DiContainer\diAutowire;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(LazyDefinitionIterator::class)]
#[CoversClass(TagsTrait::class)]
#[CoversClass(TaggedAsItem::class)]
#[CoversClass(TagMetadataResolver::class)]
#[UsesClass(TagDefaultMethodsResolver::class)]
class TaggedAsExcludePhpDefinitionTest extends TestCase
{
    private ?DiContainerInterface $container = null;

    protected function setUp(): void
    {
        $this->container = $this->createMock(DiContainerInterface::class);
        $this->container->method('findTaggedDefinitions')
            ->with('tags.aaa')
            ->willReturn([
                One::class => (new DiDefinitionAutowire(One::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.aaa'),
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.aaa'),
                Three::class => (new DiDefinitionAutowire(Three::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.aaa'),
                TaggedAsCollection::class => (new DiDefinitionAutowire(TaggedAsCollection::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.aaa'),
            ])
        ;
        $this->container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: false))
        ;
    }

    protected function tearDown(): void
    {
        $this->container = null;
    }

    public function testTaggedAsExcludeSelfTrue(): void
    {
        $taggedAs = (new DiDefinitionTaggedAs('tags.aaa'));

        $collection = $taggedAs->resolve($this->container, diAutowire(TaggedAsCollection::class));

        $this->assertCount(3, $collection);
        $this->assertTrue($collection->has(One::class));
        $this->assertTrue($collection->has(Two::class));
        $this->assertTrue($collection->has(Three::class));
        $this->assertFalse($collection->has(TaggedAsCollection::class));
    }

    public function testTaggedAsExcludeSelfFalse(): void
    {
        $taggedAs = (new DiDefinitionTaggedAs('tags.aaa', selfExclude: false));

        $collection = $taggedAs->resolve($this->container, diAutowire(TaggedAsCollection::class));

        $this->assertCount(4, $collection);
        $this->assertTrue($collection->has(One::class));
        $this->assertTrue($collection->has(Two::class));
        $this->assertTrue($collection->has(Three::class));
        $this->assertTrue($collection->has(TaggedAsCollection::class));
    }

    public function testTaggedAsExcludeSelfTrueAndExcludeIds(): void
    {
        $taggedAs = (new DiDefinitionTaggedAs('tags.aaa', containerIdExclude: [One::class, Three::class]));

        $collection = $taggedAs->resolve($this->container, diAutowire(TaggedAsCollection::class));

        $this->assertCount(1, $collection);
        $this->assertFalse($collection->has(One::class));
        $this->assertTrue($collection->has(Two::class));
        $this->assertFalse($collection->has(Three::class));
        $this->assertFalse($collection->has(TaggedAsCollection::class));
    }

    public function testTaggedAsExcludeIdPresentedAsString(): void
    {
        $taggedAs = (new DiDefinitionTaggedAs('tags.aaa', containerIdExclude: Three::class));

        $collection = $taggedAs->resolve($this->container, diAutowire(TaggedAsCollection::class));

        self::assertFalse($collection->has(Three::class));
        self::assertFalse($collection->has(TaggedAsCollection::class));

        self::assertCount(2, $collection);

        self::assertTrue($collection->has(One::class));
        self::assertTrue($collection->has(Two::class));
    }

    public function testTaggedAsExcludeAll(): void
    {
        $taggedAs = (new DiDefinitionTaggedAs('tags.aaa', containerIdExclude: [One::class, Two::class, Three::class, TaggedAsCollection::class]));

        self::assertFalse($taggedAs->resolve($this->container)->valid());
    }
}
