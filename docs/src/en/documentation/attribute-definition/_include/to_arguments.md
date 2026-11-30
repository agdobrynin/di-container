:::: details Injection into a specific parameter can be declared via other attributes.

- [`Autowire`](/en/documentation/attribute-definition/autowire.md) – a PHP class.
- [`InjectBycallable`](/en/documentation/attribute-definition/inject-by-callable.md) – a `callable` type.
- [`DiFactory`](/en/documentation/attribute-definition/di-factory.md) – PHP factory class. [<Badge type="tip small" text="➡️ Learn more" />](/en/documentation/factories/index.md)
- [`Inject`](/en/documentation/attribute-definition/inject.md) – retrieve a value by container identifier.
- [`Parameter`](/en/documentation/attribute-definition/parameter.md) – container parameter. [<Badge type="tip small" text="➡️ Learn more" />](/documentation/container-parameters/index.md)
- [`ParameterRuntime`](/en/documentation/attribute-definition/parameter-runtime.md) – runtime container parameter. [<Badge type="tip small" text="➡️ Learn more" />](/en/documentation/container-parameters/inject_runtime_params.md)
- [`ProxyClosure`](/en/documentation/attribute-definition/proxy-closure.md) – "lazy" dependency.
- [`DiRuntime`](/en/documentation/attribute-definition/di-runtime.md) – runtime definition.
- [`TaggedAs`](/en/documentation/attribute-definition/tagged-as.md) – collection injection. [<Badge type="tip small" text="➡️ Learn more" />](/en/documentation/tags/index.md)

<div v-if="!$frontmatter.hideExampleInListArgViaAttr">
<Badge type="warning" text="Example" />

::: code-group
<<< @/_code/attribute_to_argument/Foo.php
<<< @/_code/attribute_to_argument/Bar.php
<<< @/_code/attribute_to_argument/Baz.php
<<< @/_code/attribute_to_argument/Interfaces/QuxInterface.php
<<< @/_code/attribute_to_argument/Interfaces/BatInterface.php
:::
</div>
::::
