---
title: Tag metadata
outline: [2,4]
---
### Tag metadata { #title }

Tag metadata is specified as a key-value pair:
- **metadata name** – an arbitrary, non-empty string.
- **value** – a [scalar type](https://www.php.net/manual/en/language.types.type-system.php#language.types.type-system.atomic.scalar), `null`, or an array consisting of these types.

Tag metadata is passed via the `$options` parameter in the `bindTag()`[^BindTag] method
or within the [`\Kaspi\DiContainer\Attributes\Tag`](../attribute-definition/tag.md) attribute.
<span id="reserved-keys"/>

> [!WARNING]
> In the metadata, the name `priority.method` is reserved for the **priority method**.
> ```php
> $options = [
>   'foo' => 'bar',
>   'baz' => true,
>   'priority.method' => 'getPriority'// [!code focus]
> ]
> ```
> More about [priority in the collection](collection-priority/priority-by-method.md).

<!--@include: collection-priority/_include/tip_priority_method_const.md-->

### Using container parameter placeholders { #using-placeholders }

Tag metadata can be represented by [container parameter placeholders](../container-parameters/expression_in_params.md). You can specify these placeholders within metadata values via the `$options` parameter of the `bindTag()` method, as well as within the [`\Kaspi\DiContainer\Attributes\Tag` attribute](../attribute-definition/tag.md).

For the metadata to be successfully assembled, the container parameters must be correctly [registered within the container](../container-parameters/declare_params.md).

#### Declaration in configuration files { #placeholder-php-definition }

An example of setting values via the `bindTag()` method in a configuration file:

```php
<?php
declare(strict_types=1);

// file: /app/config/services.php

use function Kaspi\DiContainer\diAutowire;
use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;

return static function (): Generator {
    return diAutowire(Foo::class)
        ->bindTag(
            'foo',
            options: [
                TAG_PRIORITY_METHOD => '{foo.priority_method}',// [!code ++]
                'is_staging' => '{app.is_staging}',// [!code ++]
            ],
    );
};
```

> [!TIP]
> Using a container parameter placeholder is allowed for reserved metadata, in the **priority-method** example `TAG_PRIORITY_METHOD` would be set from a container parameter named `'foo.priority_method'`.

#### Declaration via attributes { #placeholder-in-attribute }

An example of setting values using the `\Kaspi\DiContainer\Attributes\Tag` attribute:

```php
<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php

namespace App\Services;

use Kaspi\DiContainer\Attributes\Tag;

#[Tag(
    'foo',
    options: [
        'is_staging' => '{app.is_staging}',// [!code ++]
    ],
    priorityMethod: '{foo.priority_method}',// [!code ++]
)]
final class Foo
{
    // …    
}

```

> [!TIP]
> For the `\Kaspi\DiContainer\Attributes\Tag` attribute, using a placeholder as a value is permitted for the `$priority` and `$priorityMethod` parameters.

<!--@include: ../php-definition/_include/bind_notes.md-->
