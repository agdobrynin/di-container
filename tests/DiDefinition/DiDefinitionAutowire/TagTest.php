<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionAutowire;

use Generator;
use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\DTO\AutowirePriorityBoundConfiguration;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedDefinitionInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiTaggedObjectDefinitionInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Interfaces\SourceParametersMutableInterface;
use Kaspi\DiContainer\Traits\SetupAttributeTrait;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
use Tests\DiDefinition\DiDefinitionAutowire\Fixtures\FooConfigureAutowireAttr;
use Tests\DiDefinition\DiDefinitionAutowire\Fixtures\FooMultiConfigSetup;
use Tests\DiDefinition\DiDefinitionAutowire\Fixtures\TaggedClassBindTagOne;
use Tests\DiDefinition\DiDefinitionAutowire\Fixtures\TaggedClassBindTagTwo;
use Tests\DiDefinition\DiDefinitionAutowire\Fixtures\TaggedClassBindTagTwoDefault;

use function array_keys;

/**
 * @internal
 */
#[CoversClass(Autowire::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(Tag::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionGet::class)]
#[CoversClass(TagsTrait::class)]
#[CoversClass(SetupAttributeTrait::class)]
#[UsesClass(TagMetadataResolver::class)]
class TagTest extends TestCase
{
    public function testTagsByBindTag(): void
    {
        $mockParams = $this->createMock(SourceParametersMutableInterface::class);
        $mockParams->method('resolveValue')
            ->willReturnMap([
                ['getTaggedPriority', 'getTaggedPriority'],
                [[], ['exclude.compile' => true]],
            ])
        ;

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('parameters')->willReturn($mockParams);

        $def = (new DiDefinitionAutowire(TaggedClassBindTagOne::class))
            ->bindTag('tags.handler-one', ['priority.method' => 'getTaggedPriority'])
            ->bindTag('tags.handler-two', ['exclude.compile' => true], priority: 1000)
            ->bindTag('tags.handler-three')
            ->setContainer($mockContainer)
        ;

        $this->assertEquals(
            [
                'tags.handler-one' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, 'priority.method' => 'getTaggedPriority'],
                'tags.handler-two' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => 1000, 'exclude.compile' => true],
                'tags.handler-three' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null],
            ],
            $def->getTags()
        );

        $this->assertTrue($def->hasTag('tags.handler-one'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, 'priority.method' => 'getTaggedPriority'], $def->getTag('tags.handler-one'));
        $this->assertEquals(1000, $def->getTagPriority('tags.handler-one'));

        $this->assertTrue($def->hasTag('tags.handler-two'));
        $this->assertEquals(['priority' => 1000, 'exclude.compile' => true], $def->getTag('tags.handler-two'));
        $this->assertEquals(1000, $def->getTagPriority('tags.handler-two'));

        $context = new TagMetadataResolver($mockParams, 'getTaggedPriority');
        $this->assertEquals(1000, $def->getTagPriority('tags.handler-three', $context));
    }

    public function testTagsByPhpAttribute(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')->willReturn(
            new DiContainerConfig()
        );

        $def = new DiDefinitionAutowire(TaggedClassBindTagTwoDefault::class);
        $def->setContainer($mockContainer);

        $this->assertTrue($def->hasTag('tags.handlers.magic'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null], $def->getTag('tags.handlers.magic'));
        $this->assertNull($def->getTagPriority('tags.handlers.magic'));
        $this->assertEquals(['tags.handlers.magic' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null]], $def->getTags());
    }

    public function testTagsOverrideTagByPhpAttribute(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')->willReturn(
            new DiContainerConfig()
        );

        $def = (new DiDefinitionAutowire(TaggedClassBindTagTwoDefault::class))
            ->bindTag('tags.handlers.magic', ['exclude.compile' => true], priority: 100)
        ;
        $def->setContainer($mockContainer);

        $this->assertTrue($def->hasTag('tags.handlers.magic'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null], $def->getTag('tags.handlers.magic'));
        $this->assertEquals(0, $def->getTagPriority('tags.handlers.magic'));
        $this->assertEquals(['tags.handlers.magic' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null]], $def->getTags());
    }

    public function testTagsByPhpAttributes(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')->willReturn(
            new DiContainerConfig()
        );

        $def = (new DiDefinitionAutowire(TaggedClassBindTagTwo::class))
            ->bindTag('tags.security')
        ;
        $def->setContainer($mockContainer);

        $this->assertTrue($def->hasTag('tags.security'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null], $def->getTag('tags.security'));
        $this->assertNull($def->getTagPriority('tags.security'));

        $this->assertTrue($def->hasTag('tags.handlers.one'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => 100, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null, 'validated' => true], $def->getTag('tags.handlers.one'));
        $this->assertEquals(100, $def->getTagPriority('tags.handlers.one'));

        $this->assertTrue($def->hasTag('tags.validator.two'));
        $this->assertEquals([DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null, 'login' => 'required|min:5'], $def->getTag('tags.validator.two'));
        $this->assertEquals(0, $def->getTagPriority('tags.validator.two'));

        $this->assertEquals(
            [
                'tags.security' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null],
                'tags.handlers.one' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => 100, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null, 'validated' => true],
                'tags.validator.two' => [DiTaggedDefinitionInterface::TAG_PRIORITY_KEY => null, DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => null, 'login' => 'required|min:5'],
            ],
            $def->getTags()
        );
    }

    public function testTagsByPhpAttributesAndUnsetUseAttribute(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')->willReturn(
            new DiContainerConfig()
        );

        $def = (new DiDefinitionAutowire(TaggedClassBindTagTwo::class))
            ->bindTag('tags.security')
        ;
        $def->setContainer($mockContainer);

        $this->assertTrue($def->hasTag('tags.security'));
        $this->assertTrue($def->hasTag('tags.handlers.one'));
        $this->assertTrue($def->hasTag('tags.validator.two'));
    }

    #[DataProvider('dataProviderPriorityTagMethodWrongType')]
    public function testGetPriorityByPriorityTagMethodWrongType(mixed $priorityTagMethod): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $def = (new DiDefinitionAutowire(TaggedClassBindTagOne::class))
            ->bindTag('tags.handler-one', [DiTaggedObjectDefinitionInterface::TAG_PRIORITY_METHOD_KEY => $priorityTagMethod])
            ->setContainer($mockContainer)
        ;

        $def->getTagPriority('tags.handler-one');
    }

    public static function dataProviderPriorityTagMethodWrongType(): Generator
    {
        yield 'empty string' => [''];

        yield 'string with spaces' => ['   '];
    }

    #[DataProvider('dataProviderPriorityTagMethodByOptionsWrongType')]
    public function testGetPriorityByPriorityTagMethodByOptionsWrongType(array $options): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The priority method must be a non-empty string');

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $def = (new DiDefinitionAutowire(TaggedClassBindTagOne::class))
            ->bindTag('tags.handler-one', options: $options)
            ->setContainer($mockContainer)
        ;

        $def->getTagPriority('tags.handler-one');
    }

    public static function dataProviderPriorityTagMethodByOptionsWrongType(): Generator
    {
        yield 'array' => [['priority.method' => ['method']]];

        yield 'boolean' => [['priority.method' => true]];

        yield 'stdClass' => [['priority.method' => new stdClass()]];
    }

    public function testGetPriorityByDefaultPriorityTagMethodSuccess(): void
    {
        $mockParameters = $this->createMock(SourceParametersMutableInterface::class);
        $mockParameters->method('resolveValue')
            ->willReturnMap([
                ['getTaggedPriority', 'getTaggedPriority'],
                [[], []],
            ])
        ;

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('parameters')->willReturn($mockParameters);

        $def = (new DiDefinitionAutowire(TaggedClassBindTagOne::class))
            ->bindTag('tags.handler-one')
            ->setContainer($mockContainer)
        ;

        $context = new TagMetadataResolver($mockParameters, 'getTaggedPriority');

        $this->assertEquals(1000, $def->getTagPriority('tags.handler-one', $context));
    }

    public function testGetPriorityByDefaultPriorityTagMethodFailIsRequiredFalse(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $def = (new DiDefinitionAutowire(TaggedClassBindTagOne::class))
            ->bindTag('tags.handler-one')
            ->setContainer($mockContainer)
        ;

        $this->assertNull($def->getTagPriority('tags.handler-one', ['priority.default_method' => 'getTaggedPriorityNonExist']));
    }

    #[DataProvider('dataProviderWrongReturnType')]
    public function testWrongReturnType(string $class, string $method): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $def = (new DiDefinitionAutowire($class))
            ->bindTag('tags.handler-one', options: ['priority.method' => $method])
            ->setContainer($mockContainer)
        ;

        $def->getTagPriority('tags.handler-one');
    }

    public static function dataProviderWrongReturnType(): Generator
    {
        yield 'array return' => [TaggedClassBindTagOne::class, 'getTaggedPriorityReturnArray'];

        yield 'wrong union type return' => [TaggedClassBindTagOne::class, 'getTaggedPriorityReturnUnionWrong'];
    }

    public function testGetTagWithoutSetContainer(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot check exist tag "tags.handler-one" on class');

        (new DiDefinitionAutowire(new ReflectionClass(new class {})))
            ->bindTag('tags.handler-one')
            ->hasTag('tags.handler-one')
        ;
    }

    public function testGetTagOnWrongDefinition(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot get tag "tags.handler-one" on class');

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(
                new DiContainerConfig(
                    useAttribute: true,
                )
            )
        ;

        (new DiDefinitionAutowire(NoneExist::class))
            ->setContainer($container)
            ->bindTag('tags.handler-one')
            ->getTag('tags.handler-one')
        ;
    }

    public function testTagViaAutowire(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooMultiConfigSetup::class))
            ->setContainer($mockContainer)
        ;

        self::assertTrue($definition->hasTag('tags.foo'));
        self::assertCount(1, $definition->getTags());
    }

    public function testTagIsNullViaAutowire(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooMultiConfigSetup::class))
            ->setContainer($mockContainer)
        ;
        $definition->setContainerIdentifier('qux');

        self::assertTrue($definition->hasTag('tags.foo'));
        self::assertCount(1, $definition->getTags());
    }

    public function testTagEmptyViaAutowire(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooMultiConfigSetup::class))
            ->setContainer($mockContainer)
        ;
        $definition->setContainerIdentifier('foo');

        self::assertCount(0, $definition->getTags());
    }

    public function testTagOneViaAutowire(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooMultiConfigSetup::class))
            ->setContainer($mockContainer)
        ;
        $definition->setContainerIdentifier('bar');

        self::assertCount(1, $definition->getTags());
        self::assertTrue($definition->hasTag('tags.bar'));
    }

    public function testTagManyViaAutowire(): void
    {
        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooMultiConfigSetup::class))
            ->setContainer($mockContainer)
        ;
        $definition->setContainerIdentifier('baz');

        self::assertCount(2, $definition->getTags());
        self::assertTrue($definition->hasTag('tags.baz'));
        self::assertTrue($definition->hasTag('tags.qux'));
    }

    public function testUniqueIdParameterInAutowireAttr(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot get tags on class');

        $mockContainer = $this->createMock(DiContainerInterface::class);
        $mockContainer->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(FooConfigureAutowireAttr::class))
            ->setContainer($mockContainer)
        ;

        $definition->getTags();
    }

    #[DataProvider('dataProviderReadTagPriorityBoundConfigurations')]
    public function testReadTagPriorityBoundConfiguration(string $class, ?string $id, ?AutowirePriorityBoundConfiguration $priorityBoundConfig, array $expectTags): void
    {
        $def = new DiDefinitionAutowire($class, priorityBoundConfiguration: $priorityBoundConfig);

        if (null !== $id) {
            $def->setContainerIdentifier($id);
        }

        $tags = $def->getTagsByAttribute();

        self::assertEquals($expectTags, array_keys($tags));
    }

    public static function dataProviderReadTagPriorityBoundConfigurations(): Generator
    {
        $class = new
            #[Tag('tags.on_class.one')]
            #[Tag('tags.on_class.two')]
            #[Autowire('foo', tags: [new Tag('tags.foo.one'), new Tag('tags.foo.two')])]
        class {};

        yield [
            $class::class,
            null,
            null,
            ['tags.on_class.one', 'tags.on_class.two'],
        ];

        yield [
            $class::class,
            null,
            new AutowirePriorityBoundConfiguration([], [], tags: null, resetter: false),
            ['tags.on_class.one', 'tags.on_class.two'],
        ];

        yield [
            $class::class,
            null,
            new AutowirePriorityBoundConfiguration([], [], tags: [], resetter: false),
            [],
        ];

        yield [
            $class::class,
            'foo',
            null,
            ['tags.foo.one', 'tags.foo.two'],
        ];

        yield [
            $class::class,
            $class::class,
            null,
            ['tags.on_class.one', 'tags.on_class.two'],
        ];

        yield [
            $class::class,
            null,
            null,
            ['tags.on_class.one', 'tags.on_class.two'],
        ];

        yield [
            $class::class,
            null,
            new AutowirePriorityBoundConfiguration([], [], tags: new Tag('tags.priority.one'), resetter: false),
            ['tags.priority.one'],
        ];
    }
}
