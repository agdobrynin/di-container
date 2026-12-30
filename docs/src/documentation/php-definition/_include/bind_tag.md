Метод `bindTag()` описан интерфейсом `\Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface`.

Сигнатура метода:

```php
DiDefinitionTagArgumentInterface::bindTag(
    string $name,
    array $options = [],
    null|int|string $priority = null
)
```

Параметры:

- `$name` – имя тега.
- `$options` – метаданные тега.
- `$priority` – приоритет тега.

> [!TIP]
> - Раздел документации: [описание работы с тегами](/documentation/tags/index.md).
> - Раздел документации: [метаданные тега](/documentation/tags/tag-metadata.md).

#### Метаданные и плейсхолдер параметра контейнера { #metadata-placeholder }

В параметре `$options` метода `bindTag()` значение метаданных может быть представлено [плейсхолдером из параметров контейнера](/documentation/container-parameters/expression_in_params.md).

Параметр `$priority` метода `bindTag()` так же может использовать плейсхолдер из параметров контейнера для указания значения. Важное замечание – результат получения значения параметра `$priority` через плейсхолдер должен соответствовать типу параметра объявленному в методе.

<div v-if="$frontmatter.showExampleBindTagWithMetadata">

::: code-group
```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php // [!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use Kaspi\DiContainer\DiContainerBuilder;

use function {getenv, putenv};

putenv('APP_ENV=dev');//[!code ++]

$builder = (new DiContainerBuilder())
    ->loadParameters('/app/config/params.php')// [!code highlight]
    ->load('/app/config/services.php');// [!code highlight]

if ('dev' === getenv('APP_ENV')) {//[!code ++]
    $builder->loadParameters('/app/config/params_dev.php');//[!code ++]
}//[!code ++]

$container = $builder->build();
```
<<< @/_code/config/placeholder_bind_tag.php [services.php]
<<< @/_code/config/placeholder_params.php [params.php]
<<< @/_code/config/placeholder_params_dev.php [params_dev.php]

:::

</div>
