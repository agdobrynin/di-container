Метод передачи аргументов `bindArguments()` для параметров описан интерфейсом `\Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface`.

Сигнатура метода:

```php
DiDefinitionArgumentsInterface::bindArguments(
    mixed ...$argument
)
```

Параметры:
- `$argument` – аргументы.

При указании в методе `bindArguments()` как внедрять зависимость в конкретный параметр, можно использовать [именованные аргументы](https://www.php.net/manual/ru/functions.arguments.php#functions.named-arguments).

Контейнер внедрит зависимости самостоятельно на основании конфигурации, если в аргументах не указано как внедрять зависимость в конкретный параметр.

:::: details 💡Объявить внедрение в конкретный параметр можно через другие хелпер функции.

- [`diAutowire()`](/documentation/php-definition/di-autowire.md) – PHP-класс.
- [`diCallable()`](/documentation/php-definition/by-callable.md) – вызываемый тип.
- [`diFactory()`](/documentation/php-definition/di-factory.md) – PHP-класс фабрика. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/factories/index.md)
- [`diGet()`](/documentation/php-definition/di-get.md) – извлечь значение по идентификатору контейнера.
- [`diParameter()`](/documentation/php-definition/di-parameter.md) – параметр контейнера. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/container-parameters/index.md)
- [`diParameterRuntime()`](/documentation/php-definition/di-parameter-runtime.md) – параметр контейнера времени выполнения. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/container-parameters/inject_runtime_params.md)
- [`diProxyClosure()`](/documentation/php-definition/di-proxy-closure.md) – «ленивая» зависимость.
- [`diTaggedAs()`](/documentation/php-definition/di-tagged-as.md) – внедрение коллекции. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/tags/index.md)

::::

> [!WARNING]
> Метод `bindArguments()` перезаписывает ранее добавленные аргументы.
