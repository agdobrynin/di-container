<?php

declare(strict_types=1);

namespace Tests\ValueFormatter;

use AllowDynamicProperties;
use ArrayIterator;
use Countable;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\SensitiveProperty;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use stdClass;
use Stringable;

use function spl_object_id;

/**
 * @internal
 */
#[CoversClass(ExceptionValueFormatter::class)]
final class ExceptionValueFormatterObjectTest extends TestCase
{
    public function testNamedClassHasLeadingBackslashAndOwnPropertiesOnly(): void
    {
        $child = new ChildServiceFixture();
        $id = spl_object_id($child);

        $actual = ExceptionValueFormatter::formatValue($child);

        self::assertEquals(
            '\Tests\ValueFormatter\ChildServiceFixture#'.$id.' {foo: "pub", protected bar: 42, private baz: true}',
            $actual
        );
    }

    public function testUninitializedTypedPropertiesAreDisplayedAsUninitialize(): void
    {
        $object = new UninitializedPropertiesFixture();
        $id = spl_object_id($object);

        $actual = ExceptionValueFormatter::formatValue($object);

        self::assertEquals(
            '\Tests\ValueFormatter\UninitializedPropertiesFixture#'.$id.' {uninitializedFoo: uninitialized, initialized: "ready", private uninitializedBar: uninitialized}',
            $actual
        );
    }

    public function testSensitiveParameterAttributeUnMasksUninitializedProperty(): void
    {
        $object = new SensitiveAttributeFixture('my-secret-pin');
        $id = spl_object_id($object);

        $actual = ExceptionValueFormatter::formatValue($object);

        self::assertEquals(
            '\Tests\ValueFormatter\SensitiveAttributeFixture#'.$id.' {private uninitializedSensitive: uninitialized, private customFieldName: "***", regularField: "visible"}',
            $actual
        );
    }

    public function testSensitiveParameterAttributeMasksInitProperty(): void
    {
        $object = new SensitiveAttributeFixture('my-secret-pin', secrect: 'qwerty');
        $id = spl_object_id($object);

        $actual = ExceptionValueFormatter::formatValue($object);

        self::assertEquals(
            '\Tests\ValueFormatter\SensitiveAttributeFixture#'.$id.' {private uninitializedSensitive: "***", private customFieldName: "***", regularField: "visible"}',
            $actual
        );
    }

    public function testPlainAnonymousClassFormatsSafelyWithoutNullBytesOrFullPath(): void
    {
        $line = __LINE__ + 1;
        $anon = new class {
            public string $name = 'test';
        };
        $id = spl_object_id($anon);

        $actual = ExceptionValueFormatter::formatValue($anon);

        self::assertEquals('class@anonymous(ExceptionValueFormatterObjectTest.php:'.$line.')#'.$id.' {name: "test"}', $actual);
    }

    public function testAnonymousClassExtendingParentFormatsWithParentClassName(): void
    {
        $line = __LINE__ + 1;
        $anon = new class extends BaseServiceFixture {
            public int $childProp = 7;
        };
        $id = spl_object_id($anon);

        $actual = ExceptionValueFormatter::formatValue($anon);

        self::assertEquals(
            '\Tests\ValueFormatter\BaseServiceFixture@anonymous(ExceptionValueFormatterObjectTest.php:'.$line.')#'.$id.' {childProp: 7}',
            $actual
        );
    }

    public function testAnonymousClassImplementingInterfacesFormatsWithInterfaceNames(): void
    {
        $line = __LINE__ + 1;
        $anon = new class implements Countable, Stringable {
            public function count(): int
            {
                return 0;
            }

            public function __toString(): string
            {
                return '';
            }
        };
        $id = spl_object_id($anon);

        $actual = ExceptionValueFormatter::formatValue($anon);

        self::assertEquals('\Countable&\Stringable@anonymous(ExceptionValueFormatterObjectTest.php:'.$line.')#'.$id.' {}', $actual);
    }

    public function testInternalClassImplementingInterfacesFormatsWithInterfaceNames(): void
    {
        $class = new ArrayIterator();
        $actual = ExceptionValueFormatter::formatValue($class);
        $id = spl_object_id($class);

        self::assertEquals('\ArrayIterator#'.$id.' {}', $actual);
    }

    public function testDynamicPropertiesOnStdClassAreFormatted(): void
    {
        $std = new stdClass();
        $std->title = 'demo';
        $std->token = 'secret-value';
        $id = spl_object_id($std);

        $actual = ExceptionValueFormatter::formatValue($std);

        self::assertEquals('\stdClass#'.$id.' {title: "demo", token: "***"}', $actual);
    }

    public function testAnonymousClassCreatedViaEval(): void
    {
        /** @var object $anon */
        $anon = eval('return new class { public int $x = 1; };');

        $actual = ExceptionValueFormatter::formatValue($anon);

        self::assertStringNotContainsString("\0", $actual);
        self::assertStringStartsWith('class@anonymous(', $actual);
        self::assertStringEndsWith('{x: 1}', $actual);
    }

    public function testNamedClassMaxDepthAndMaxItems(): void
    {
        $child = new ChildServiceFixture();
        $childId = spl_object_id($child);

        self::assertSame(
            '\Tests\ValueFormatter\ChildServiceFixture#'.$childId.' {...}',
            ExceptionValueFormatter::formatValue($child, maxDepth: 0),
        );

        self::assertSame(
            '\Tests\ValueFormatter\ChildServiceFixture#'.$childId.' {foo: "pub", protected bar: 42, ... (1 more)}',
            ExceptionValueFormatter::formatValue($child, maxItems: 2),
        );
    }

    public function testUserClassWithDynamicPropertiesIsFormattedAndNotCachedIncorrectly(): void
    {
        $first = new DynamicPropertiesFixture();
        $first->dynamicA = 'one';
        $firstId = spl_object_id($first);

        $second = new DynamicPropertiesFixture();
        $second->dynamicB = 'two';
        $secondId = spl_object_id($second);

        $actual = ExceptionValueFormatter::formatValue([$first, $second]);

        self::assertSame(
            '[\Tests\ValueFormatter\DynamicPropertiesFixture#'.$firstId.' {declared: "init", dynamicA: "one"}, \Tests\ValueFormatter\DynamicPropertiesFixture#'.$secondId.' {declared: "init", dynamicB: "two"}]',
            $actual,
        );
    }
}

class BaseServiceFixture
{
    public string $parentFoo = 'parent-pub';
    protected string $parentBar = 'parent-prot';
    private string $parentBaz = 'parent-priv';
}

final class ChildServiceFixture extends BaseServiceFixture
{
    public static string $qux = 'static-val';
    public string $foo = 'pub';
    protected int $bar = 42;
    private bool $baz = true;
}

final class UninitializedPropertiesFixture
{
    public string $uninitializedFoo;
    public string $initialized = 'ready';
    private int $uninitializedBar;
}

final class SensitiveAttributeFixture
{
    #[SensitiveProperty]
    private string $uninitializedSensitive;

    public function __construct(
        #[SensitiveParameter]
        private string $customFieldName,
        public string $regularField = 'visible',
        ?string $secrect = null,
    ) {
        if (null !== $secrect) {
            $this->uninitializedSensitive = $secrect;
        }
    }
}

#[AllowDynamicProperties]
final class DynamicPropertiesFixture
{
    public string $declared = 'init';
}
