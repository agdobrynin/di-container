<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Generator;
use Kaspi\DiContainer\DTO\TagMetadataResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\TagsException;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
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

use function spl_object_id;

/**
 * @internal
 */
#[CoversClass(TagsTrait::class)]
#[CoversClass(ParameterNotFoundException::class)]
#[CoversClass(ParameterCallCircularException::class)]
#[CoversClass(TagsException::class)]
#[CoversClass(ExceptionValueFormatter::class)]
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

        $context = new TagMetadataResolver($containerParameters, false, 'foo');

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
        $priority = new stdClass();
        $priority->foo = 'bar';
        $priority->bar = 'baz';
        $priority->bat = 'qux';
        $priority->qux = 'quuz';
        $priority->quuz = 'bars';
        $priority->bars = 'foos';

        $class = new class($priority) {
            use TagsTrait;

            public function __construct($priority)
            {
                $this->tags['foo'] = ['priority' => $priority];
            }
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The priority for tag "foo" must be a non-empty string, an integer, or null, got \stdClass#'.spl_object_id($priority).' {foo: "bar", bar: "baz", bat: "qux", qux: "quuz", quuz: "bars", ... (1 more)}.');

        $class->getTagPriority('foo');
    }

    #[DataProvider('dataProviderPlaceholderInPriorityFailed')]
    public function testPlaceholderInPriorityOnNonObjectDefinitionFailed(string $priority, mixed $context, string $expectCauseBy): void
    {
        $class = new class {
            use TagsTrait;
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "services.foo" and tag "foo" has an invalid priority: '.$expectCauseBy);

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

        $context = new TagMetadataResolver($containerParameters, false, 'services.foo');

        yield 'exist parameter has sub placeholder for undefined parameter' => [
            '{foo.string}',
            $context,
            'a container parameter was not found.',
        ];

        yield 'circular reference' => [
            '{foo.circular}',
            $context,
            'an error occurred while resolving a container parameter.',
        ];

        yield 'fail concatenate' => [
            '{foo.fail_concatenate}',
            $context,
            'an error occurred while resolving a container parameter.',
        ];

        yield 'unsupported parameter type' => [
            '{param.unsupported}',
            $context,
            'an error occurred while resolving a container parameter.',
        ];
    }

    #[DataProvider('dataProviderPlaceholderUnsupportedResolvedType')]
    public function testPlaceholderInPriorityOnNonObjectDefinitionUnsupportedResolvedType(string $priority, mixed $context, string $gotType): void
    {
        $class = new class {
            use TagsTrait;
        };

        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage('The container entry with identifier "services.foo" and tag "foo" has an invalid priority: the priority must be a non-empty string, an integer, or null, got '.$gotType);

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

        $context = new TagMetadataResolver($containerParameters, false, 'services.foo');

        yield 'placeholder resolved as ENUM' => [
            '{foo.enum}',
            $context,
            '\Tests\DiDefinition\DiDefinitionTaggedAs\FooEnum::Bar',
        ];

        yield 'placeholder resolved as bool' => [
            '{foo.bool}',
            $context,
            'true',
        ];

        yield 'placeholder resolved as empty string' => [
            '{foo.empty-string}',
            $context,
            'empty string',
        ];

        yield 'priority is empty string' => [
            '',
            $context,
            'empty string',
        ];
    }
}

enum FooEnum
{
    case Bar;
    case Baz;
}
