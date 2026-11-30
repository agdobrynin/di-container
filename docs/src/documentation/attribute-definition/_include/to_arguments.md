:::: details Объявить внедрение в конкретный параметр можно через другие атрибуты.

- [`Autowire`](/documentation/attribute-definition/autowire.md) – PHP-класс.
- [`InjectBycallable`](/documentation/attribute-definition/inject-by-callable.md) – вызываемый тип.
- [`DiFactory`](/documentation/attribute-definition/di-factory.md) – PHP-класс фабрика. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/factories/index.md)
- [`Inject`](/documentation/attribute-definition/inject.md) – извлечь значение по идентификатору контейнера.
- [`Parameter`](/documentation/attribute-definition/parameter.md) – параметр контейнера. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/container-parameters/index.md)
- [`ParameterRuntime`](/documentation/attribute-definition/parameter-runtime.md) – параметр контейнера времени выполнения. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/container-parameters/inject_runtime_params.md)
- [`ProxyClosure`](/documentation/attribute-definition/proxy-closure.md) – «ленивая» зависимость.
- [`DiRuntime`](/documentation/attribute-definition/di-runtime.md) – внедрение объекта времени выполнения.
- [`TaggedAs`](/documentation/attribute-definition/tagged-as.md) – внедрение коллекции. [<Badge type="tip small" text="➡️ Узнать подробнее" />](/documentation/tags/index.md)

<div v-if="!$frontmatter.hideExampleInListArgViaAttr">
<Badge type="warning" text="Пример" />

::: code-group
<<< @/_code/attribute_to_argument/Foo.php
<<< @/_code/attribute_to_argument/Bar.php
<<< @/_code/attribute_to_argument/Baz.php
<<< @/_code/attribute_to_argument/Interfaces/QuxInterface.php
<<< @/_code/attribute_to_argument/Interfaces/BatInterface.php
:::
</div>
::::