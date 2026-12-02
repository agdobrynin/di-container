<?php
declare(strict_types=1);

use App\Service\Baz;
use App\Service\Foo;

use function Kaspi\DiContainer\{diAutowire, diGet, diParameter};

return static function (): Generator {
    yield diAutowire(Foo::class)
        ->bindArguments(//[!code ++]
            diGet(Baz::class),//[!code ++]
            diParameter('app.secure_string'),//[!code ++]
        );//[!code ++]
};
