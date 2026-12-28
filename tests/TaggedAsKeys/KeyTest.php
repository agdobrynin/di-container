<?php

declare(strict_types=1);

namespace Tests\TaggedAsKeys;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionValue;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;
use Kaspi\DiContainer\Parameters\AbstractSourceParameters;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\Parameters\SourceParameterItem;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\TaggedAsKeys\Fixtures\One;
use Tests\TaggedAsKeys\Fixtures\Two;

use function Kaspi\DiContainer\diTaggedAs;
use function Kaspi\DiContainer\diValue;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diTaggedAs')]
#[CoversFunction('\Kaspi\DiContainer\diValue')]
#[CoversClass(AttributeReader::class)]
#[CoversClass(Tag::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(LazyDefinitionIterator::class)]
#[CoversClass(DiDefinitionValue::class)]
#[CoversClass(TagsTrait::class)]
#[CoversClass(TaggedAsItem::class)]
#[CoversClass(DiDefinitionTaggedAsException::class)]
#[CoversClass(ExceptionValueFormatter::class)]
#[CoversClass(Helper::class)]
#[UsesClass(TagMetadataResolver::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(SourceParameterItem::class)]
#[UsesClass(TagDefaultMethodsResolver::class)]
class KeyTest extends TestCase
{
    private ?object $container;
    private ?ImmediateSourceParameters $params;

    protected function setUp(): void
    {
        $this->container = $this->createMock(DiContainerInterface::class);
        $this->params = new ImmediateSourceParameters();
        $this->container->method('parameters')
            ->willReturn($this->params)
        ;
    }

    protected function tearDown(): void
    {
        $this->container = $this->params = null;
    }

    public function testGetKeyAsString(): void
    {
        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                'service.oka' => diValue('oka')
                    ->bindTag('tags.one', options: ['key.my_key' => 'aaa']),
            ])
        ;
        $this->container->method('get')
            ->with('service.oka')
            ->willReturn('oka')
        ;

        $taggedAs = new DiDefinitionTaggedAs('tags.one', key: 'key.my_key');

        $collection = $taggedAs->resolve($this->container);

        $this->assertIsIterable($collection);
        $this->assertEquals('aaa', $collection->key());
        $this->assertEquals('oka', $collection->get('aaa'));
        $this->assertEquals('oka', $collection['aaa']);
    }

    public function testGetKeyByMethod(): void
    {
        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                One::class => (new DiDefinitionAutowire(One::class))
                    ->setContainer($this->container)
                    ->bindTag(
                        'tags.one',
                        options: ['key.my_key' => 'self::getKey']
                    ),
            ])
        ;

        $this->container->method('get')
            ->with(One::class)
            ->willReturn(new One())
        ;

        $taggedAs = new DiDefinitionTaggedAs('tags.one', key: 'key.my_key');

        $collection = $taggedAs->resolve($this->container);

        $this->assertIsIterable($collection);
        $this->assertInstanceOf(One::class, $collection['service.one']);
        $this->assertInstanceOf(One::class, $collection->get('service.one'));
    }

    public function testGetKeyByMethodFailReturn(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The method for getting the collection item identifier returned an unexpected value for the container entry with identifier "Tests\TaggedAsKeys\Fixtures\One" and tag "tags.one": the method "Tests\TaggedAsKeys\Fixtures\One::getKeyFail()" must return a non-empty string, [\'ok\', \'yap\'] returned.');

        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                One::class => (new DiDefinitionAutowire(One::class))
                    ->bindTag(
                        'tags.one',
                        options: ['key.my_key' => 'self::getKeyFail']
                    )->setContainer($this->container),
            ])
        ;

        (new DiDefinitionTaggedAs('tags.one', key: 'key.my_key'))->resolve($this->container);
    }

    public function testGetKeyByMethodFailMethodNotExist(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage(
            'The container entry with identifier '
            .'"Tests\TaggedAsKeys\Fixtures\One" and tag "tags.one" has invalid metadata "key.my_key": '
            .'the method for getting the collection item identifier must exist and be public and static, '
            .'got callable string "Tests\TaggedAsKeys\Fixtures\One::nonExistMethod". '
            .'The metadata value "self::nonExistMethod" must be a string in the format "self::methodName", '
            .'where "methodName" is an existing public static method.'
        );

        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                One::class => (new DiDefinitionAutowire(One::class))
                    ->bindTag(
                        'tags.one',
                        options: ['key.my_key' => 'self::nonExistMethod']
                    )
                    ->setContainer($this->container),
            ])
        ;

        (new DiDefinitionTaggedAs('tags.one', key: 'key.my_key'))->resolve($this->container);
    }

    public function testGetKeyByDefaultMethodSuccess(): void
    {
        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                One::class => (new DiDefinitionAutowire(One::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.one'),
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.one'),
            ])
        ;

        $taggedAs = new DiDefinitionTaggedAs('tags.one', keyDefaultMethod: 'getDefaultKey');

        $collection = $taggedAs->resolve($this->container);

        $this->assertIsIterable($collection);
        $this->assertEquals(One::class, $collection->key());
        $collection->next();
        $this->assertEquals('services.key_default', $collection->key());
    }

    public function testGetKeyByDefaultMethodWrongReturnType(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('the method "Tests\TaggedAsKeys\Fixtures\Two::getDefaultKeyWrongReturnType()" must return a non-empty string, object(\Tests\TaggedAsKeys\Fixtures\One) returned');

        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.one')
            ->willReturn([
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->setContainer($this->container)
                    ->bindTag('tags.one'),
            ])
        ;

        (new DiDefinitionTaggedAs('tags.one', keyDefaultMethod: 'getDefaultKeyWrongReturnType'))
            ->resolve($this->container)
        ;
    }

    public function testGetKeyCollectionWithPhpAttribute(): void
    {
        $this->container->method('getConfig')
            ->willReturn(new DiContainerConfig())
        ;

        $this->params->set('two_service.key_method', 'self::getKey');

        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.some-service')
            ->willReturn([
                Fixtures\Attributes\One::class => (new DiDefinitionAutowire(Fixtures\Attributes\One::class))
                    ->setContainer($this->container),
                Fixtures\Attributes\Two::class => (new DiDefinitionAutowire(Fixtures\Attributes\Two::class))
                    ->setContainer($this->container),
            ])
        ;

        // $useKeys=false override by $key, collection has keys.
        $taggedAs = diTaggedAs(tag: 'tags.some-service', useKeys: false, key: 'key');

        $collection = $taggedAs->resolve($this->container);

        $this->assertCount(2, $collection);
        // test use DiContainer mock and not resolve real class. Test keys.
        $this->assertTrue($collection->valid());
        $this->assertEquals('some_service.two', $collection->key()); // priority = 10
        $collection->next();
        $this->assertEquals('some_service.one', $collection->key()); // priority = 1
    }

    public function testGetKeyCollectionByMethodWithPhpAttribute(): void
    {
        $this->container->method('getConfig')
            ->willReturn(new DiContainerConfig())
        ;

        $this->params->set('two_service.key_method', 'self::getKey');

        $this->container->expects(self::once())
            ->method('findTaggedDefinitions')
            ->with('tags.some-service')
            ->willReturn([
                Fixtures\Attributes\One::class => (new DiDefinitionAutowire(Fixtures\Attributes\One::class))
                    ->setContainer($this->container),
                Fixtures\Attributes\Two::class => (new DiDefinitionAutowire(Fixtures\Attributes\Two::class))
                    ->setContainer($this->container),
            ])
        ;

        // $useKeys=false override by $key, collection has keys.
        $taggedAs = diTaggedAs(tag: 'tags.some-service', useKeys: false, key: 'key.method');

        $collection = $taggedAs->resolve($this->container);

        $this->assertCount(2, $collection);
        // test use DiContainer mock and not resolve real class. Test keys.
        $this->assertTrue($collection->valid());
        $this->assertEquals('some_service.Dos', $collection->key()); // priority = 10
        $collection->next();
        $this->assertEquals('some_service.Uno', $collection->key()); // priority = 1
    }

    public function testKeyAsEntryId(): void
    {
        $this->container->method('getConfig')
            ->willReturn(new DiContainerConfig())
        ;

        $this->container->method('findTaggedDefinitions')
            ->with('tags.foo')
            ->willReturn([
                Two::class => (new DiDefinitionAutowire(Two::class))
                    ->bindTag('tags.foo', options: ['other_key' => 'value'])
                    ->setContainer($this->container),
                'oka' => diValue('oka')
                    ->bindTag('tags.foo', options: ['other_key' => 'value1']),
            ])
        ;

        $taggedAs = new DiDefinitionTaggedAs('tags.foo', key: 'key', keyDefaultMethod: null);

        self::assertEquals([Two::class => Two::class, 'oka' => 'oka'], [...$taggedAs->exposeContainerIdentifiers($this->container)]);
    }
}
