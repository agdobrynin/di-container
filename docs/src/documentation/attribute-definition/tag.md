---
title: Атрибут Tag
outline: [2,4]
---
### Атрибут Tag { #tag }

Атрибут `\Kaspi\DiContainer\Attributes\Tag` объявляет тег и метаданные для PHP-класса.

Конфигурация атрибута:
- `\Attribute::TARGET_CLASS`
- `\Attribute::IS_REPEATABLE`

Сигнатура атрибута:

```php
\Kaspi\DiContainer\Attributes\Tag::__construct(
    string $name,
    array $options = [],
    int|null|string $priority = null,
    ?string $priorityMethod = null
)
```

Параметры:
- `$name` – имя тега.
- `$options` – метаданные тега.
- `$priority` – приоритет тега.
- `$priorityMethod` – «метод приоритета».

> [!TIP]
> - Раздел документации: [описание работы с тегами](/documentation/tags/index.md).
> - Раздел документации: [метаданные тега](/documentation/tags/tag-metadata.md).

### Метаданные и плейсхолдер параметра контейнера { #metadata-placeholder }

В параметрах атрибута `$options`, `$priority` и `$priorityMethod` значение может быть представлено [плейсхолдером из параметров контейнера](/documentation/container-parameters/expression_in_params.md). Важное замечание – результат получения значения параметра через плейсхолдер должен соответствовать типу параметра атрибута.

Пример установки значений через атрибут `\Kaspi\DiContainer\Attributes\Tag`:

<<< @/_code/Tags/src/Services/FooTagPlaceholder.php [Foo.php]

<!--@include: ../_include/term_notes.md-->
