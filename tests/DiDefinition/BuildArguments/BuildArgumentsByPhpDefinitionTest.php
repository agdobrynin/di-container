<?php

declare(strict_types=1);

namespace Tests\DiDefinition\BuildArguments;

use ArrayIterator;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Inject;
use Kaspi\DiContainer\Attributes\ParameterRuntime;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionFactory;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterWithContextAbstract;
use Kaspi\DiContainer\DiDefinition\DiDefinitionValue;
use Kaspi\DiContainer\DTO\SetupArgumentBuilder;
use Kaspi\DiContainer\DTO\SetupTypeWithArguments;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionParameterRuntimeInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ArgumentBuilderExceptionInterface;
use Kaspi\DiContainer\Reflection\ReflectionMethodByDefinition;
use Kaspi\DiContainer\Traits\BindArgumentsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use stdClass;
use Tests\DiDefinition\BuildArguments\Fixtures\Bar;
use Tests\DiDefinition\BuildArguments\Fixtures\Bat;
use Tests\DiDefinition\BuildArguments\Fixtures\BatFactory;
use Tests\DiDefinition\BuildArguments\Fixtures\Baz;
use Tests\DiDefinition\BuildArguments\Fixtures\BazInterface;
use Tests\DiDefinition\BuildArguments\Fixtures\Foo;
use Tests\DiDefinition\BuildArguments\Fixtures\Quux;
use Tests\DiDefinition\BuildArguments\Fixtures\QuuxInterface;

use function array_keys;
use function func_get_args;
use function Kaspi\DiContainer\diAutowire;
use function Kaspi\DiContainer\diFactory;
use function Kaspi\DiContainer\diGet;
use function Kaspi\DiContainer\diParameter;
use function Kaspi\DiContainer\diParameterRuntime;
use function Kaspi\DiContainer\diValue;

/**
 * @internal
 */
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversFunction('\Kaspi\DiContainer\diFactory')]
#[CoversFunction('\Kaspi\DiContainer\diValue')]
#[CoversFunction('\Kaspi\DiContainer\diGet')]
#[CoversClass(BindArgumentsTrait::class)]
#[CoversClass(ReflectionMethodByDefinition::class)]
#[CoversClass(Helper::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(ArgumentBuilder::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(DiDefinitionGet::class)]
#[CoversClass(DiDefinitionValue::class)]
#[CoversClass(DiDefinitionFactory::class)]
#[CoversClass(DiDefinitionParameter::class)]
#[CoversFunction('Kaspi\DiContainer\diParameter')]
#[CoversClass(DiDefinitionParameterRuntime::class)]
#[CoversClass(DiDefinitionParameterWithContextAbstract::class)]
#[CoversFunction('Kaspi\DiContainer\diParameterRuntime')]
#[UsesClass(SetupArgumentBuilder::class)]
#[UsesClass(SetupTypeWithArguments::class)]
#[UsesClass(Autowire::class)]
#[UsesClass(Inject::class)]
class BuildArgumentsByPhpDefinitionTest extends TestCase
{
    use BindArgumentsTrait;

    private DiContainerInterface $mockContainer;

    public function setUp(): void
    {
        $this->bindArguments();
        $this->mockContainer = $this->createMock(DiContainerInterface::class);
        $this->mockContainer->method('getConfig')
            ->willReturn(
                new DiContainerConfig(
                    useAttribute: false,
                )
            )
        ;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        unset($this->mockContainer);
    }

    public function testGetWithoutParameters(): void
    {
        $fn = static fn () => '';

        $this->bindArguments('one', 'two', diGet('services.logger_file'));

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        self::assertEquals(
            ['one', 'two', diGet('services.logger_file')],
            $ba->build()
        );
    }

    public function testGetWithoutParametersAndNamedArgument(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Does not accept unknown named parameter $service');

        $fn = static fn () => '';

        $this->bindArguments('one', 'two', service: diGet('services.logger_file'));

        (new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false))
            ->build()
        ;
    }

    public function testResolveByParameterTypeByParameterNameByDefaultValue(): void
    {
        $fn = static fn (ArrayIterator $iterator, $dto = new stdClass()): array => [$iterator, $dto];

        $this->mockContainer->method('has')
            ->with(ArrayIterator::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals([0 => diGet('ArrayIterator')], $args);
    }

    public function testResolveByParameterWhenConfigSwitchOffUsePhpAttribute(): void
    {
        $fn = static fn (#[Inject('services.arr_iter')] ArrayIterator $iterator): iterable => $iterator;

        $this->mockContainer->method('has')
            ->with(ArrayIterator::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals([0 => diGet('ArrayIterator')], $args);
    }

    public function testGetParameterTypeWithDefaultValue(): void
    {
        $fn = static fn (Bar|Foo $fooBar = new Baz()): Bar|Foo => $fooBar;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        self::assertEmpty($ba->build());
    }

    public function testGetParameterTypeOnce(): void
    {
        $fn = static fn (Bar|Foo $fooBar = new Baz()): Bar|Foo => $fooBar;

        $this->mockContainer->method('has')
            ->willReturnMap([
                [Bar::class, true],
                [Foo::class, false],
            ])
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        self::assertEquals(
            [],
            $ba->build()
        );
    }

    public function testGetParameterIntersectionTypeWithDefaultValue(): void
    {
        $fn = static fn (Bar&Foo $fooBar = new Baz()): Bar&Foo => $fooBar;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        self::assertEmpty($ba->build());
    }

    public function testExceptionGetParameterIntersectionType(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessageMatches('/^Cannot build argument via type hint for Parameter #0.+[ <required>.+Bar&.+Foo \$fooBar ]/');

        $fn = static fn (Bar&Foo $fooBar): Bar&Foo => $fooBar;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $ba->build();
    }

    public function testVariadicParameterWithoutArgument(): void
    {
        $fn = static fn (Bar $bar, Foo ...$foo): array => [$bar, $foo];

        $this->mockContainer->method('has')
            ->with(Bar::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertCount(1, $args);
        // Order arg name (key) important
        self::assertEquals(diGet(Bar::class), $args[0]);
    }

    public function testDefaultValueAndVariadicParameterWithoutArgument(): void
    {
        $fn = static fn (Bar&Foo $bar = new Baz(), Foo ...$foo): array => [$bar, $foo];

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertCount(0, $args);
    }

    public function testDefaultValueAndVariadicParameterArgument(): void
    {
        $fn = static fn (Bar&Foo $bar = new Baz(), Foo ...$foo): array => [$bar, $foo];

        $this->bindArguments(
            foo: diGet(Foo::class),
            foo_1: diGet(Baz::class),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg name (key) important
        self::assertEquals(['foo', 'foo_1'], array_keys($args));
        // definition resolved
        self::assertEquals(diGet(Foo::class), $args['foo']);
        self::assertEquals(diGet(Baz::class), $args['foo_1']);
    }

    public function testVariadicParameterBindArgumentAsNamedArgument(): void
    {
        $fn = static fn (Bar $bar, Foo ...$foo): array => [$bar, $foo];

        $this->bindArguments(
            foo: diGet(Foo::class),
            foo_1: diGet(Baz::class),
        );

        $this->mockContainer->method('has')
            ->with(Bar::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg name (key) important
        self::assertEquals([0, 'foo', 'foo_1'], array_keys($args));
        // definition resolved
        self::assertEquals(diGet(Bar::class), $args[0]);
        self::assertEquals(diGet(Foo::class), $args['foo']);
        self::assertEquals(diGet(Baz::class), $args['foo_1']);
    }

    public function testVariadicParameterBindArgumentAsRandomName(): void
    {
        $fn = static fn (Bar $bar, Foo ...$foo): array => [$bar, $foo];

        $this->bindArguments(
            foo_foo: diGet(Foo::class),
            foo_baz: diGet(Baz::class),
        );

        $this->mockContainer->method('has')
            ->with(Bar::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg name (key) important
        self::assertEquals([0, 'foo_foo', 'foo_baz'], array_keys($args));
        // definition resolved
        self::assertEquals(diGet(Bar::class), $args[0]);
        self::assertEquals(diGet(Foo::class), $args['foo_foo']);
        self::assertEquals(diGet(Baz::class), $args['foo_baz']);
    }

    public function testVariadicParameterBindArgumentAsUnorderNamedArgument(): void
    {
        $fn = static fn (Bar $bar, Foo ...$foo): array => [$bar, $foo];

        $this->bindArguments(
            foo_foo: diGet(Foo::class),
            foo: diGet(Baz::class),
            bar: diGet(Bar::class),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg name (key) important
        self::assertEquals([0, 'foo_foo', 'foo'], array_keys($args));
        // definition resolved
        self::assertEquals(diGet(Bar::class), $args[0]);
        self::assertEquals(diGet(Baz::class), $args['foo']);
        self::assertEquals(diGet(Foo::class), $args['foo_foo']);
    }

    public function testVariadicParameterBindArgumentAsIndexArgument(): void
    {
        $fn = static fn (Bar $bar, Foo ...$foo): array => [$bar, $foo];

        $this->bindArguments(
            diGet(Bar::class),
            diGet(Foo::class),
            diGet(Baz::class),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg name (key) important
        self::assertEquals(diGet(Bar::class), $args[0]);
        self::assertEquals(diGet(Foo::class), $args[1]);
        self::assertEquals(diGet(Baz::class), $args[2]);
    }

    public function testDefaultParameter(): void
    {
        $fn = static fn (Foo $foo, Bar|Foo $bar = new Baz()): array => [$foo, $bar];

        $this->mockContainer->method('has')
            ->willReturnMap([
                [Foo::class, true],
                [Bar::class, true],
            ])
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        self::assertEquals(
            [diGet(Foo::class)],
            $ba->build()
        );
    }

    public function testPassNotDeclarationParameter(): void
    {
        $fn = static fn (Foo $foo): array => [$foo, func_get_args()];

        $this->bindArguments(
            diGet(Foo::class),
            diAutowire(Baz::class)
                ->bindArguments('secure_string')
                ->setup('__invoke'),
            diValue(new stdClass()),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals(
            [
                0 => diGet(Foo::class),
                1 => diAutowire(Baz::class)
                    ->bindArguments('secure_string')
                    ->setup('__invoke'),
                2 => diValue(new stdClass()),
            ],
            $args
        );
    }

    public function testSecondDefaultValueAndVariadic(): void
    {
        $fn = static fn (
            QuuxInterface $quux,        // parameter #0
            Bar|Foo $bar = new Baz(),   // parameter #1
            Baz ...$baz,                // parameter #2
        ) => true;

        $this->bindArguments(
            quux: diGet(Quux::class)
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // argument order is important
        self::assertCount(1, $args);
        self::assertEquals(diGet(Quux::class), $args[0]);
    }

    public function testBindSimpleArgument(): void
    {
        $this->bindArguments(secure: 'secure_string');

        $ba = new ArgumentBuilder(
            $this->getBindArguments(),
            (new ReflectionClass(Quux::class))->getConstructor(),
            $this->mockContainer,
            false,
        );

        $args = $ba->build();

        self::assertCount(1, $args);
        self::assertEquals('secure_string', $args[0]);
    }

    public function testTailArgs(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Does not accept unknown named parameter $other_one');

        $fn = static fn (string $str) => func_get_args();

        $this->bindArguments(
            str: diGet('params.secure_string'),
            other_one: diGet('services.baz'),
            other_two: diGet('services.bar')
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $ba->build();
    }

    public function testGetters(): void
    {
        $fn = new ReflectionMethod(Baz::class, 'doMake');

        $ba = new ArgumentBuilder($this->getBindArguments(), $fn, $this->mockContainer, false);

        self::assertInstanceOf(DiContainerInterface::class, $ba->getContainer());
        self::assertSame($fn, $ba->getFunctionOrMethod());
    }

    public function testToParameterWithDefaultValue(): void
    {
        $fn = static fn (?BazInterface $baz = null, BazInterface ...$opt) => $baz;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $arg = $ba->build();

        self::assertEmpty($arg);
    }

    public function testParameterResolvedByDiFactory(): void
    {
        $fn = static fn (
            mixed $bat,
        ) => $bat;

        $this->bindArguments(bat: diFactory(BatFactory::class));

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $arg = $ba->build();

        self::assertInstanceOf(DiDefinitionFactory::class, $arg[0]);
    }

    public function testBingArgumentByParameter(): void
    {
        $fn = static fn (
            mixed $bat,
            mixed $foo,
            mixed ...$bar,
        ) => false;

        $this->bindArguments(
            diGet('services.baz'),
            diParameter('params.foo'),
            diParameter('params.bar_one'),
            diParameter('params.bar_two'),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $args = $ba->build();

        self::assertInstanceOf(DiDefinitionGet::class, $args[0]);
        self::assertEquals('services.baz', $args[0]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $args[1]);
        self::assertEquals('params.foo', $args[1]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $args[2]);
        self::assertEquals('params.bar_one', $args[2]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $args[3]);
        self::assertEquals('params.bar_two', $args[3]->getDefinition());
    }

    public function testAttributeParameterRuntime(): void
    {
        $fn = static fn (
            #[ParameterRuntime('qux')] // skip attribute
            string $str,
            string $bar,
            #[ParameterRuntime('tmp')]
            #[ParameterRuntime]
            string ...$baz
        ) => null;

        $this->bindArguments(
            diParameterRuntime('foo'),
            diParameterRuntime(),
            diParameterRuntime('tmp'),
            diParameterRuntime(),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $arg = $ba->build();

        self::assertCount(4, $arg);
        self::assertInstanceOf(DiDefinitionParameterRuntimeInterface::class, $arg[0]);
        self::assertEquals('foo', $arg[0]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameterRuntimeInterface::class, $arg[1]);
        self::assertEquals('', $arg[1]->getDefinition());
        self::assertEquals('bar', $arg[1]->getContext());

        self::assertInstanceOf(DiDefinitionParameterRuntimeInterface::class, $arg[2]);
        self::assertEquals('tmp', $arg[2]->getDefinition());
        self::assertEquals('', $arg[2]->getContext());

        self::assertInstanceOf(DiDefinitionParameterRuntimeInterface::class, $arg[3]);
        self::assertEquals('', $arg[3]->getDefinition());
        self::assertEquals('baz', $arg[3]->getContext());
    }

    public function testTailArgsSuccess(): void
    {
        $fn = static fn () => null;
        $this->bindArguments(diAutowire('qux'));
        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertCount(1, $args);
        self::assertEquals('qux', $args[0]->getIdentifier());
    }

    public function testTailArgsAsAttribute(): void
    {
        /*
         * For a container with the configuration $useAttribute = false,
         * all object will return as-is
         */
        $fn = static fn (QuuxInterface $quux) => $quux;

        $this->bindArguments(
            new Inject('services.foo'),
            new Autowire(Bat::class),
            new Inject(Baz::class),
        );

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, true);

        $args = $ba->build();

        self::assertCount(3, $args);

        self::assertInstanceOf(Inject::class, $args[0]);
        self::assertInstanceOf(Autowire::class, $args[1]);
        self::assertInstanceOf(Inject::class, $args[2]);
    }
}
