<?php

declare(strict_types=1);

namespace Kaspi\DiContainer;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class SensitiveProperty {}
