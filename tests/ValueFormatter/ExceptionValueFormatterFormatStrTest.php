<?php

declare(strict_types=1);

namespace Tests\ValueFormatter;

use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(ExceptionValueFormatter::class)]
final class ExceptionValueFormatterFormatStrTest extends TestCase
{
    /**
     * @param list<string> $skipEscapeChar
     */
    #[DataProvider('formatStrProvider')]
    public function testFormatStr(
        string $input,
        false|int $maxStringLength,
        array $skipEscapeChar,
        string $expected,
    ): void {
        self::assertSame($expected, ExceptionValueFormatter::formatStr($input, $maxStringLength, $skipEscapeChar));
    }

    /**
     * @return iterable<string, array{string, false|int, list<string>, string}>
     */
    public static function formatStrProvider(): iterable
    {
        yield 'empty string' => [
            '',
            false,
            [],
            'empty string',
        ];

        yield 'ascii spaces string' => [
            '   ',
            false,
            [],
            'whitespace string (length: 3)',
        ];

        yield 'unicode non-breaking spaces string' => [
            "\u{00A0}\u{00A0}",
            false,
            [],
            'whitespace string (length: 2)',
        ];

        yield 'regular string has no "string " prefix' => [
            'hello world',
            false,
            [],
            '"hello world"',
        ];

        yield 'long string is not truncated when maxStringLength is false' => [
            str_repeat('a', 50),
            false,
            [],
            '"'.str_repeat('a', 50).'"',
        ];

        yield 'zero maxStringLength falls back to default (20)' => [
            str_repeat('a', 25),
            0,
            [],
            '"'.str_repeat('a', 20).'..."',
        ];

        yield 'negative maxStringLength falls back to default (20)' => [
            str_repeat('a', 25),
            -5,
            [],
            '"'.str_repeat('a', 20).'..."',
        ];

        yield 'exact maxStringLength is not truncated' => [
            str_repeat('a', 20),
            20,
            [],
            '"'.str_repeat('a', 20).'"',
        ];

        yield 'multibyte utf-8 string is truncated by characters, not bytes' => [
            'Привет, мир!',
            6,
            [],
            '"Привет..."',
        ];

        yield 'control characters and quotes are escaped' => [
            "line1\nline2\r\t\"quoted\"\\slash\0\v\f\e",
            false,
            [],
            '"line1\nline2\r\t\"quoted\"\\\slash\0\v\f\e"',
        ];

        yield 'skipEscapeChar skips backslash for FQCN' => [
            'Kaspi\DiContainer\Service',
            false,
            ['\\'],
            '"Kaspi\DiContainer\Service"',
        ];

        yield 'skipEscapeChar skips newline and double quote' => [
            "hello\n\"world\"\t!",
            false,
            ["\n", '"'],
            "\"hello\n\"world\"\\t!\"",
        ];

        yield 'unicode control and zero-width characters are escaped' => [
            "a\u{200B}b\u{0085}c\u{2028}d",
            false,
            [],
            '"a\u{200B}b\u{0085}c\u{2028}d"',
        ];

        yield 'invalid utf-8 byte falls back to octal escape' => [
            "foo\xFFbar",
            false,
            [],
            '"foo\377bar"',
        ];
    }

    public function testDefaultArguments(): void
    {
        $longString = str_repeat('x', 100);

        self::assertSame('"'.$longString.'"', ExceptionValueFormatter::formatStr($longString));
        self::assertSame('empty string', ExceptionValueFormatter::formatStr(''));
    }
}
