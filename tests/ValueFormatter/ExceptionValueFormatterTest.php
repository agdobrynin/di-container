<?php

declare(strict_types=1);

namespace Tests\ValueFormatter;

use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

use function fclose;
use function fopen;
use function spl_object_id;
use function sprintf;
use function str_repeat;

/**
 * @internal
 */
#[CoversClass(ExceptionValueFormatter::class)]
final class ExceptionValueFormatterTest extends TestCase
{
    #[DataProvider('scalarAndSpecialTypesProvider')]
    public function testFormatScalarAndSpecialTypes(mixed $value, string $expected): void
    {
        self::assertSame($expected, ExceptionValueFormatter::formatValue($value));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function scalarAndSpecialTypesProvider(): iterable
    {
        yield 'null' => [null, 'null'];

        yield 'bool true' => [true, 'true'];

        yield 'bool false' => [false, 'false'];

        yield 'int zero' => [0, '0'];

        yield 'int negative' => [-42, '-42'];

        yield 'float' => [3.14, '3.14'];

        yield 'unit enum' => [TestUnitEnumFixture::First, '\\'.TestUnitEnumFixture::class.'::First'];

        yield 'backed enum' => [TestBackedEnumFixture::Active, '\\'.TestBackedEnumFixture::class.'::Active'];

        yield 'closure' => [static fn () => null, 'Closure()'];
    }

    public function testFormatResource(): void
    {
        $resource = fopen('php://memory', 'rb');
        self::assertIsResource($resource);

        try {
            self::assertSame('resource(stream)', ExceptionValueFormatter::formatValue($resource));
        } finally {
            fclose($resource);
        }
    }

    #[DataProvider('topLevelStringsProvider')]
    public function testFormatTopLevelStrings(string $value, string $expected): void
    {
        self::assertSame($expected, ExceptionValueFormatter::formatValue($value));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function topLevelStringsProvider(): iterable
    {
        yield 'empty string' => ['', 'empty string'];

        yield 'single ascii space' => [' ', 'whitespace string (length: 1)'];

        yield 'multiple ascii spaces' => ['    ', 'whitespace string (length: 4)'];

        yield 'unicode non-breaking spaces' => ["\u{00A0}\u{00A0}", 'whitespace string (length: 2)'];

        yield 'regular string' => ['hello', 'string "hello"'];

        yield 'cyrillic string' => ['привет', 'string "привет"'];

        yield 'string with backslash and quotes' => ['App\Service "test"', 'string "App\\\Service \"test\""'];

        yield 'string with control chars' => ["a\0b\tc\nd\re\vf\fg\eh", 'string "a\0b\tc\nd\re\vf\fg\eh"'];

        yield 'string with invisible unicode' => ["foo\u{200B}bar\u{00A0}baz", 'string "foo\u{200B}bar\u{00A0}baz"'];

        yield 'string with ascii bell' => ["foo\x07bar", 'string "foo\u{0007}bar"'];

        yield 'invalid utf8 binary string' => ["\xFF\xFE", 'string "\377\376"'];
    }

    #[DataProvider('stringTruncationProvider')]
    public function testStringTruncation(string $value, false|int $maxStringLength, string $expected): void
    {
        self::assertSame($expected, ExceptionValueFormatter::formatValue($value, maxStringLength: $maxStringLength));
    }

    /**
     * @return iterable<string, array{string, false|int, string}>
     */
    public static function stringTruncationProvider(): iterable
    {
        $ascii25 = str_repeat('a', 25);
        $cyrillic25 = str_repeat('я', 25);

        yield 'default limit (20) truncates longer ascii string' => [
            $ascii25,
            20,
            'string "'.str_repeat('a', 20).'..."',
        ];

        yield 'exact limit length (20) does not truncate' => [
            str_repeat('a', 20),
            20,
            'string "'.str_repeat('a', 20).'"',
        ];

        yield 'custom positive limit (3)' => [
            'abcdef',
            3,
            'string "abc..."',
        ];

        yield 'zero limit falls back to default (20)' => [
            $ascii25,
            0,
            'string "'.str_repeat('a', 20).'..."',
        ];

        yield 'negative limit (-1) falls back to default (20)' => [
            $ascii25,
            -1,
            'string "'.str_repeat('a', 20).'..."',
        ];

        yield 'negative limit (-10) with multibyte cyrillic falls back to default (20)' => [
            $cyrillic25,
            -10,
            'string "'.str_repeat('я', 20).'..."',
        ];

        yield 'false disables truncation completely' => [
            str_repeat('б', 100),
            false,
            'string "'.str_repeat('б', 100).'"',
        ];

        yield 'multibyte string exceeding byte limit but within char limit does not truncate' => [
            str_repeat('я', 15), // 30 bytes > 20, but 15 chars <= 20
            20,
            'string "'.str_repeat('я', 15).'"',
        ];
    }

    public function testSkipEscapeChar(): void
    {
        self::assertSame(
            'string "App\Service\MyClass"',
            ExceptionValueFormatter::formatValue('App\Service\MyClass', skipEscapeChar: ['\\']),
        );

        self::assertSame(
            "string \"App\\Service\n\\t\"",
            ExceptionValueFormatter::formatValue("App\\Service\n\t", skipEscapeChar: ['\\', "\n"]),
        );

        self::assertSame(
            "string \"foo\u{00A0}bar\"",
            ExceptionValueFormatter::formatValue("foo\u{00A0}bar", skipEscapeChar: ["\u{00A0}"]),
        );
    }

    public function testFormatArrays(): void
    {
        self::assertSame('[]', ExceptionValueFormatter::formatValue([]));

        self::assertSame(
            '["", "   ", "foo"]',
            ExceptionValueFormatter::formatValue(['', '   ', 'foo']),
        );

        self::assertSame(
            '["host" => "localhost", "port" => 5432]',
            ExceptionValueFormatter::formatValue(['host' => 'localhost', 'port' => 5432]),
        );

        // maxItems
        self::assertSame(
            '[1, 2, ... (2 more)]',
            ExceptionValueFormatter::formatValue([1, 2, 3, 4], maxItems: 2),
        );

        // maxDepth
        $nested = ['level1' => ['level2' => ['level3' => 'value']]];
        self::assertSame(
            '["level1" => ["level2" => array(1)]]',
            ExceptionValueFormatter::formatValue($nested, maxDepth: 2),
        );
    }

    public function testSensitiveKeysMaskingInArray(): void
    {
        $config = [
            'db_host' => '127.0.0.1',
            'db_password' => 'secret123',
            'api_key' => 'key-999',
            'authToken' => 'tok-111',
            'credentials' => ['user' => 'root', 'pass' => '1234'],
        ];

        self::assertSame(
            '["db_host" => "127.0.0.1", "db_password" => "***", "api_key" => "***", "authToken" => "***", "credentials" => "***"]',
            ExceptionValueFormatter::formatValue($config),
        );
    }

    public function testFormatObjects(): void
    {
        $empty = new stdClass();
        self::assertSame(
            sprintf('\%s#%d {}', stdClass::class, spl_object_id($empty)),
            ExceptionValueFormatter::formatValue($empty),
        );

        $obj = new TestObjectFixture('public-tag', 5432, 'localhost', 's3cr3t');
        self::assertSame(
            sprintf(
                '\%s#%d {publicTag: "public-tag", protected port: 5432, private host: "localhost", private password: "***"}',
                TestObjectFixture::class,
                spl_object_id($obj),
            ),
            ExceptionValueFormatter::formatValue($obj),
        );
    }

    public function testFormatObjectMaxDepthAndMaxItems(): void
    {
        $child = new stdClass();
        $child->name = 'child1';

        $child2 = new stdClass();
        $child2->name = 'child2';

        $parent = new stdClass();
        $parent->a = $child;
        $parent->b = 1;
        $parent->c = 2;
        $parent->d = $child2;

        // (maxItems: 2)
        self::assertEquals(
            '\stdClass#'.spl_object_id($parent).' {a: \stdClass#'.spl_object_id($child).' {name: "child1"}, b: 1, ... (2 more)}',
            ExceptionValueFormatter::formatValue($parent, maxItems: 2),
        );

        // (maxDepth: 1)
        self::assertEquals(
            '\stdClass#'.spl_object_id($parent).' {a: \stdClass#'.spl_object_id($child).' {...}, b: 1, c: 2, d: \stdClass#'.spl_object_id($child2).' {...}}',
            ExceptionValueFormatter::formatValue($parent, maxDepth: 1),
        );
    }

    public function testObjectCircularReference(): void
    {
        $node = new stdClass();
        $node->self = $node;

        $id = spl_object_id($node);

        self::assertSame(
            sprintf('\%s#%d {self: \%s#%d (*RECURSION*)}', stdClass::class, $id, stdClass::class, $id),
            ExceptionValueFormatter::formatValue($node, maxDepth: 5),
        );
    }

    public function testObjectCircularReferenceOnClasses(): void
    {
        $a = new CircularNode('A');
        $aId = spl_object_id($a);
        $b = new CircularNode('B');
        $bId = spl_object_id($b);

        $a->next = $b;
        $b->next = $a;

        self::assertEquals(
            '\Tests\ValueFormatter\CircularNode#'.$aId.' {next: \Tests\ValueFormatter\CircularNode#'.$bId.' {next: \Tests\ValueFormatter\CircularNode#'.$aId.' (*RECURSION*), name: "B"}, name: "A"}',
            ExceptionValueFormatter::formatValue($a, maxDepth: 5)
        );
    }

    public function testArrayCircularReference(): void
    {
        $array = [];
        $array['self'] = &$array;

        self::assertSame(
            '["self" => ["self" => array(1)]]',
            ExceptionValueFormatter::formatValue($array, maxDepth: 2),
        );
    }
}

enum TestUnitEnumFixture
{
    case First;
}

enum TestBackedEnumFixture: string
{
    case Active = 'active';
}

class TestObjectFixture
{
    public function __construct(
        public string $publicTag,
        protected int $port,
        private string $host,
        private string $password,
    ) {}

    public function getPort(): int
    {
        return $this->port;
    }
}

final class CircularNode
{
    public ?self $next = null;

    public function __construct(public string $name) {}
}
