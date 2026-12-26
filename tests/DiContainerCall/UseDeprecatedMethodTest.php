<?php

declare(strict_types=1);

namespace Tests\DiContainerCall;

use Kaspi\DiContainer\DiContainer;
use Kaspi\DiContainer\DiContainerNullConfig;
use Kaspi\DiContainer\DiDefinition\Arguments\ArgumentBuilder;
use Kaspi\DiContainer\DiDefinition\DiDefinitionAutowire;
use Kaspi\DiContainer\Helper;
use Kaspi\DiContainer\Parameters\ImmediateSourceParameters;
use Kaspi\DiContainer\SourceDefinitions\AbstractSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\ImmediateSourceDefinitionsMutable;
use Kaspi\DiContainer\SourceDefinitions\SourceDefinitionItem;
use Kaspi\DiContainer\Traits\FreezeTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\TestCase;
use Tests\DiContainerCall\Fixtures\ClassWithSimplePublicProperty;

use function Kaspi\DiContainer\diAutowire;
use function restore_error_handler;
use function set_error_handler;

/**
 * @internal
 */
#[CoversClass(DiContainer::class)]
#[UsesClass(DiContainerNullConfig::class)]
#[UsesClass(ArgumentBuilder::class)]
#[UsesClass(DiDefinitionAutowire::class)]
#[UsesClass(Helper::class)]
#[UsesClass(ImmediateSourceParameters::class)]
#[UsesClass(AbstractSourceDefinitionsMutable::class)]
#[UsesClass(ImmediateSourceDefinitionsMutable::class)]
#[UsesClass(SourceDefinitionItem::class)]
#[UsesClass(FreezeTrait::class)]
#[UsesFunction('Kaspi\DiContainer\diAutowire')]
class UseDeprecatedMethodTest extends TestCase
{
    public function testDeprecatedMethod(): void
    {
        $errors = [];

        set_error_handler(static function (int $errno, string $errstr) use (&$errors): bool {
            $errors[] = ['errno' => $errno, 'errstr' => $errstr];

            return true;
        });

        $container = new DiContainer([
            diAutowire(ClassWithSimplePublicProperty::class)
                // bind by index
                ->bindArguments('I am alone'),
        ]);

        try {
            $result = $container->call(ClassWithSimplePublicProperty::class, 'in this tests');
        } finally {
            restore_error_handler();
        }

        self::assertEquals('I am alone invoke in this tests', $result);
        self::assertCount(1, $errors);
        self::assertSame(E_USER_DEPRECATED, $errors[0]['errno']);
        self::assertStringStartsWith('The call() method is deprecated, use the invoke() method instead.', $errors[0]['errstr']);
    }
}
