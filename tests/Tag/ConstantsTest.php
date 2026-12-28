<?php

declare(strict_types=1);

namespace Tests\Tag;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

use const Kaspi\DiContainer\TAG_PRIORITY;
use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

/**
 * @internal
 */
#[CoversNothing]
class ConstantsTest extends TestCase
{
    public function testConstants(): void
    {
        self::assertEquals('priority.method', TAG_PRIORITY_METHOD);
        self::assertEquals('priority', TAG_PRIORITY);
    }
}
