Параметр переменной длины `$argument` передает аргументы сеттер-методу.

При объявлении внедрения зависимости в конкретный параметр сеттер-метода, можно использовать [именованные аргументы](https://www.php.net/manual/ru/functions.arguments.php#functions.named-arguments).

Параметры сеттер-метода не получившие аргументы будут внедрены контейнером самостоятельно, на основании конфигурации.

:::: details 💡 Объявить внедрение в конкретный параметр сеттер-метода можно через другие атрибуты.

<!--@include: attr_to_arg.md-->

<div v-if="!$frontmatter.hideExampleSetupsInListArgViaAttr">
<Badge type="warning" text="Пример" />

::: code-group
<<< @/_code/attribute-definition/setups-args/Foo.php
:::
</div>

::::

Пример использования сеттер-методов для внедрения зависимостей доступен в разделе «[Рецепты](/cookbook/autowire-setup.md)»

