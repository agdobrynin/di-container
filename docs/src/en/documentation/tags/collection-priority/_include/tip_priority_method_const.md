> [!TIP]
When configuring a tag via the `bindTag()` method and passing a **priority method** through metadata, use the `\Kaspi\DiContainer\TAG_PRIORITY_METHOD` constant to avoid typos in the metadata name:
> ```php
> <?php
> 
> use function Kaspi\DiContainer\diAutowire;
> use const Kaspi\DiContainer\TAG_PRIORITY_METHOD;// [!code focus]
> 
> return static function (): Generator {
>     return diAutowire(Foo::class)
>         ->bindTag(
>             'foo',
>             options: [
>                 TAG_PRIORITY_METHOD => 'getPriority'// [!code focus]
>             ],
>     );
> };
> ```
