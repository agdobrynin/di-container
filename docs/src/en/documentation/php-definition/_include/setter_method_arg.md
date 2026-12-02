The `$arguments` parameter passes arguments to a setter method.

When defining dependency injection for a specific parameter, use the name of that parameter as the array key within `$arguments`.

Setter method parameters that do not receive explicit arguments will be injected automatically by the container, based on its configuration.

:::: details 💡Injection into a specific parameter of a setter method can be declared using other helper functions.

<!--@include: helper_fn_to_arg.md-->

::::
