<?php

declare(strict_types=1);

namespace Tests\Tag;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionRuntime;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\ExceptionTrait;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Parameters\AbstractSourceParameters;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\Parameters\SourceParameterItem;
use Kaspi\DiContainer\Traits\TagsOnObjectDefinitionTrait;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

/**
 * @internal
 */
#[CoversClass(TagsOnObjectDefinitionTrait::class)]
#[CoversClass(ExceptionTrait::class)]
#[CoversClass(TagsException::class)]
#[CoversClass(Helper::class)]
#[CoversClass(ExceptionValueFormatter::class)]
#[UsesClass(DiDefinitionRuntime::class)]
#[UsesClass(DiDefinitionAutowire::class)]
#[UsesClass(TagMetadataResolver::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(TagsTrait::class)]
#[UsesClass(ParameterCallCircularException::class)]
#[UsesClass(SourceParameterItem::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(ParameterNotFoundException::class)]
#[UsesClass(AttributeReader::class)]
#[UsesClass(DiContainerConfig::class)]
#[UsesClass(Autowire::class)]
#[UsesClass(Tag::class)]
class TagPriorityMethodTest extends TestCase
{
    public function testResolveMetadataUnsupportedValueViaBindTagIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Foo" and tag "foo" has invalid metadata: an error occurred while resolving a container parameter.');

        // ❌
        $metadata = [new stdClass(), TAG_PRIORITY_METHOD => 'getPriority'];

        $definition = (new DiDefinitionRuntime(Fixtures\Foo::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters(), false, Fixtures\Foo::class);
        $definition->getTagPriority('foo', $context);
    }

    public function testResolveMetadataUnsupportedValueViaAttributeIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Bar" and tag "bar1" has invalid metadata: an error occurred while resolving a container parameter.');

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters(), false, Fixtures\Bar::class);
        $definition->getTagPriority('bar1', $context);
    }

    public function testResolveMetadataCircularReferenceParamViaBindTagIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Foo" and tag "foo" has invalid metadata: an error occurred while resolving a container parameter.');

        // ❌
        $metadata = ['v' => '{param1}', TAG_PRIORITY_METHOD => 'getPriority'];
        $params = new ImmediateSourceParameters(['param1' => '{param2}', 'param2' => '{param1}']);

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Foo::class);
        $definition->getTagPriority('foo', $context);
    }

    public function testResolveMetadataCircularReferenceParamViaAttributeIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Bar" and tag "bar2" has invalid metadata: an error occurred while resolving a container parameter.');

        // ❌
        $params = new ImmediateSourceParameters(['param1' => '{param2}', 'param2' => '{param1}']);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Bar::class);
        $definition->getTagPriority('bar2', $context);
    }

    public function testResolveMetadataParamNotFoundViaBindTagIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Foo" and tag "foo" has invalid metadata: a container parameter was not found.');

        // ❌
        $metadata = ['v' => '{param1}', TAG_PRIORITY_METHOD => 'getPriority'];
        $params = new ImmediateSourceParameters();

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Foo::class);
        $definition->getTagPriority('foo', $context);
    }

    public function testResolveMetadataParamNotFoundViaAttributeIsInvalid(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "Tests\Tag\Fixtures\Bar" and tag "bar3" has invalid metadata: a container parameter was not found.');

        $params = new ImmediateSourceParameters();

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Bar::class);
        $definition->getTagPriority('bar3', $context);
    }

    #[TestWith([
        ['priority_method' => true],
        'the value for the priority method must be a valid PHP method name, got true.',
    ])]
    #[TestWith([
        ['priority_method' => ''],
        'the value for the priority method must be a valid PHP method name, got empty string.',
    ])]
    #[TestWith([
        ['priority_method' => '  '],
        'the value for the priority method must be a valid PHP method name, got whitespace string (length: 2).',
    ])]
    #[TestWith([
        ['priority_method' => "\u{00A0} "],
        'the value for the priority method must be a valid PHP method name, got whitespace string (length: 2).',
    ])]
    #[TestWith([
        ['priority_method' => '123method'],
        'the value for the priority method must be a valid PHP method name, got string "123method".',
    ])]
    #[TestWith([
        ['priority_method' => "\0method\t"],
        'the value for the priority method must be a valid PHP method name, got string "\0method\t".',
    ])]
    public function testResolveGetPriorityMethodViaBindTagIsInvalid(array $paramsSrc, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        // ❌
        $metadata = [TAG_PRIORITY_METHOD => '{priority_method}'];
        $params = new ImmediateSourceParameters($paramsSrc);

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Foo::class);
        $definition->getTagPriority('foo', $context);
    }

    #[TestWith([
        ['priority_method' => true],
        'the value for the priority method must be a valid PHP method name, got true.',
    ])]
    #[TestWith([
        ['priority_method' => ''],
        'the value for the priority method must be a valid PHP method name, got empty string.',
    ])]
    #[TestWith([
        ['priority_method' => '  '],
        'the value for the priority method must be a valid PHP method name, got whitespace string (length: 2).',
    ])]
    #[TestWith([
        ['priority_method' => '123method'],
        'the value for the priority method must be a valid PHP method name, got string "123method".',
    ])]
    public function testResolveGetPriorityMethodViaAttributeIsInvalid(array $paramsSrc, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters($paramsSrc);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, Fixtures\Bar::class);
        $definition->getTagPriority('bar4', $context);
    }

    #[TestWith([
        Fixtures\Foo::class,
        ['priority_method' => 'getPriorityNonStatic'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Foo::getPriorityNonStatic".',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        ['priority_method' => 'getPriorityStaticProtected'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Foo::getPriorityStaticProtected".',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        ['priority_method' => 'undefinedMethod'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Foo::undefinedMethod".',
    ])]
    public function testPriorityMethodNotCallableViaBidTag(string $class, array $paramsSrc, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage.' The value for the priority method was passed via the "priority.method" key in the $options parameter of "bindTag()".');

        $params = new ImmediateSourceParameters($paramsSrc);

        $metadata = [TAG_PRIORITY_METHOD => '{priority_method}'];

        $definition = (new DiDefinitionAutowire($class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority('foo', $context);
    }

    #[TestWith([
        Fixtures\Bar::class,
        ['priority_method' => 'getPriorityNonStatic'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Bar::getPriorityNonStatic".',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        ['priority_method' => 'getPriorityStaticProtected'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Bar::getPriorityStaticProtected".',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        ['priority_method' => 'undefinedMethod'],
        'method must exist and be public and static, got callable string "Tests\Tag\Fixtures\Bar::undefinedMethod".',
    ])]
    public function testPriorityMethodNotCallableViaAttribute(string $class, array $paramsSrc, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage.' The value for the priority method was passed via the $priorityMethod parameter of the "Kaspi\DiContainer\Attributes\Tag" attribute.');

        $params = new ImmediateSourceParameters($paramsSrc);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority('bar5', $context);
    }

    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityUnexpectedVal', 'typeVal' => true],
        '"Tests\Tag\Fixtures\Foo::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, true returned.',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityUnexpectedVal', 'typeVal' => [1, 2, 3]],
        '"Tests\Tag\Fixtures\Foo::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, [1, 2, 3] returned.',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityUnexpectedVal', 'typeVal' => ''],
        '"Tests\Tag\Fixtures\Foo::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, empty string returned.',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityUnexpectedVal'],
        '"Tests\Tag\Fixtures\Foo::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, object(\stdClass) returned.',
    ])]
    public function testPriorityMethodReturnUnexpectedTypeViaBidTag(string $class, array $metadata, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters();

        $definition = (new DiDefinitionAutowire($class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority('foo', $context);
    }

    #[TestWith([
        Fixtures\Bar::class,
        'bar6',
        '"Tests\Tag\Fixtures\Bar::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, true returned.',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        'bar7',
        '"Tests\Tag\Fixtures\Bar::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, [1, 2, 3] returned.',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        'bar8',
        '"Tests\Tag\Fixtures\Bar::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, empty string returned.',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        'bar9',
        '"Tests\Tag\Fixtures\Bar::getPriorityUnexpectedVal()" must return a non-empty string, an integer, or null, object(\stdClass) returned.',
    ])]
    public function testPriorityMethodReturnUnexpectedTypeViaAttribute(string $class, string $tag, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters();

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority($tag, $context);
    }

    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityWithArgumentError'],
        'cannot invoke the priority method "Tests\Tag\Fixtures\Foo::getPriorityWithArgumentError()".',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriorityWithInternalError'],
        'cannot invoke the priority method "Tests\Tag\Fixtures\Foo::getPriorityWithInternalError()".',
    ])]
    public function testPriorityMethodArgumentErrorTypeViaBidTag(string $class, array $metadata, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters();

        $definition = (new DiDefinitionAutowire($class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority('foo', $context);
    }

    #[TestWith([
        Fixtures\Bar::class,
        'bar10',
        'cannot invoke the priority method "Tests\Tag\Fixtures\Bar::getPriorityWithArgumentError()".',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        'bar11',
        'cannot invoke the priority method "Tests\Tag\Fixtures\Bar::getPriorityWithInternalError()".',
    ])]
    public function testPriorityMethodArgumentErrorTypeViaAttribute(string $class, string $tag, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters();

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver($params, false, $class);
        $definition->getTagPriority($tag, $context);
    }

    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => '{foo}', 'int' => true],
        ['foo' => '{bar}', 'bar' => 'get{baz}', 'baz' => 'Priority'],
        1,
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => 'getPriority', 'str' => true],
        [],
        'group:001',
    ])]
    #[TestWith([
        Fixtures\Foo::class,
        [TAG_PRIORITY_METHOD => '{foo}', 'foo' => 'bar', 'baz' => true],
        ['foo' => '{bar}', 'bar' => 'get{baz}', 'baz' => 'Priority'],
        null,
    ])]
    public function testPriorityMethodSuccessViaBidTag(string $class, array $metadata, array $params, int|string|null $expectPriority): void
    {
        $definition = (new DiDefinitionAutowire($class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters($params), false, $class);

        $priority = $definition->getTagPriority('foo', $context);

        self::assertEquals($expectPriority, $priority);
    }

    #[TestWith([
        Fixtures\Bar::class,
        [],
        'bar01',
        1,
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        ['part_name' => 'get{baz}', 'baz' => 'Priority'],
        'bar02',
        'group:002',
    ])]
    #[TestWith([
        Fixtures\Bar::class,
        ['part_name' => 'get{baz}', 'baz' => 'Priority'],
        'bar03',
        null,
    ])]
    public function testPriorityMethodSuccessViaAttribute(string $class, array $params, string $tag, int|string|null $expectPriority): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters($params), false, $class);

        $priority = $definition->getTagPriority($tag, $context);

        self::assertEquals($expectPriority, $priority);
    }

    public function testPriorityMethodNotFoundWithoutContextViaBindTag(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage(
            'The priority method must exist and be public and static for tag "foo", '
            .'got callable string "Tests\Tag\Fixtures\Foo::undefinedMethod".'
        );

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: [TAG_PRIORITY_METHOD => 'undefinedMethod'])
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority('foo');
    }

    public function testPriorityMethodCannotInvokeWithoutContextViaBindTag(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot invoke the priority method "Tests\Tag\Fixtures\Foo::getPriorityWithArgumentError()" for tag "foo".');

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: [TAG_PRIORITY_METHOD => 'getPriorityWithArgumentError'])
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority('foo');
    }

    public function testPriorityMethodNotFoundWithoutContextViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage(
            'The priority method must exist and be public and static for tag "bar12", '
            .'got callable string "Tests\Tag\Fixtures\Bar::undefinedMethod".'
        );

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority('bar12');
    }

    public function testPriorityMethodCannotInvokeWithoutContextViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot invoke the priority method "Tests\Tag\Fixtures\Bar::getPriorityWithArgumentError()" for tag "bar10".');

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire(Fixtures\Bar::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority('bar10');
    }

    public function testPriorityMethodCannotResolveFromPlaceholderViaBindTag(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('a container parameter was not found.');

        $definition = (new DiDefinitionAutowire(Fixtures\Foo::class))
            ->bindTag('foo', options: [TAG_PRIORITY_METHOD => '{placeholder}'])
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters(), false, Fixtures\Foo::class);

        $definition->getTagPriority('foo', $context);
    }

    public function testPriorityMethodCannotResolveFromPlaceholderViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('a container parameter was not found.');

        $class = new #[Tag('tag.foo', priorityMethod: '{placeholder}')] class {};

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver(new ImmediateSourceParameters(), false, $class::class);

        $definition->getTagPriority('tag.foo', $context);
    }

    public function testPriorityMethodCannotResolveMetadataViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('an error occurred while resolving a container parameter.');

        $class = new
        #[Tag(
            'tag.foo',
            options: [
                'foo' => [
                    'bar' => 'baz',
                    [
                        'qux' => 'quux',
                        'bat' => [
                            'foo' => [
                                'bar' => 'baz',
                            ],
                        ],
                    ],
                ],
                new stdClass(), 1, 2, 3, 4, 5, ],
            priorityMethod: '{placeholder}'
        )]
        class {
            public static function priorityMethod(): string
            {
                return 'foo';
            }
        };

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')
            ->willReturn(new DiContainerConfig(useAttribute: true))
        ;

        $definition = (new DiDefinitionAutowire($class::class))
            ->setContainer($container)
        ;

        $context = new TagMetadataResolver(
            new ImmediateSourceParameters(['placeholder' => 'priorityMethod']),
            false,
            $class::class
        );

        $definition->getTagPriority('tag.foo', $context);
    }
}
