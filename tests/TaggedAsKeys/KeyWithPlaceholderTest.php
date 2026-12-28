<?php

declare(strict_types=1);

namespace Tests\TaggedAsKeys;

use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\DiDefinitionValue;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\LazyDefinitionIterator;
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
use Tests\TaggedAsKeys\Fixtures\One;
use Tests\TaggedAsKeys\Fixtures\Three;
use Tests\TaggedAsKeys\Fixtures\Two;

/**
 * @internal
 */
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(DiDefinitionTaggedAsException::class)]
#[CoversClass(TagMetadataResolver::class)]
#[CoversClass(AbstractSourceParameters::class)]
#[CoversClass(TagDefaultMethodsResolver::class)]
#[UsesClass(DiDefinitionValue::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(TagsTrait::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(ParameterNotFoundException::class)]
#[UsesClass(SourceParameterItem::class)]
#[UsesClass(ParameterCallCircularException::class)]
#[UsesClass(DiDefinitionAutowire::class)]
#[UsesClass(TagsOnObjectDefinitionTrait::class)]
#[UsesClass(TaggedAsItem::class)]
#[UsesClass(LazyDefinitionIterator::class)]
#[UsesClass(ExceptionValueFormatter::class)]
#[UsesClass(Helper::class)]
class KeyWithPlaceholderTest extends TestCase
{
    #[TestWith([
        'key_of', ['key_of' => '{params.foo}'], new ImmediateSourceParameters(['params.foo' => 'x_id']), 'x_id',
    ])]
    #[TestWith([
        'key_of', ['key_of' => '{params.foo}'], new ImmediateSourceParameters(['params.foo' => '{partStr}{partNum}', 'partStr' => 'foo', 'partNum' => 123]), 'foo123',
    ])]
    public function testKeyFromMetadataAsPlaceholder(string $key, array $options, ImmediateSourceParameters $parameters, string $expectKey): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionValue('x'))
                ->bindTag('tags.foo', options: $options),
        ]);
        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', key: $key);

        self::assertArrayHasKey($expectKey, [...$def->resolve($container)]);
    }

    #[TestWith([
        'key_of', ['key_of' => 'self::getDefaultKey', 'v' => new stdClass()], new ImmediateSourceParameters(),
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        'key_of', ['key_of' => '{val1}'], new ImmediateSourceParameters(),
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: a container parameter was not found.',
    ])]
    #[TestWith([
        'key_of', ['key_of' => '{val1}'], new ImmediateSourceParameters(['val1' => '{val2}', 'val2' => '{val1}']),
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        'key_of', ['key_of' => '{val1}'], new ImmediateSourceParameters(['val1' => true]),
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata "key_of": the value must be a non-empty string, got true. The metadata "key_of" was resolved from placeholder "{val1}".',
    ])]
    public function testTagHasInvalidMetadata(string $key, array $options, ImmediateSourceParameters $parameters, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(Two::class))
                ->setContainer($container)
                ->bindTag('tags.foo', options: $options),
        ]);
        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', key: $key);
        [...$def->resolve($container)];
    }

    #[TestWith([
        'key_of', One::class, ['key_of' => '{method_key}'], new ImmediateSourceParameters(['method_key' => 'self::nonExistMethod']),
        'the method for getting the collection item identifier must exist and be public and static, got callable string "Tests\TaggedAsKeys\Fixtures\One::nonExistMethod". The metadata value was resolved from placeholder "{method_key}".',
    ])]
    #[TestWith([
        'key_of', One::class, ['key_of' => '{method_key}'], new ImmediateSourceParameters(['method_key' => 'self::getKeyFail']),
        'the method "Tests\TaggedAsKeys\Fixtures\One::getKeyFail()" must return a non-empty string, [\'ok\', \'yap\'] returned.',
    ])]
    #[TestWith([
        'key_of', One::class, ['key_of' => '{method_key}'], new ImmediateSourceParameters(['method_key' => 'self::getKeyAsEmptyStr']),
        'the method "Tests\TaggedAsKeys\Fixtures\One::getKeyAsEmptyStr()" must return a non-empty string, empty string returned.',
    ])]
    #[TestWith([
        'key_of', One::class, ['key_of' => '{method_key}'], new ImmediateSourceParameters(['method_key' => 'self::getKeyFail2']),
        'Cannot invoke the method "Tests\TaggedAsKeys\Fixtures\One::getKeyFail2()" for getting the collection item identifier on the container entry with identifier "id_foo" and tag "tags.foo".',
    ])]
    public function testInvalidGetKeyMethod(string $key, string $class, array $options, ImmediateSourceParameters $parameters, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire($class))
                ->bindTag('tags.foo', options: $options)
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', key: $key);
        [...$def->resolve($container)];
    }

    #[TestWith([
        'key_of', One::class, ['key_of' => '{method_key}'], new ImmediateSourceParameters(['method_key' => 'self::getKey']), 'something',
    ])]
    #[TestWith([
        'key_of', Three::class, ['key_of' => 'self::{foo_var}'], new ImmediateSourceParameters(['foo_var' => '{method_name}', 'method_name' => 'getKey']), 'service.three.method',
    ])]
    public function testGetKeyMethodAsPlaceholder(string $key, string $class, array $options, ImmediateSourceParameters $parameters, string $expectKey): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire($class))
                ->bindTag('tags.foo', options: $options)
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', key: $key);

        self::assertArrayHasKey($expectKey, [...$def->resolve($container)]);
    }

    #[TestWith([
        new ImmediateSourceParameters(), '{method_name}',
        'Cannot resolve the default method name for getting the collection item identifier from placeholder "{method_name}" for items with tag "tags.foo": a container parameter was not found.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['method_name' => '{foo}', 'foo' => '{method_name}']), '{method_name}',
        'Cannot resolve the default method name for getting the collection item identifier from placeholder "{method_name}" for items with tag "tags.foo": an error occurred while resolving a container parameter.',
    ])]
    public function testInvalidPlaceHolderForKeyDefaultMethod(ImmediateSourceParameters $parameters, string $keyDefaultMethod, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(One::class))
                ->bindTag('tags.foo')
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', keyDefaultMethod: $keyDefaultMethod);
        [...$def->resolve($container)];
    }

    #[TestWith([
        new ImmediateSourceParameters(['method_name' => true]), '{method_name}',
        'Cannot resolve the default method name for getting the collection item identifier from placeholder "{method_name}" for items with tag "tags.foo": the $keyDefaultMethod parameter must be a valid PHP method name, got true.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['method_name' => '']), '{method_name}',
        'the $keyDefaultMethod parameter must be a valid PHP method name, got empty string.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['method_name' => '    ']), '{method_name}',
        '$keyDefaultMethod parameter must be a valid PHP method name, got whitespace string (length: 4).',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['method_name' => '123MethodName']), '{method_name}',
        '$keyDefaultMethod parameter must be a valid PHP method name, got string "123MethodName".',
    ])]
    public function testInvalidTypeFromPlaceHolderForKeyDefaultMethod(ImmediateSourceParameters $parameters, string $keyDefaultMethod, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(One::class))
                ->bindTag('tags.foo')
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', keyDefaultMethod: $keyDefaultMethod);
        [...$def->resolve($container)];
    }

    #[TestWith([
        new ImmediateSourceParameters(), ['foo' => new stdClass()],
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(), ['foo' => '{bar}'],
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: a container parameter was not found.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['bar' => '{baz}', 'baz' => '{bar}']), ['foo' => '{bar}'],
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['bar' => 'ok_{baz}', 'baz' => true]), ['foo' => '{bar}'],
        'The container entry with identifier "id_foo" and tag "tags.foo" has invalid metadata: an error occurred while resolving a container parameter.',
    ])]
    public function testInvalidMetadataForKeyDefaultMethod(ImmediateSourceParameters $parameters, array $metadata, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(One::class))
                ->bindTag('tags.foo', $metadata)
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', keyDefaultMethod: 'getKey');
        [...$def->resolve($container)];
    }

    #[TestWith([
        new ImmediateSourceParameters(), 'getKeyFail',
        'the method "Tests\TaggedAsKeys\Fixtures\One::getKeyFail()" must return a non-empty string, [\'ok\', \'yap\'] returned.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(), 'getKeyAsEmptyStr',
        'the method "Tests\TaggedAsKeys\Fixtures\One::getKeyAsEmptyStr()" must return a non-empty string, empty string returned.',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(), 'getKeyFail2',
        'Cannot invoke the default method "Tests\TaggedAsKeys\Fixtures\One::getKeyFail2()"',
    ])]
    public function testUnexpectedValueOrErrorOfKeyDefaultMethod(ImmediateSourceParameters $parameters, string $keyDefaultMethod, string $expectedMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectedMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(One::class))
                ->bindTag('tags.foo')
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', keyDefaultMethod: $keyDefaultMethod);
        [...$def->resolve($container)];
    }

    #[TestWith([
        new ImmediateSourceParameters(['foo' => 'getKey']), '{foo}', 'something',
    ])]
    #[TestWith([
        new ImmediateSourceParameters(['foo' => '{bar}', 'bar' => 'getKey']), '{foo}', 'something',
    ])]
    public function testKeyDefaultMethodViaPlaceholder(ImmediateSourceParameters $parameters, string $keyDefaultMethod, string $expectKey): void
    {
        $container = $this->createMock(DiContainerInterface::class);
        $container->method('findTaggedDefinitions')->willReturn([
            'id_foo' => (new DiDefinitionAutowire(One::class))
                ->bindTag('tags.foo')
                ->setContainer($container),
        ]);

        $container->method('parameters')->willReturn($parameters);

        $def = new DiDefinitionTaggedAs('tags.foo', keyDefaultMethod: $keyDefaultMethod);

        self::assertArrayHasKey($expectKey, [...$def->resolve($container)]);

        // resole again

        $def->reset();

        self::assertArrayHasKey($expectKey, [...$def->resolve($container)]);
    }
}
