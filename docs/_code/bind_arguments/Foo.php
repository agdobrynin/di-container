<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php // [!code highlight]

namespace App\Services;

use App\Services\Interfaces\QuxInterface;
use Kaspi\DiContainer\Attributes\Autowire;
use Kaspi\DiContainer\Attributes\Inject;
use Kaspi\DiContainer\Attributes\Parameter;

final class Foo
{
    public function __construct(
        #[Autowire(
            Bar::class,
            arguments: [//[!code ++]
                new Inject(Baz::class),//[!code ++]
                new Parameter('app.secure_string'),//[!code ++]
            ],//[!code ++]
        )]
        public readonly QuxInterface $qux
    ) {}
}
