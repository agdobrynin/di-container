> [!TIP]
> При конфигурировании тега через метод `bindTag()` и передаче **метода-приоритета** через метаданные используйте константу `\Kaspi\DiContainer\TAG_PRIORITY_METHOD` чтобы избежать ошибки в написании имени метаданных:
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
