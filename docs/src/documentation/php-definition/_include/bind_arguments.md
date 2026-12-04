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

<!--@include: helper_fn_to_arg.md-->

<div v-if="!$frontmatter.hideExampleInListBindArgs">
<Badge type="warning" text="Пример" />

::: code-group
<<< @/_code/bind_arguments/services.php
<<< @/_code/bind_arguments/FooWithoutAttr.php [Foo.php]
<<< @/_code/bind_arguments/Bar.php
<<< @/_code/bind_arguments/Baz.php
<<< @/_code/bind_arguments/Interfaces/QuxInterface.php
<<< @/_code/bind_arguments/Interfaces/BatInterface.php
::: 

</div>

::::

> [!WARNING]
> Метод `bindArguments()` перезаписывает ранее добавленные аргументы.
