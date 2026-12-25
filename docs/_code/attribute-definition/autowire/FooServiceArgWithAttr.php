<?php
declare(strict_types=1);

// file: /app/src/Services/FooService.php // [!code highlight]

namespace App\Services;

use App\Interfaces\QuxInterface;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Inject;
use Kaspi\DiContainer\Attributes\Parameter;

#[Autowire(
    arguments: [// [!code ++]
        'qux' => new Inject(BarService::class),// [!code ++]
        'adminEmail' => new Parameter('emails.bar'),// [!code ++]
    ]// [!code ++]
)]
#[Autowire(
    id: 'services.foo_service.with_baz',// [!code highlight]
    arguments: [// [!code ++]
        'qux' => new Inject(BazService::class),// [!code ++]
        'adminEmail' => new Parameter('emails.baz'),// [!code ++]
    ]// [!code ++]
)]
final class FooService
{
    public function __construct(
        public readonly BatService $bat,
        public readonly QuxInterface $qux,
        public readonly string $adminEmail
    ) {}
}
