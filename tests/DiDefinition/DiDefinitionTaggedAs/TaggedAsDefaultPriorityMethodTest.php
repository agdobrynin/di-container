<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Generator;
use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Tag;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DTO\TaggedAsItem;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException;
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
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\DefaultPriorityMethodWrong\Baz;
use Tests\DiDefinition\DiDefinitionTaggedAs\Fixtures\DefaultPriorityMethodWrong\Foo;

use function Kaspi\DiContainer\diAutowire;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversClass(AttributeReader::class)]
#[CoversClass(Tag::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversClass(TagsTrait::class)]
#[CoversClass(TaggedAsItem::class)]
#[CoversClass(TagsException::class)]
#[CoversClass(TagDefaultMethodsResolver::class)]
#[CoversClass(DiDefinitionTaggedAsException::class)]
#[CoversClass(ExceptionValueFormatter::class)]
#[CoversClass(Helper::class)]
#[UsesClass(TagMetadataResolver::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(ParameterNotFoundException::class)]
#[UsesClass(ParameterCallCircularException::class)]
#[UsesClass(SourceParameterItem::class)]
class TaggedAsDefaultPriorityMethodTest extends TestCase
{
    /**
     * @param DiDefinitionAutowire[] $definitions
     */
    #[DataProvider('dataProviderDefaultPriorityMethodWrongWithPhpAttribute')]
    public function testGetDefaultPriorityMethodWrongWithPhpAttribute(string $tagName, array $definitions, string $method): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The default priority method returned an unexpected value');

        $params = new ImmediateSourceParameters();

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('getConfig')->willReturn(
            new DiContainerConfig(
                useAttribute: true,
            )
        );
        $container->method('parameters')->willReturn($params);

        $container->method('findTaggedDefinitions')
            ->with($tagName)
            ->willReturnCallback(function () use ($definitions, $container) {
                foreach ($definitions as $definition) {
                    yield $definition->getIdentifier() => $definition->setContainer($container);
                }
            })
        ;

        $t = new DiDefinitionTaggedAs($tagName, isLazy: false, priorityDefaultMethod: $method);
        $t->resolve($container);
    }

    public static function dataProviderDefaultPriorityMethodWrongWithPhpAttribute(): Generator
    {
        yield 'return object' => [
            'tags.bat',
            [
                new DiDefinitionAutowire(Foo::class),
                new DiDefinitionAutowire(Baz::class),
            ],
            'getPriorityDefaultOne',
        ];

        yield 'return array' => [
            'tags.bat',
            [
                diAutowire(Foo::class),
                diAutowire(Baz::class),
            ],
            'getPriorityDefaultTwo',
        ];
    }

    /**
     * @param DiDefinitionAutowire[] $definitions
     */
    #[DataProvider('dataProviderDefaultPriorityMethodWrong')]
    public function testGetDefaultPriorityMethodWrong(string $tagName, array $definitions, string $method): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The default priority method returned an unexpected value');

        // Php attribute disabled.
        $container = $this->createMock(DiContainerInterface::class);
        $params = new ImmediateSourceParameters();
        $container->method('parameters')->willReturn($params);

        $container->method('findTaggedDefinitions')
            ->with($tagName)
            ->willReturnCallback(function () use ($definitions, $container) {
                foreach ($definitions as $definition) {
                    yield $definition->getIdentifier() => $definition->setContainer($container);
                }
            })
        ;

        $t = new DiDefinitionTaggedAs($tagName, isLazy: false, priorityDefaultMethod: $method);
        $t->resolve($container);
    }

    public static function dataProviderDefaultPriorityMethodWrong(): Generator
    {
        yield 'return object' => [
            'tags.baz',
            [
                diAutowire(Foo::class)
                    ->bindTag('tags.foo'),
                diAutowire(Baz::class)
                    ->bindTag(
                        'tags.baz',
                        options: [
                            // This metadata will be replaced in DiDefinitionTaggedAs
                            'priority.default_method' => 'getPriorityDefaultTwo',
                        ]
                    ),
            ],
            'getPriorityDefaultOne',
        ];

        yield 'return array' => [
            'tags.baz',
            [
                diAutowire(Foo::class)
                    ->bindTag('tags.foo'),
                diAutowire(Baz::class)
                    ->bindTag('tags.baz'),
            ],
            'getPriorityDefaultTwo',
        ];
    }

    #[TestWith(['{method}', [], 'a container parameter was not found.'])]
    #[TestWith(['{method}', ['method' => '{foo}', 'foo' => '{method}'], 'an error occurred while resolving a container parameter.'])]
    #[TestWith(['{method}', ['method' => new stdClass()], 'an error occurred while resolving a container parameter.'])]
    #[TestWith(['{method}', ['method' => true], 'the $priorityDefaultMethod parameter must be a valid PHP method name, got true.'])]
    #[TestWith(['{method}', ['method' => ''], 'the $priorityDefaultMethod parameter must be a valid PHP method name, got empty string.'])]
    #[TestWith(['{method}', ['method' => '{foo}', 'foo' => '   '], 'the $priorityDefaultMethod parameter must be a valid PHP method name, got whitespace string (length: 3).'])]
    public function testInvalidDefaultPriorityMethodViaPlaceholder(string $method, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $container = $this->createMock(DiContainerInterface::class);
        $container->method('parameters')->willReturn(new ImmediateSourceParameters($params));

        $container->method('findTaggedDefinitions')
            ->with('foo')
            ->willReturn([
                diAutowire(Foo::class),
            ])
        ;

        $t = new DiDefinitionTaggedAs('foo', isLazy: false, priorityDefaultMethod: $method);
        $t->resolve($container);
    }
}
