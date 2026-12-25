<?php

declare(strict_types=1);

namespace Tests\Tag\DefaultPriorityMethod;

use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\ExceptionTrait;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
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
use Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod;
use Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod;

/**
 * @internal
 */
#[CoversClass(TagsOnObjectDefinitionTrait::class)]
#[CoversClass(ExceptionTrait::class)]
#[CoversClass(TagsException::class)]
#[CoversClass(ParameterNotFoundException::class)]
#[CoversClass(ParameterCallCircularException::class)]
#[CoversClass(ExceptionValueFormatter::class)]
#[UsesClass(DiDefinitionAutowire::class)]
#[UsesClass(Autowire::class)]
#[UsesClass(Tag::class)]
#[UsesClass(TagsTrait::class)]
#[UsesClass(TagMetadataResolver::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(AttributeReader::class)]
#[UsesClass(DiContainerConfig::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(SourceParameterItem::class)]
class TagPriorityViaPriorityDefaultMethodTest extends TestCase
{
    #[TestWith([
        null,
    ])]
    #[TestWith([
        new TagMetadataResolver(new ImmediateSourceParameters(), false, FooPriorityDefaultMethod::class),
    ])]
    #[TestWith([
        new TagMetadataResolver(new ImmediateSourceParameters(), 'anyPriorityDefault', FooPriorityDefaultMethod::class),
    ])]
    public function testPriorityDefaultMethodUndefinedViaBindTag(mixed $context): void
    {
        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo')
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        self::assertNull($definition->getTagPriority('foo', $context));
    }

    #[TestWith([
        'bar1',
        null,
    ])]
    #[TestWith([
        'bar1',
        new TagMetadataResolver(new ImmediateSourceParameters(), false, BarPriorityDefaultMethod::class),
    ])]
    #[TestWith([
        'bar1',
        new TagMetadataResolver(new ImmediateSourceParameters(), 'anyPriorityDefault', BarPriorityDefaultMethod::class),
    ])]
    public function testPriorityDefaultMethodUndefinedViaAttribute(string $tag, mixed $context): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        self::assertNull($definition->getTagPriority($tag, $context));
    }

    #[TestWith([
        ['foo' => 'bar1', 'foo2' => new stdClass()],
        [],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        ['foo' => '{bar}'],
        [],
        'has invalid metadata: a container parameter was not found.',
    ])]
    #[TestWith([
        ['foo' => '{bar}'],
        ['bar' => new stdClass()],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        ['foo' => '{bar}'],
        ['bar' => '{bar}'],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    public function testPriorityDefaultMethodInvalidMetadataViaBindTag(array $metadata, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority(
            'foo',
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefault', FooPriorityDefaultMethod::class)
        );
    }

    #[TestWith([
        'bar1',
        [],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        'bar2',
        [],
        'has invalid metadata: a container parameter was not found.',
    ])]
    #[TestWith([
        'bar2',
        ['bar' => new stdClass()],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        'bar2',
        ['bar' => '{bar}'],
        'has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    public function testPriorityDefaultMethodInvalidMetadataViaAttribute(string $tag, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority(
            $tag,
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefault', BarPriorityDefaultMethod::class)
        );
    }

    #[TestWith([
        ['typeVal' => true],
        [],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, "bool" returned.',
    ])]
    #[TestWith([
        ['typeVal' => '{foo}'],
        ['foo' => ''],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, an empty string returned.',
    ])]
    #[TestWith([
        ['typeVal' => 600.102],
        ['foo' => 1],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, "float" returned.',
    ])]
    #[TestWith([
        ['typeVal' => '{foo}'],
        ['foo' => [1, 2, 3]],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, "array" returned.',
    ])]
    public function testPriorityDefaultMethodUnexpectedReturnTypeViaBindTag(array $metadata, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority(
            'foo',
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefaultUnexpectedVal', FooPriorityDefaultMethod::class)
        );
    }

    #[TestWith([
        'bar2',
        ['bar' => [1, 2, 3]],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, "array" returned.',
    ])]
    #[TestWith([
        'bar2',
        ['bar' => ''],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, an empty string returned.',
    ])]
    #[TestWith([
        'bar2',
        ['bar' => true],
        '"Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod::getPriorityDefaultUnexpectedVal()" must return a non-empty string, an integer, or null, "bool" returned.',
    ])]
    public function testPriorityDefaultMethodUnexpectedReturnTypeViaAttribute(string $tag, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority(
            $tag,
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefaultUnexpectedVal', BarPriorityDefaultMethod::class)
        );
    }

    public function testPriorityDefaultMethodWithArgumentErrorViaBindTag(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('cannot invoke the default priority method "Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultWithArgumentError()".');

        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo')
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority(
            'foo',
            new TagMetadataResolver(new ImmediateSourceParameters([]), 'getPriorityDefaultWithArgumentError', FooPriorityDefaultMethod::class)
        );
    }

    public function testPriorityDefaultMethodWithInternalErrorViaBindTag(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('cannot invoke the default priority method "Tests\Tag\DefaultPriorityMethod\Fixtures\FooPriorityDefaultMethod::getPriorityDefaultWithInternalError()".');

        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo')
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $definition->getTagPriority(
            'foo',
            new TagMetadataResolver(new ImmediateSourceParameters([]), 'getPriorityDefaultWithInternalError', FooPriorityDefaultMethod::class)
        );
    }

    public function testPriorityDefaultMethodWithArgumentErrorViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('cannot invoke the default priority method "Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod::getPriorityDefaultWithArgumentError()".');

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority(
            'bar',
            new TagMetadataResolver(new ImmediateSourceParameters([]), 'getPriorityDefaultWithArgumentError', BarPriorityDefaultMethod::class)
        );
    }

    public function testPriorityDefaultMethodWithInternalErrorViaAttribute(): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('cannot invoke the default priority method "Tests\Tag\DefaultPriorityMethod\Fixtures\BarPriorityDefaultMethod::getPriorityDefaultWithInternalError()".');

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        $definition->getTagPriority(
            'bar',
            new TagMetadataResolver(new ImmediateSourceParameters([]), 'getPriorityDefaultWithInternalError', BarPriorityDefaultMethod::class)
        );
    }

    #[TestWith([['int' => '{bar}'], ['bar' => true], 1])]
    #[TestWith([['str' => 'ok'], [], 'group:001'])]
    #[TestWith([['str' => '{bar}'], ['bar' => '{baz}', 'baz' => null], null])]
    public function testPriorityDefaultMethodSuccessViaBindTag(array $metadata, array $params, int|string|null $expectPriority): void
    {
        $definition = (new DiDefinitionAutowire(FooPriorityDefaultMethod::class))
            ->bindTag('foo', options: $metadata)
            ->setContainer($this->createMock(DiContainerInterface::class))
        ;

        $priority = $definition->getTagPriority(
            'foo',
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefault', FooPriorityDefaultMethod::class)
        );

        self::assertEquals($expectPriority, $priority);
    }

    #[TestWith([['bar' => ['int' => true]], 1])]
    #[TestWith([['bar' => ['str' => 'ok']], 'group:001'])]
    #[TestWith([['bar' => '{baz}', 'baz' => null], null])]
    public function testPriorityDefaultMethodSuccessViaAttribute(array $params, int|string|null $expectPriority): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(new DiContainerConfig(useAttribute: true));

        $definition = (new DiDefinitionAutowire(BarPriorityDefaultMethod::class))
            ->setContainer($container)
        ;

        $priority = $definition->getTagPriority(
            'bar3',
            new TagMetadataResolver(new ImmediateSourceParameters($params), 'getPriorityDefault', BarPriorityDefaultMethod::class)
        );

        self::assertEquals($expectPriority, $priority);
    }
}
