---
title: TaggedAs attribute
outline: [2,4]
---
### TaggedAs attribute { #taggedas }

The `\Kaspi\DiContainer\Attributes\TaggedAs` attribute injects a collection of items from the container that are marked with a tag of the same name.

Attribute configuration:
- `\Attribute::TARGET_PARAMETER`
- `\Attribute::IS_REPEATABLE`

Attribute signature:

```php
\Kaspi\DiContainer\Attributes\TaggedAs::__construct(
    string $name,
    bool $isLazy = true,
    ?string $priorityDefaultMethod = null,
    bool $useKeys = true,
    ?string $key = null,
    ?string $keyDefaultMethod = null,
    array|string $containerIdExclude = '',
    bool $selfExclude = true
)
```

Parameters:
- `$name` – the tag name or the FQCN [^FQCN] of an interface.
- `$isLazy` – enables a "lazy collection."
- `$priorityDefaultMethod` – retrieves the priority from a default method within the PHP class.
- `$useKeys` – uses string identifiers for the collection elements.
- `$key` – retrieves the identifier for a collection element based on a metadata name from the tag.
- `$keyDefaultMethod` – retrieves the identifier for a collection element from a default method within the PHP class.
- `$containerIdExclude` – excludes elements from the collection based on their container ID.
- `$selfExclude` – excludes the calling PHP class from the collection.

<!--@include: ../_include/need_import_php_class.md-->

> [!TIP]
> Read the documentation sections
> - "[Declaring a Tag via an Attribute](../tags/attribute-definition-tag.md)".
> - "[Working with Tags in a Container](../tags/index.md)".

### Container parameter placeholder { #placeholder }

In the `$priorityDefaultMethod` and `$keyDefaultMethod` attribute parameters, the value can be represented by [a placeholder from the container parameters](../container-parameters/expression_in_params.md). It is important to note that the value retrieved from the container parameter must match the expected type for the attribute parameter.

Example of setting values using a container parameter placeholder:

```php
<?php
declare(strict_types=1);

// file: /app/src/Services/Baz.php

namespace App\Service;

use Kaspi\DiContainer\Attributes\TaggedAs;

final class Baz
{
    public function __construct(
    #[TaggedAs(
        'tag.baz',
        priorityDefaultMethod: '{baz.default_priority_method}',//[!code ++]
    )]
    public readonly iterable $collection,
    ) {}
}
```

<!--@include: ../_include/term_notes.md-->
