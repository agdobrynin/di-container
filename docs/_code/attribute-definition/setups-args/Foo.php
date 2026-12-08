<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php [!code highlight]

namespace App\Services;

use Kaspi\DiContainer\Attributes\Setup;
use Kaspi\DiContainer\Attributes\{Inject, DiFactory, Parameter};//[!code ++]

final class Foo
{
    // …

    #[Setup(
        new Inject('services.bar')//[!code ++]
    )]
    #[Setup(
        new DiFactory(//[!code ++]
            [Configurator::class, 'configBar'],//[!code ++]
            arguments: [new Parameter('app.secure_string')],//[!code ++]
        )//[!code ++]
    )]
    public function doInjectDependency(QuxInterface $qux): void
    {
        // …
    }

    // …
}
