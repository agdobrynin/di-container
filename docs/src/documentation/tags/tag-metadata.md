---
title: Метаданные тега
outline: [2,4]
---
### Метаданные тега { #title }

Метаданные тега указывается парой ключ-значение:
- **имя метаданных** – произвольная непустая строка.
- **значение** – [скалярный тип](https://www.php.net/manual/ru/language.types.type-system.php#language.types.type-system.atomic.scalar), `null` или массив состоящий из этих типов.

Метаданные тега передаются через параметр `$options` в методе `bindTag()`[^BindTag]
или в [атрибуте `\Kaspi\DiContainer\Attributes\Tag`](../attribute-definition/tag.md).

<span id="reserved-keys"/>

> [!WARNING]
> В метаданных зарезервировано имя `priority.method` для **метода-приоритета**.
> ```php
> $options = [
>   'foo' => 'bar',
>   'baz' => true,
>   'priority.method' => 'getPriority'// [!code focus]
> ]
> ```
> Подробнее о [приоритете в коллекции](collection-priority/priority-by-method.md).

> [!TIP]
> При конфигурировании тега через метод `bindTag()` и передаче **метода-приоритета** через метаданные используйте константу `\Kaspi\DiContainer\TAG_PRIORITY_METHOD` чтобы избежать ошибки в написании имени метаданных:
> ```php
> <?php
> 
> use function Kaspi\DiContainer\diAutowire;
> use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;// [!code focus]
> 
> return static function (): Generator {
>     return diAutowire(Foo::class)
>         ->bindTag(
>             'foo',
>             options: [
>                 TAG_PRIORITY_METHOD => 'getPriority'// [!code focus]
>             ],
>     );
> };
> ```

### Использование плейсхолдеров параметров контейнера { #using-placeholders }

В значении метаданных тега можно использовать [плейсхолдеры параметров контейнера](../container-parameters/expression_in_params.md). Указывать плейсхолдеры в значении метаданных можно в параметре `$options` в методе `bindTag()` и в [атрибуте `\Kaspi\DiContainer\Attributes\Tag`](../attribute-definition/tag.md).

Для успешной сборки метаданных необходимо чтобы параметры контейнера были корректно [зарегистрированы в контейнере](../container-parameters/declare_params.md). 

#### Объявление в файлах конфигураций { #placeholder-php-definition }

Пример установки значений через метод `bindTag()` в файле конфигураций:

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
> Использование плейсхолдера параметра контейнера допустимо для зарезервированных метаданных, в примере **метод-приоритета** `TAG_PRIORITY_METHOD` будут установлен из параметра контейнера с именем `'foo.priority_method'`.

#### Объявление через атрибуты { #placeholder-in-attribute }

Пример установки значений через атрибут `\Kaspi\DiContainer\Attributes\Tag`:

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
> Для атрибута `\Kaspi\DiContainer\Attributes\Tag` использование в качестве значений плейсхолдера допустимо для параметров `$priority` и `$priorityMethod`.

<!--@include: ../php-definition/_include/bind_notes.md-->
