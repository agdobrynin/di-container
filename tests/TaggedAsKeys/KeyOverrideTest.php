<?php

declare(strict_types=1);

namespace Tests\TaggedAsKeys;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\Interfaces\DiContainerConfigInterface;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;
use Kaspi\DiContainer\Parameters\AbstractSourceParameters;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\TaggedAsKeys\Fixtures\Attributes\One;
use Tests\TaggedAsKeys\Fixtures\Attributes\Two;

/**
 * @internal
 */
#[CoversClass(AttributeReader::class)]
#[CoversClass(Tag::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(LazyDefinitionIterator::class)]
#[CoversClass(TagsTrait::class)]
#[CoversClass(TaggedAsItem::class)]
#[CoversClass(TagMetadataResolver::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(TagDefaultMethodsResolver::class)]
class KeyOverrideTest extends TestCase
{
    public function testKeyOverrideLazyPhpAttribute(): void
    {
        $config = $this->createMock(DiContainerConfigInterface::class);
        // 🚩
        $config->method('isUseAttribute')->willReturn(true);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn($config);
        $container->method('parameters')->willReturn(new ImmediateSourceParameters());

        $container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->bindTag('tags.one', ['key.override' => 'foo'], 200)
                    ->setContainer($container), // #[Tag('tags.one', options: ['key.override' => 'key-service'], priority: 0)]
                One::class => (new DiDefinitionAutowire(One::class))
                    ->bindTag('tags.one', ['key.override' => 'bar'], 400)
                    ->setContainer($container), // #[Tag('tags.one', options: ['key.override' => 'key-service'], priority: 100)]
            ])
        ;

        $container->method('get')
            ->with(One::class)
            ->willReturn(new One())
        ;

        // get item with highest priority - One::class with priority 100, Two::class with priority 0
        $taggedAs = new DiDefinitionTaggedAs('tags.one', key: 'key.override');

        $items = $taggedAs->resolve($container);

        $this->assertCount(1, $items);
        $this->assertInstanceOf(One::class, $items['key-service']);
    }

    public function testKeyOverrideLazyPhpDefinition(): void
    {
        $config = $this->createMock(DiContainerConfigInterface::class);
        // 🚩
        $config->method('isUseAttribute')->willReturn(false);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn($config);
        $container->method('parameters')->willReturn(new ImmediateSourceParameters());

        $container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->setContainer($container)
                    ->bindTag('tags.one', options: ['key.override' => 'key-service'], priority: 100),
                One::class => (new DiDefinitionAutowire(One::class))
                    ->setContainer($container)
                    ->bindTag('tags.one', options: ['key.override' => 'key-service'], priority: 0),
            ])
        ;

        $container->method('get')
            ->with(Two::class)
            ->willReturn(new Two())
        ;
        $taggedAs = new DiDefinitionTaggedAs('tags.one', key: 'key.override');
        $items = $taggedAs->resolve($container);

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Two::class, $items->get('key-service'));
    }
}
