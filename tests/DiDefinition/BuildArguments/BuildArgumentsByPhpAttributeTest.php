<?php

declare(strict_types=1);

namespace Tests\DiDefinition\BuildArguments;

use ArrayAccess;
use ArrayIterator;
use Closure;
use Kaspi\DiContainer\AttributeReader;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\DiFactory;
use Kaspi\DiContainer\Attributes\Inject;
use Kaspi\DiContainer\Attributes\InjectByCallable;
use Kaspi\DiContainer\Attributes\Parameter;
use Kaspi\DiContainer\Attributes\ParameterRuntime;
use Kaspi\DiContainer\Attributes\ProxyClosure;
use Kaspi\DiContainer\Attributes\TaggedAs;
use Kaspi\DiContainer\DiContainerConfig;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\DiDefinition\DiDefinitionCallable;
use Kaspi\DiContainer\DiDefinition\DiDefinitionFactory;
use Kaspi\DiContainer\DiDefinition\DiDefinitionGet;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameter;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterRuntime;
use Kaspi\DiContainer\DiDefinition\DiDefinitionParameterWithContextAbstract;
use Kaspi\DiContainer\DiDefinition\DiDefinitionProxyClosure;
use Kaspi\DiContainer\DiDefinition\DiDefinitionTaggedAs;
use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\DTO\AutowirePriorityBoundConfiguration;
use Kaspi\DiContainer\DTO\PriorityBoundArguments;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Interfaces\DiContainerInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionAutowireInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionCallableInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionLinkInterface;
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionParameterRuntimeInterface;
use Kaspi\DiContainer\Interfaces\Exceptions\ArgumentBuilderExceptionInterface;
use Kaspi\DiContainer\Traits\BindArgumentsTrait;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use Tests\DiDefinition\BuildArguments\Fixtures\Bar;
use Tests\DiDefinition\BuildArguments\Fixtures\Bat;
use Tests\DiDefinition\BuildArguments\Fixtures\BatFactory;
use Tests\DiDefinition\BuildArguments\Fixtures\Baz;
use Tests\DiDefinition\BuildArguments\Fixtures\BazInterface;
use Tests\DiDefinition\BuildArguments\Fixtures\Foo;
use Tests\DiDefinition\BuildArguments\Fixtures\HeavyDependency;
use Tests\DiDefinition\BuildArguments\Fixtures\HeavyDependencyTwo;
use Tests\DiDefinition\BuildArguments\Fixtures\Quux;
use Tests\DiDefinition\BuildArguments\Fixtures\QuuxInterface;
use Tests\DiDefinition\BuildArguments\Fixtures\QuuxTwo;

use function Kaspi\DiContainer\diAutowire;
use function Kaspi\DiContainer\diCallable;
use function Kaspi\DiContainer\diGet;
use function Kaspi\DiContainer\diParameterRuntime;
use function Kaspi\DiContainer\diProxyClosure;
use function Kaspi\DiContainer\diTaggedAs;

/**
 * @internal
 */
#[CoversClass(Autowire::class)]
#[CoversClass(DiContainerConfig::class)]
#[CoversClass(TaggedAs::class)]
#[CoversClass(ProxyClosure::class)]
#[CoversClass(InjectByCallable::class)]
#[CoversClass(Inject::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(ArgumentBuilder::class)]
#[CoversClass(DiDefinitionCallable::class)]
#[CoversClass(DiDefinitionTaggedAs::class)]
#[CoversFunction('\Kaspi\DiContainer\diAutowire')]
#[CoversFunction('\Kaspi\DiContainer\diGet')]
#[CoversFunction('\Kaspi\DiContainer\diProxyClosure')]
#[CoversFunction('\Kaspi\DiContainer\diTaggedAs')]
#[CoversFunction('\Kaspi\DiContainer\diCallable')]
#[CoversClass(Helper::class)]
#[CoversClass(BindArgumentsTrait::class)]
#[CoversClass(DiDefinitionGet::class)]
#[CoversClass(DiDefinitionProxyClosure::class)]
#[CoversClass(DiDefinitionAutowire::class)]
#[CoversClass(DiFactory::class)]
#[CoversClass(DiDefinitionFactory::class)]
#[CoversClass(Parameter::class)]
#[CoversClass(DiDefinitionParameter::class)]
#[CoversClass(ParameterRuntime::class)]
#[CoversClass(DiDefinitionParameterRuntime::class)]
#[CoversClass(DiDefinitionParameterWithContextAbstract::class)]
#[CoversFunction('Kaspi\DiContainer\diParameterRuntime')]
#[UsesClass(FreezeTrait::class)]
#[UsesClass(PriorityBoundArguments::class)]
#[UsesClass(AutowirePriorityBoundConfiguration::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(TagDefaultMethodsResolver::class)]
#[UsesClass(ExceptionValueFormatter::class)]
class BuildArgumentsByPhpAttributeTest extends TestCase
{
    use BindArgumentsTrait;

    private DiContainerInterface $mockContainer;

    protected function setUp(): void
    {
        $this->mockContainer = $this->createMock(DiContainerInterface::class);
        $this->mockContainer->method('getConfig')
            ->willReturn(
                new DiContainerConfig(
                    useAttribute: true
                )
            )
        ;
        $this->bindArguments();
    }

    protected function tearDown(): void
    {
        unset($this->mockContainer, $this->bindArguments);
    }

    public function testInjectRegularParametersAttributeHigherPriority(): void
    {
        $fn = static fn (#[Inject] Quux $quux) => $quux;

        $this->bindArguments(quux: diGet('services.quux'));

        $this->mockContainer->method('has')
            ->with(Quux::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // argument resolve by php attribute
        self::assertEquals([0 => diGet(Quux::class)], $args);

        // bind argument cannot resolve because BuildArguments::build(true)
        self::assertEquals(['quux' => diGet('services.quux')], $this->getBindArguments());
    }

    public function testInjectRegularParametersAndTailArgs(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessageMatches('/Cannot build arguments for.+ Does not accept unknown named parameter \$other_two\./');

        $fn = static fn (#[Inject] Quux $quux) => $quux;

        $this->bindArguments(
            other: diGet('services.foo'),
            other_two: diGet('services.bar'),
            other_three: diGet('services.baz'),
        );

        $this->mockContainer->method('has')
            ->with(Quux::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $ba->build();
    }

    public function testInjectRegularParameters(): void
    {
        $fn = static fn (#[Inject(Quux::class)] QuuxInterface $quux) => $quux;
        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals([0 => diGet(Quux::class)], $args);
    }

    public function testInjectVariadicParameters(): void
    {
        $fn = static fn (
            Baz $baz,
            #[Inject(Quux::class), Inject(QuuxTwo::class)]
            QuuxInterface ...$quux
        ) => $quux;

        $this->mockContainer->method('has')
            ->with(Baz::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // Order arg important
        self::assertEquals(diGet(Baz::class), $args[0]);
        self::assertEquals(diGet(Quux::class), $args[1]);
        self::assertEquals(diGet(QuuxTwo::class), $args[2]);
    }

    public function testProxyClosureRegularParameters(): void
    {
        /**
         * @param Closure(): HeavyDependency $heavyDependency
         */
        $fn = static fn (
            #[ProxyClosure(HeavyDependency::class)]
            Closure $heavyDependency,
            QuuxInterface $quux,
        ) => ($heavyDependency)()->doMake($quux);

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals(
            [
                0 => diProxyClosure(HeavyDependency::class),
                1 => diGet(QuuxInterface::class),
            ],
            $args,
        );
    }

    public function testProxyClosureVariadicParameters(): void
    {
        /**
         * @param Closure(): HeavyDependency $heavyDependency
         */
        $fn = static fn (
            QuuxInterface $quux,
            #[ProxyClosure(HeavyDependency::class),
                ProxyClosure(HeavyDependencyTwo::class),]
            Closure ...$heavyDependency,
        ): array => [($heavyDependency[0])()->doMake($quux), ($heavyDependency[1])()->doMake($quux)];

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals(
            [
                0 => diGet(QuuxInterface::class),
                1 => diProxyClosure(HeavyDependency::class),
                2 => diProxyClosure(HeavyDependencyTwo::class),
            ],
            $args,
        );
    }

    public function testCallableRegularParameters(): void
    {
        $fn = static fn (
            QuuxInterface $quux,
            #[InjectByCallable(
                Baz::class.'::doMake',
                arguments: [
                    new Autowire(Quux::class, arguments: ['foo_bar_baz']),
                    new InjectByCallable('\uniqid', arguments: ['bat_bar_foo', true]),
                ]
            )]
            callable $doCallable,
        ) => ($doCallable)($quux);

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertInstanceOf(DiDefinitionLinkInterface::class, $args[0]);
        self::assertEquals(QuuxInterface::class, $args[0]->getDefinition());

        /** @var DiDefinitionCallableInterface $argCallable */
        $argCallable = $args[1];
        self::assertInstanceOf(DiDefinitionCallableInterface::class, $argCallable);
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Baz::doMake', $argCallable->getDefinition());

        $argsInternal = $argCallable->exposeArgumentBuilder($this->mockContainer)->build();

        /** @var DiDefinitionAutowireInterface $argInternalQux */
        $argInternalQux = $argsInternal[0];
        self::assertInstanceOf(DiDefinitionAutowireInterface::class, $argInternalQux);
        self::assertEquals(Quux::class, $argInternalQux->getDefinition()->getName());
        self::assertEquals(['foo_bar_baz'], $argInternalQux->exposeArgumentBuilder($this->mockContainer)->build());

        /** @var DiDefinitionCallableInterface $argInternalTwo */
        $argInternalTwo = $argsInternal[1];
        self::assertInstanceOf(DiDefinitionCallableInterface::class, $argInternalTwo);
        // call PHP function `\uniqid()` with parameter `$prefix='bat_bar_foo'`, see configuration
        self::assertStringStartsWith('bat_bar_foo', $argInternalTwo->resolve($this->mockContainer));
    }

    public function testCallableVariadicParameters(): void
    {
        $fn = static fn (
            QuuxInterface $quux,
            #[InjectByCallable(Baz::class.'::doMake')]
            #[InjectByCallable('log')]
            callable ...$doCallable,
        ) => true;

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertInstanceOf(DiDefinitionLinkInterface::class, $args[0]);
        self::assertEquals(QuuxInterface::class, $args[0]->getDefinition());

        self::assertInstanceOf(DiDefinitionCallableInterface::class, $args[1]);
        self::assertEquals('Tests\DiDefinition\BuildArguments\Fixtures\Baz::doMake', $args[1]->getDefinition());

        self::assertInstanceOf(DiDefinitionCallableInterface::class, $args[2]);
        self::assertEquals('log', $args[2]->getDefinition());
    }

    public function testTaggedAsRegularParameters(): void
    {
        $fn = static fn (
            QuuxInterface $quux,
            #[TaggedAs('tags.validate_string')]
            iterable $validators,
        ) => true;

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals(
            [
                0 => diGet(QuuxInterface::class),
                1 => diTaggedAs('tags.validate_string'),
            ],
            $args,
        );
    }

    public function testTaggedAsVariadicParameters(): void
    {
        $fn = static fn (
            QuuxInterface $quux,
            #[TaggedAs('tags.validator_string')]
            #[TaggedAs('tags.validator_password', priorityDefaultMethod: 'self::getPriority')]
            iterable ...$validator,
        ) => true;

        $this->mockContainer->method('has')
            ->with(QuuxInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertEquals(
            [
                0 => diGet(QuuxInterface::class),
                1 => diTaggedAs('tags.validator_string'),
                2 => diTaggedAs('tags.validator_password', priorityDefaultMethod: 'self::getPriority'),
            ],
            $args,
        );
    }

    public function testMixPhpAttributeAndBindArguments(): void
    {
        $fn = static fn (
            #[Inject(Quux::class)]
            QuuxInterface $quux, // parameter #0
            Bar $bar,            // parameter #1
            #[Inject('services.baz')]
            Baz $baz,            // parameter #2
        ) => true;

        $this->bindArguments(bar: diCallable([Baz::class, 'doMake']));

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // argument order is important
        self::assertEquals(diGet(Quux::class), $args[0]);
        self::assertEquals(diCallable([Baz::class, 'doMake']), $args[1]);
        self::assertEquals(diGet('services.baz'), $args[2]);
    }

    public function testInjectSecondDefaultValueAndVariadic(): void
    {
        $fn = static fn (
            #[Inject(Quux::class)]
            QuuxInterface $quux,        // parameter #0
            Bar|Foo $bar = new Baz(),   // parameter #1
            Baz ...$baz,                // parameter #2
        ) => true;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        // argument order is important
        self::assertCount(1, $args);
        self::assertEquals(diGet(Quux::class), $args[0]);
    }

    public function testInjectToParameterWithDefaultValue(): void
    {
        $fn = static fn (?Bar $bar = null, #[Inject] ?BazInterface $baz = null, Foo ...$foo) => $baz;

        $this->mockContainer->method('has')
            ->with(BazInterface::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $arg = $ba->build();

        self::assertCount(1, $arg);
        self::assertEquals(diGet(BazInterface::class), $arg[0]);
    }

    public function testParameterByTypeAndInjectToParameterWithDefaultValue(): void
    {
        $fn = static fn (
            Bar $bar,
            #[Inject]
            ?BazInterface $baz = null,
            Foo ...$foo
        ) => $baz;

        $this->mockContainer->method('has')
            ->willReturnMap([
                [Bar::class, true],
                [BazInterface::class, true],
            ])
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $arg = $ba->build();

        self::assertCount(2, $arg);
        self::assertEquals(diGet(Bar::class), $arg[0]);
        self::assertEquals(diGet(BazInterface::class), $arg[1]);
    }

    public function testParameterResolvedByDiFactory(): void
    {
        $fn = static fn (
            #[DiFactory(BatFactory::class)]
            mixed $bat,
        ) => $bat;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $arg = $ba->build();

        self::assertInstanceOf(DiDefinitionFactory::class, $arg[0]);
    }

    public function testAttributeParameter(): void
    {
        $fn = static fn (
            #[Inject('services.iter')]
            ArrayIterator $array,
            #[Parameter]
            mixed $bat,
            #[Parameter('foo.one')]
            #[Parameter]
            mixed ...$foo,
        ) => $bat;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $arg = $ba->build();

        self::assertInstanceOf(DiDefinitionGet::class, $arg[0]);
        self::assertEquals('services.iter', $arg[0]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $arg[1]);
        self::assertEquals('', $arg[1]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $arg[2]);
        self::assertEquals('foo.one', $arg[2]->getDefinition());

        self::assertInstanceOf(DiDefinitionParameter::class, $arg[3]);
        self::assertEquals('', $arg[3]->getDefinition());
    }

    public function testAttributeParameterOnNonVariadic(): void
    {
        $this->expectException(ArgumentBuilderExceptionInterface::class);

        $fn = static fn (
            #[Parameter('foo')]
            #[Parameter('baz')]
            mixed $foo
        ) => null;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);
        $ba->build();
    }

    public function testAttributeParameterRuntime(): void
    {
        $fn = static fn (
            #[ParameterRuntime('foo')]
            string $str,
            #[ParameterRuntime]
            string $bar,
            #[ParameterRuntime('tmp')]
            #[ParameterRuntime]
            string ...$baz
        ) => null;

        $this->bindArguments(str: diParameterRuntime('qux'));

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

    public function testAttributeAutowireOnParameter(): void
    {
        $fn = static fn (
            #[Autowire(isLazy: true)]
            ArrayIterator $a,
            #[Autowire(ArrayAccess::class)]
            mixed $b,
        ) => null;

        $this->bindArguments(a: diAutowire('qux'));

        $this->mockContainer->method('has')
            ->with(ArrayIterator::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        /** @var list<DiDefinitionAutowire> $args */
        $args = $ba->build();

        self::assertCount(2, $args);
        self::assertEquals('ArrayIterator', $args[0]->getDefinitionIdentifier());
        self::assertEquals('ArrayAccess', $args[1]->getDefinitionIdentifier());
    }

    public function testTailArgs(): void
    {
        $fn = static fn (#[Inject] Quux $quux) => $quux;

        $this->bindArguments(
            diGet('services.foo'),
            diGet('services.bar'),
            diGet('services.baz'),
        );

        $this->mockContainer->method('has')
            ->with(Quux::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertCount(3, $args);
        self::assertEquals(Quux::class, $args[0]->getDefinition());
        self::assertEquals('services.bar', $args[1]->getDefinition());
        self::assertEquals('services.baz', $args[2]->getDefinition());
    }

    public function testTailArgsAsAttribute(): void
    {
        /*
         * For a container with the configuration $useAttribute = true,
         * attributes must be converted into a "container definition."
         */
        $fn = static fn (#[Inject(Quux::class)] QuuxInterface $quux) => $quux;

        $this->bindArguments(
            new Inject('services.foo'),
            new Autowire(Bat::class),
            new Inject(Baz::class),
        );

        $this->mockContainer->method('has')
            ->with(Bat::class)
            ->willReturn(true)
        ;

        $ba = new ArgumentBuilder($this->getBindArguments(), new ReflectionFunction($fn), $this->mockContainer, false);

        $args = $ba->build();

        self::assertCount(3, $args);
        self::assertEquals(Quux::class, $args[0]->getDefinition());

        self::assertInstanceOf(DiDefinitionAutowire::class, $args[1]);
        self::assertEquals(Bat::class, $args[1]->getDefinition()->getName());

        self::assertInstanceOf(DiDefinitionGet::class, $args[2]);
        self::assertEquals(Baz::class, $args[2]->getDefinition());
    }

    public function testConvertAutowireInTailArgsInvalidClassNoneExist(): void
    {
        $fn = static fn () => null;

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build arguments');

        $ba = new ArgumentBuilder([new Autowire(NoneExistClass::class)], new ReflectionFunction($fn), $this->mockContainer, false);
        $ba->build();
    }

    public function testConvertAutowireInTailArgsInvalidClassExcludeFromContainer(): void
    {
        $fn = static fn () => null;

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build arguments');

        $this->mockContainer->method('has')
            ->with(Bat::class)
            ->willReturn(false)
        ;

        $ba = new ArgumentBuilder([new Autowire(Bat::class)], new ReflectionFunction($fn), $this->mockContainer, false);
        $ba->build();
    }

    public function testConvertAutowireAsArgOnTypedParameterExcludedFromContainer(): void
    {
        $fn = static fn (Bat $bat) => null;

        $this->expectException(ArgumentBuilderExceptionInterface::class);
        $this->expectExceptionMessage('Cannot build argument');

        $this->mockContainer->method('has')
            ->with(Bat::class)
            ->willReturn(false)
        ;

        $ba = new ArgumentBuilder([new Autowire()], new ReflectionFunction($fn), $this->mockContainer, false);
        $ba->build();
    }
}
