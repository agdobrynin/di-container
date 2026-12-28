<?php
declare(strict_types=1);

// file: /app/config/services.php

use App\Services\Foo;

use function Kaspi\DiContainer\diAutowire;

return static function (): Generator {
    diAutowire(Foo::class)
        ->bindTag(
            'tag.baz',
            options: [
                'is_staging' => '{params.is_staging}',//[!code ++]
                'api' => '{api.host}:{api:port}',//[!code ++]
            ],
            priority: '{foo_priority}',//[!code ++]
        );
};
