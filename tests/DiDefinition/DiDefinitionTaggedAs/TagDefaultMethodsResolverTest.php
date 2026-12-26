<?php

declare(strict_types=1);

namespace Tests\DiDefinition\DiDefinitionTaggedAs;

use Kaspi\DiContainer\DiDefinition\Tags\TagDefaultMethodsResolver;
use Kaspi\DiContainer\Exception\DiDefinitions\DiDefinitionTaggedAsException;
use Kaspi\DiContainer\Exception\DiDefinitions\ExceptionTrait;
use Kaspi\DiContainer\Exception\ExceptionValueFormatter;
use Kaspi\DiContainer\Exception\NotFoundException;
use Kaspi\DiContainer\Exception\ParameterNotFoundException;
use Kaspi\DiContainer\Interfaces\Exceptions\DiDefinitionExceptionInterface;
use Kaspi\DiContainer\Parameters\AbstractSourceParameters;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\Parameters\SourceParameterItem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(TagDefaultMethodsResolver::class)]
#[CoversClass(DiDefinitionTaggedAsException::class)]
#[CoversClass(ExceptionTrait::class)]
#[UsesClass(ExceptionValueFormatter::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(SourceParameterItem::class)]
#[UsesClass(AbstractSourceParameters::class)]
#[UsesClass(NotFoundException::class)]
#[UsesClass(ParameterNotFoundException::class)]
class TagDefaultMethodsResolverTest extends TestCase
{
    #[TestWith([
        '', [],
        'the $priorityDefaultMethod parameter must be a non-empty, non-whitespace string, got an empty string.',
    ])]
    #[TestWith([
        ' ', [],
        'the $priorityDefaultMethod parameter must be a non-empty, non-whitespace string, got a whitespace string.',
    ])]
    #[TestWith([
        '{param_place}', [],
        'from placeholder "{param_place}": a container parameter was not found.',
    ])]
    #[TestWith([
        '{param_place}', ['param_place' => true],
        'from placeholder "{param_place}": the $priorityDefaultMethod parameter must be a non-empty, non-whitespace string, got "bool".',
    ])]
    #[TestWith([
        'method{param_part_val}', ['param_part_val' => [1, 2, 3]],
        'from placeholder "method{param_part_val}": an error occurred while resolving a container parameter.',
    ])]
    public function testInvalidPriorityDefaultMethod(?string $method, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters($params);

        (new TagDefaultMethodsResolver('foo', $method, null))
            ->getPriorityDefaultMethod($params)
        ;
    }

    #[TestWith([
        null, [], false,
    ])]
    #[TestWith([
        '123method', [], '123method',
    ])]
    #[TestWith([
        'method{param_part_val}', ['param_part_val' => 400], 'method400',
    ])]
    #[TestWith([
        '{param_method}', ['param_method' => '{foo}{bar}', 'foo' => 'default', 'bar' => 'Priority'], 'defaultPriority',
    ])]
    public function testPriorityDefaultMethod(?string $method, array $params, bool|string $expectMethod): void
    {
        $params = new ImmediateSourceParameters($params);
        $r = new TagDefaultMethodsResolver('foo', $method, null);

        self::assertEquals($expectMethod, $r->getPriorityDefaultMethod($params));

        // get cached value
        self::assertEquals($expectMethod, $r->getPriorityDefaultMethod($params));
    }

    // ---
    #[TestWith([
        '', [],
        'the $keyDefaultMethod parameter must be a non-empty, non-whitespace string, got an empty string.',
    ])]
    #[TestWith([
        ' ', [],
        'the $keyDefaultMethod parameter must be a non-empty, non-whitespace string, got a whitespace string.',
    ])]
    #[TestWith([
        '{param_place}', [],
        'from placeholder "{param_place}" for items with tag "foo": a container parameter was not found.',
    ])]
    #[TestWith([
        '{param_place}', ['param_place' => true],
        'from placeholder "{param_place}" for items with tag "foo": the $keyDefaultMethod parameter must be a non-empty, non-whitespace string, got "bool".',
    ])]
    #[TestWith([
        'method{param_part_val}', ['param_part_val' => [1, 2, 3]],
        'from placeholder "method{param_part_val}" for items with tag "foo": an error occurred while resolving a container parameter.',
    ])]
    public function testInvalidKeyDefaultMethod(?string $method, array $params, string $expectMessage): void
    {
        $this->expectException(DiDefinitionExceptionInterface::class);
        $this->expectExceptionMessage($expectMessage);

        $params = new ImmediateSourceParameters($params);

        (new TagDefaultMethodsResolver('foo', null, $method))
            ->getKeyDefaultMethod($params)
        ;
    }

    #[TestWith([
        null, [], false,
    ])]
    #[TestWith([
        '123method', [], '123method',
    ])]
    #[TestWith([
        'method{param_part_val}', ['param_part_val' => 400], 'method400',
    ])]
    #[TestWith([
        '{param_method}', ['param_method' => '{foo}{bar}', 'foo' => 'default', 'bar' => 'Key'], 'defaultKey',
    ])]
    public function testKeyDefaultMethod(?string $method, array $params, bool|string $expectMethod): void
    {
        $params = new ImmediateSourceParameters($params);
        $r = new TagDefaultMethodsResolver('foo', null, $method);

        self::assertEquals($expectMethod, $r->getKeyDefaultMethod($params));

        // get cached value
        self::assertEquals($expectMethod, $r->getKeyDefaultMethod($params));
    }
}
