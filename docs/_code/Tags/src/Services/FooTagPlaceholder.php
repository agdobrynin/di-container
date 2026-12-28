<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php

namespace App\Services;

use Kaspi\DiContainer\Attributes\Tag;

#[Tag(
    'foo',
    options: [
        'is_staging' => '{app.is_staging}',//[!code ++]
    ],
    priorityMethod: '{foo.priority_method}',//[!code ++]
)]
final class Foo
{
    public static function priorityMethodOne(string $tag, array $options): string
    {
        // …
    }

    public static function priorityMethodTwo(string $tag, array $options): int
    {
        // …
    }
}
