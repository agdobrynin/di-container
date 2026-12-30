<?php
declare(strict_types=1);

// file: /app/src/Services/Bar.php // [!code highlight]

namespace App\Services;


use App\Services\Interfaces\QuxInterface;
use App\Services\Interfaces\BatInterface;

final class Bar implements QuxInterface
{
    public function __construct(
        public readonly BatInterface $bat,
        public readonly string $secureString,
    ) {}
}
