The variable-length parameter `$argument` passes arguments to the setter method.

When declaring dependency injection for a specific parameter of a setter method, you can use [named arguments](https://www.php.net/manual/en/functions.arguments.php#functions.named-arguments).

Setter method parameters that do not receive arguments will be injected by the container automatically, based on the configuration.

:::: details 💡 Injection into a specific parameter of a setter method can be declared via other attributes.

<!--@include: attr_to_arg.md-->

<div v-if="!$frontmatter.hideExampleSetupsInListArgViaAttr">
<Badge type="warning" text="Example" />

::: code-group
<<< @/_code/attribute-definition/setups-args/Foo.php
:::
</div>

::::

An example of using setter methods for dependency injection can be found in the [Cookbook](/en/cookbook/autowire-setup.md) section.