---
title: Атрибут TaggedAs
outline: [2,4]
---
### Атрибут TaggedAs { #taggedas }

Атрибут `\Kaspi\DiContainer\Attributes\TaggedAs` внедряет коллекцию элементов из контейнера отмеченных тегом с одинаковым именем.

Конфигурация атрибута:
- `\Attribute::TARGET_PARAMETER`
- `\Attribute::IS_REPEATABLE`

Сигнатура атрибута:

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

Параметры:
- `$name` – имя тега или FQNC [^FQCN] интерфейса.
- `$isLazy` – «ленивая коллекция».
- `$priorityDefaultMethod` – извлечение приоритета из метода PHP-класса по умолчанию.
- `$useKeys` – использовать строковые идентификаторы элементов коллекции.
- `$key` – извлечение идентификатора элемента коллекции по имени метаданных из тега.
- `$keyDefaultMethod` – извлечение идентификатора элемента коллекции из метода PHP-класса по умолчанию.
- `$containerIdExclude` – исключить из коллекции элементы по идентификатору контейнера.
- `$selfExclude` – исключить из коллекции вызывающий PHP-класс.

<!--@include: ../_include/need_import_php_class.md-->

> [!TIP]
> Изучите разделы документации
> - «[Объявление тега через атрибут](../tags/attribute-definition-tag.md)».
> - «[Работа с тегами в контейнере](../tags/index.md)».


### Плейсхолдер параметра контейнера { #placeholder }

В параметрах `$priorityDefaultMethod`и `$keyDefaultMethod` атрибута значение может быть представлено [плейсхолдером из параметров контейнера](../container-parameters/expression_in_params.md). Важное замечание – результат получения значения параметра через плейсхолдер должен соответствовать типу параметра атрибута.

Пример установки значений через плейсхолдер параметра контейнера:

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
