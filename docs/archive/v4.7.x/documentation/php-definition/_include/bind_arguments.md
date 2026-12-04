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

<!--@include: helper_fn_to_arg.md-->

> [!WARNING]
> Метод `bindArguments()` перезаписывает ранее добавленные аргументы.
