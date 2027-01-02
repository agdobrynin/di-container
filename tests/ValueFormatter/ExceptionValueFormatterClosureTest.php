<?php

declare(strict_types=1);

namespace Tests\ValueFormatter;

use Closure;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use ReflectionMethod;
use stdClass;

use function basename;
use function preg_quote;
use function sprintf;
use function strlen;

/**
 * @internal
 */
#[CoversClass(ExceptionValueFormatter::class)]
final class ExceptionValueFormatterClosureTest extends TestCase
{
    public function testAnonymousFunctionInNamespace(): void
    {
        $line = __LINE__ + 1;
        $closure = static function (): void {};

        $expected = sprintf('\Closure(%s:%d)', basename(__FILE__), $line);

        self::assertSame($expected, ExceptionValueFormatter::formatValue($closure));
    }

    public function testNonStaticAnonymousFunctionInClassScope(): void
    {
        $line = __LINE__ + 1;
        $closure = function (): void {};

        $expected = sprintf('\Closure(%s:%d)', basename(__FILE__), $line);

        self::assertSame($expected, ExceptionValueFormatter::formatValue($closure));
    }

    public function testArrowFunction(): void
    {
        $line = __LINE__ + 1;
        $closure = static fn (int $x): int => $x * 2;

        $expected = sprintf('\Closure(%s:%d)', basename(__FILE__), $line);

        self::assertSame($expected, ExceptionValueFormatter::formatValue($closure));
    }

    #[DataProvider('wrappedCallableProvider')]
    public function testWrappedCallable(Closure $closure, string $expected): void
    {
        self::assertSame($expected, ExceptionValueFormatter::formatValue($closure));
    }

    /**
     * @return iterable<string, array{Closure, string}>
     */
    public static function wrappedCallableProvider(): iterable
    {
        $file = basename(__FILE__);

        $anonLine = __LINE__ + 1;
        $instance = new class {
            public function instanceMethod(): void {}

            public static function staticMethod(): void {}
        };
        $expectedAnonPrefix = sprintf('class@anonymous(%s:%d)', $file, $anonLine);

        $anonChildLine = __LINE__ + 1;
        $childInstance = new class extends stdClass {
            public function childMethod(): void {}
        };
        $expectedAnonChildPrefix = sprintf('\stdClass@anonymous(%s:%d)', $file, $anonChildLine);

        yield 'first-class built-in function' => [
            strlen(...),
            '\Closure(\strlen)',
        ];

        yield 'Closure::fromCallable built-in function' => [
            Closure::fromCallable('strlen'),
            '\Closure(\strlen)',
        ];

        yield 'ReflectionFunction::getClosure built-in function' => [
            (new ReflectionFunction('strlen'))->getClosure(),
            '\Closure(\strlen)',
        ];

        yield 'first-class namespaced function' => [
            dummyNamespacedFunction(...),
            '\Closure(\\'.__NAMESPACE__.'\dummyNamespacedFunction)',
        ];

        yield 'first-class static method' => [
            self::dummyStaticMethod(...),
            '\Closure(\\'.self::class.'::dummyStaticMethod)',
        ];

        yield 'Closure::fromCallable static method' => [
            Closure::fromCallable([self::class, 'dummyStaticMethod']),
            '\Closure(\\'.self::class.'::dummyStaticMethod)',
        ];

        yield 'ReflectionMethod::getClosure static method' => [
            (new ReflectionMethod(self::class, 'dummyStaticMethod'))->getClosure(),
            '\Closure(\\'.self::class.'::dummyStaticMethod)',
        ];

        yield 'first-class anonymous class instance method' => [
            $instance->instanceMethod(...),
            '\Closure('.$expectedAnonPrefix.'::instanceMethod)',
        ];

        yield 'Closure::fromCallable anonymous class instance method' => [
            Closure::fromCallable([$instance, 'instanceMethod']),
            '\Closure('.$expectedAnonPrefix.'::instanceMethod)',
        ];

        yield 'ReflectionMethod::getClosure anonymous class instance method' => [
            (new ReflectionMethod($instance, 'instanceMethod'))->getClosure($instance),
            '\Closure('.$expectedAnonPrefix.'::instanceMethod)',
        ];

        yield 'first-class anonymous class static method' => [
            $instance::staticMethod(...),
            '\Closure('.$expectedAnonPrefix.'::staticMethod)',
        ];

        yield 'first-class anonymous class extending stdClass method' => [
            $childInstance->childMethod(...),
            '\Closure('.$expectedAnonChildPrefix.'::childMethod)',
        ];
    }

    public function testEvalClosure(): void
    {
        /** @var Closure $closure */
        $closure = eval('return static fn (): int => 42;');

        self::assertSame('\Closure(?:?)', ExceptionValueFormatter::formatValue($closure));
    }

    public function testClosureInsideArrayAndObject(): void
    {
        $line = __LINE__ + 1;
        $closure = static fn (): bool => true;

        $expectedClosure = sprintf('\Closure(%s:%d)', basename(__FILE__), $line);

        self::assertSame(
            '['.$expectedClosure.']',
            ExceptionValueFormatter::formatValue([$closure]),
        );

        $obj = new stdClass();
        $obj->callback = $closure;

        self::assertMatchesRegularExpression(
            '/^\\\stdClass#\d+ \{callback: '.preg_quote($expectedClosure, '/').'\}$/',
            ExceptionValueFormatter::formatValue($obj),
        );
    }

    public static function dummyStaticMethod(): void {}
}

function dummyNamespacedFunction(): void {}
