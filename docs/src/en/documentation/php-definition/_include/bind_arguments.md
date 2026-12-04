The `bindArguments()` method for defining parameters is described by the `\Kaspi\DiContainer\Interfaces\DiDefinition\DiDefinitionArgumentsInterface` interface.

Method signature:

```php
DiDefinitionArgumentsInterface::bindArguments(
    mixed ...$argument
)
```

Parameters:
- `$argument` – arguments.

When specifying how a dependency should be injected into a particular parameter using `bindArguments()`, you can use [named arguments](https://www.php.net/manual/en/functions.arguments.php#functions.named-arguments).

If the method does not explicitly specify how a dependency should be injected into a given parameter, the container will handle the injection automatically based on its configuration.

:::: details 💡 Injection into a specific parameter can be declared using other helper functions.

<!--@include: helper_fn_to_arg.md-->

<div v-if="!$frontmatter.hideExampleInListBindArgs">
<Badge type="warning" text="Example" />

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
> The `bindArguments()` method overwrites any previously added arguments.
