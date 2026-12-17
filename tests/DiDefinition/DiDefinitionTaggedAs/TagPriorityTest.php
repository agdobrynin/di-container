<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Generator;
use Kaspi\DiContainer\DiDefinition\Tags\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterCallCircularException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Parameters\AbstractSourceParameters;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\Parameters\SourceParameterItem;
use Kaspi\DiContainer\Traits\TagsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @internal
 */
#[CoversClass(TagsTrait::class)]
#[CoversClass(ParameterNotFoundException::class)]
#[CoversClass(ParameterCallCircularException::class)]
#[CoversClass(TagsException::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(SourceParameterItem::class)]
#[UsesClass(NotFoundException::class)]
class TagPriorityTest extends TestCase
{
    #[DataProvider('dataProviderPriorityWithPlaceholder')]
    public function testResolveContainerPlaceHolderOnNonObjectDefinition(int|string|null $priority, int|string|null $expected, mixed $context = null): void
    {
        $class = new class {
            use TagsTrait;
        };

        $class->bindTag('foo', ['priority' => -8000], $priority);

        self::assertEquals($expected, $class->getTagPriority('foo', $context));
    }

    public static function dataProviderPriorityWithPlaceholder(): Generator
    {
        $containerParameters = new ImmediateSourceParameters([
            'foo.string' => 'lorem ipsum',
            'foo.int_link' => '{foo.int}',
            'foo.int' => 8,
            'foo.null' => null,
        ]);

        $context = new TagMetadataResolver($containerParameters, null, 'foo');

        yield 'without context' => [
            'priority' => '{params.bar}',
            'expected' => '{params.bar}',
            'context' => null,
        ];

        yield 'with context - resolve as string' => [
            'priority' => '{foo.string}',
            'expected' => 'lorem ipsum',
            'context' => $context,
        ];

        yield 'with context - resolve as int' => [
            'priority' => '{foo.int_link}',
            'expected' => 8,
            'context' => $context,
        ];

        yield 'with context - resolve as null' => [
            'priority' => '{foo.null}',
            'expected' => null,
            'context' => $context,
        ];

        yield 'with context - as-is from null to null' => [
            'priority' => null,
            'expected' => null,
            'context' => $context,
        ];

        yield 'with context - priority as space character' => [
            'priority' => ' ',
            'expected' => ' ',
            'context' => $context,
        ];
    }

    public function testUnsupportedPriorityOnNonObjectDefinition(): void
    {
        $class = new class {
            use TagsTrait;

            public function __construct()
            {
                $this->tags['foo'] = ['priority' => new stdClass()];
            }
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The priority for tag "foo" must be a non-empty string, an integer, or null, got type "stdClass".');

        $class->getTagPriority('foo');
    }

    #[DataProvider('dataProviderPlaceholderInPriorityFailed')]
    public function testPlaceholderInPriorityOnNonObjectDefinitionFailed(string $priority, mixed $context): void
    {
        $class = new class {
            use TagsTrait;
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('Cannot resolve placeholder "'.$priority.'" for the priority of the container entry with identifier "foo" and tag "foo".');

        $class->bindTag('foo', priority: $priority);
        $class->getTagPriority('foo', $context);
    }

    public static function dataProviderPlaceholderInPriorityFailed(): Generator
    {
        $containerParameters = new ImmediateSourceParameters([
            'foo.string' => '{foo.undefined}',
            'foo.circular' => '{foo.circular_1}',
            'foo.circular_1' => '{foo.circular}',
            'foo.fail_concatenate' => '{param.str}_{param.array},',
            'param.str' => 'lorem ipsum',
            'param.array' => [1, 2, 3],
            'param.unsupported' => new stdClass(),
        ]);

        $context = new TagMetadataResolver($containerParameters, null, 'foo');

        yield 'exist parameter has sub placeholder for undefined parameter' => [
            '{foo.string}',
            $context,
        ];

        yield 'circular reference' => [
            '{foo.circular}',
            $context,
        ];

        yield 'fail concatenate' => [
            '{foo.fail_concatenate}',
            $context,
        ];

        yield 'unsupported parameter type' => [
            '{param.unsupported}',
            $context,
        ];
    }

    #[DataProvider('dataProviderPlaceholderUnsupportedResolvedType')]
    public function testPlaceholderInPriorityOnNonObjectDefinitionUnsupportedResolvedType(string $priority, mixed $context, string $gotType): void
    {
        $class = new class {
            use TagsTrait;
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "foo" has an invalid resolved priority for tag "foo". The priority value (represented by the placeholder "'.$priority.'") must be a non-empty string, an integer, or null, got '.$gotType);

        $class->bindTag('foo', priority: $priority);
        $class->getTagPriority('foo', $context);
    }

    public static function dataProviderPlaceholderUnsupportedResolvedType(): Generator
    {
        $containerParameters = new ImmediateSourceParameters([
            'foo.enum' => FooEnum::Bar,
            'foo.bool' => true,
            'foo.empty-string' => '',
        ]);

        $context = new TagMetadataResolver($containerParameters, null, 'foo');

        yield 'placeholder resolved as ENUM' => [
            '{foo.enum}',
            $context,
            'type "'.FooEnum::class.'"',
        ];

        yield 'placeholder resolved as bool' => [
            '{foo.bool}',
            $context,
            'type "bool"',
        ];

        yield 'placeholder resolved as empty string' => [
            '{foo.empty-string}',
            $context,
            'an empty string',
        ];
    }
}

enum FooEnum
{
    case Bar;
    case Baz;
}
