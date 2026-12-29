The `bindTag()` method is defined by the `\Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionTagArgumentInterface` interface.

Method signature:

```php
DiDefinitionTagArgumentInterface::bindTag(
    string $name,
    array $options = [],
    null|int|string $priority = null
)
```

Parameters:

- `$name` – the name of the tag.
- `$options` – the tag's metadata.
- `$priority` – the priority of the tag.

> [!TIP]
> - Documentation section: [description of working with tags](/en/documentation/tags/index.md).
> - Documentation section: [tag metadata](/en/documentation/tags/tag-metadata.md).

#### Metadata and container parameter placeholder { #metadata-placeholder }

In the `$options` parameter of the `bindTag()` method, the metadata value can be represented by a [placeholder from container parameters](/en/documentation/container-parameters/expression_in_params.md).

The `$priority` parameter of the `bindTag()` method can also use a container parameter placeholder to specify its value. It is important to note that the value retrieved via such a placeholder must match the parameter type declared in the method.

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
