---
title: Хелпер функция diTaggedAs()
outline: [2,4]
---
### Хелпер функция diTaggedAs() { #ditaggedas }

Хелпер функция `diTaggedAs()` внедряет коллекцию элементов из контейнера отмеченных тегом.

Сигнатура функции:

```php
use Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionNoArgumentsInterface;

\Kaspi\DiContainer\diTaggedAs(
    string $tag,
    bool $isLazy = true,
    ?string $priorityDefaultMethod = null,
    bool $useKeys = true,
    ?string $key = null,
    ?string $keyDefaultMethod = null,
    array|string $containerIdExclude = '',
    bool $selfExclude = true
): DiDefinitionNoArgumentsInterface
```

Параметры:
- `$name` – имя тега или FQNC [^FQCN] PHP интерфейса.
- `$isLazy` – «ленивая коллекция».
- `$priorityDefaultMethod` – извлечение приоритета из метода PHP-класса по умолчанию.
- `$useKeys` – использовать строковые идентификаторы элементов коллекции.
- `$key` – извлечение идентификатора элемента коллекции по имени метаданных из тега.
- `$keyDefaultMethod` – извлечение идентификатора элемента коллекции из метода PHP-класса по умолчанию.
- `$containerIdExclude` – исключить из коллекции элементы по идентификатору контейнера.
- `$selfExclude` – исключить из коллекции вызывающий PHP-класс.

У хелпер функции нет дополнительных методов.

<!--@include: ../_include/need_import_php_class.md-->

> [!TIP]
> Изучите раздел документации «[Объявление тега в файлах конфигураций](../tags/php-definition-tag.md)».
> 
> Для подробного ознакомления с механизмом формирования **приоритетов элементов коллекции, идентификаторов элементов коллекции** изучите раздел документации «[Работа с тегами в контейнере](../tags/index.md)».


### Плейсхолдер параметра контейнера { #placeholder }

В параметрах хелпер функции `$priorityDefaultMethod`и `$keyDefaultMethod` значение может быть представлено [плейсхолдером из параметров контейнера](../container-parameters/expression_in_params.md). Важное замечание – результат получения значения параметра через плейсхолдер должен соответствовать типу параметра хелпер функции.

Пример установки значений через плейсхолдер параметра контейнера:

```php
<?php
declare(strict_types=1);

// file: /app/config/services.php

use App\Services\Foo;

use function Kaspi\DiContainer\{diAutowire, diTaggedAs};

return static function(): Generator {
    yield diAutowire(Foo::class)
        ->bindArguments(
            diTaggedAs(
                'tag.baz',
                priorityDefaultMethod: '{baz.default_priority_method}'//[!code ++]
            )
        );
};
```

<!--@include: ../_include/term_notes.md-->
