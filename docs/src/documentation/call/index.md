---
outline: [2,4]
title: Метод контейнера для вызываемых типов
---
### Метод контейнера для вызываемых типов { #title }

Контейнер реализует интерфейс `\Kaspi\DiContainer\Interfaces\DiContainerCallInterface`
который предоставляет метод `invoke()` для исполнения любых вызываемых типов[^CallableType] или значений, которые могут быть преобразованы контейнером к `callable` типу.

**Важная особенность метода `invoke()` – внедрение зависимостей в параметры вызываемых типов происходит автоматически на основании конфигурации контейнера.**

Метод `invoke()` может выполнить любой `callable` тип, что означает:
- Анонимная функция.
- Функция.
- Статический метод PHP-класса.
- Метод PHP объекта.
- PHP объект реализующий [магический метод `__invoke()`](https://www.php.net/manual/ru/language.oop5.magic.php#object.invoke).
- **Метод `invoke()` может преобразовать** к `callable` типу и выполнить нестатический метод PHP-класса:
  - Выполнение нестатического метода PHP-класса:
    ```php
    $container->invoke([App\Services\Foo::class, 'methodName']);
    $container->invoke(App\Services\Foo::class.'::methodName');
    ```
  - Выполнение магического метода `__invoke()` в PHP-классе:
    ```php
    $container->invoke(App\Services\FooService::class);
    ```

Сигнатура метода:

```php 
\Kaspi\DiContainer\Interfaces\DiContainerCallInterface::invoke(
    array|callable|string $definition,
    array $arguments = [],
)
``` 

Параметры:
- `$definition` - вызываемый тип или значение преобразуемое к `callable` типу.
- `$arguments` - аргументы вызываемого типа.

#### Аргументы вызываемого типа { #args }

Параметр `$arguments` метода `invoke()` передает аргументы вызываемому типу.

При объявлении внедрения зависимости в конкретный параметр, указывайте в качестве ключа массива в `$arguments` имя этого параметра.

Параметры не получившие аргументы через `$arguments` будут внедрены контейнером самостоятельно, на основании конфигурации.

### Нестатический метод PHP-класса { #example-php-class }

Получить результат вызова метода `\App\Controllers\PostController::store()` с передачей аргумента для параметра `$name`.

::: code-group

```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php //[!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use App\Controllers\PostController;
use Kaspi\DiContainer\DiContainerBuilder;

$container = (new DiContainerBuilder())
    ->import(namespace: 'App\\', src: '/app/src')//[!code highlight]
    ->build();

$result = $container->invoke(
    [//[!code ++]
        PostController::class,//[!code ++]
        'store'//[!code ++]
    ],//[!code ++]
    ['Ivan']//[!code ++]
);

var_dump($result);
```

```php [PostController.php]
<?php
declare(strict_types=1);

// file: /app/src/Controllers/PostController.php //[!code highlight]

namespace App\Controllers;

use App\Services\ServiceOne;

use function {sprintf, var_export};

final class PostController
{
    public function __construct(private ServiceOne $serviceOne) {}
    
    public function store(string $name)
    {
        $this->serviceOne->save($name);
        
        return sprintf('The name %s saved!', var_export($name, true));
    }
}
```

<<< @/_code/src/Services/ServiceOne.php

:::

Выполните в терминале команду:

```shell
php /app/src/container_build.php
```

Появится сообщение вида:

```console
string(22) "The name 'Ivan' saved!"
```

Фактически метод `invoke()` выполнит создание экземпляра класса `\App\Controllers\PostController` с внедрением зависимостей в конструктор и вызовет метод `\App\Controllers\PostController::store()`:

```php
// будет выполнено
(new \App\Controllers\PostController(serviceOne: new ServiceOne()))
    ->post('Ivan')
```

### Магический метод __invoke() в PHP-классе { #example-php-class-invoke }

PHP-класс `App\Controllers\SavePostController` реализует магический метод `__invoke()` который может быть выполнен через метод контейнера `invoke()`.

::: code-group

```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php //[!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use App\Controllers\SavePostController;
use Kaspi\DiContainer\DiContainerBuilder;

$container = (new DiContainerBuilder())
    ->import(namespace: 'App\\', src: '/app/src')//[!code highlight]
    ->build();

$result = $container->invoke(
  SavePostController::class,//[!code ++]
  ['name' => 'Ivan']//[!code ++]
);

var_dump($result);
```

```php [SavePostController.php]
<?php
declare(strict_types=1);

// file: /app/src/Controllers/SavePostController.php //[!code highlight]

namespace App\Controllers;

use App\Services\ServiceOne;

use function {sprintf, var_export};

final class SavePostController
{
    // …

    public function __invoke(ServiceOne $serviceOne, string $name)
    {
        $serviceOne->save($name);
        
        return sprintf('The name %s saved!', var_export($name, true));
    }
}
```

<<< @/_code/src/Services/ServiceOne.php

:::

Выполните в терминале команду:

```shell
php /app/src/container_build.php
```

Появится сообщение вида:

```console
string(22) "The name 'Ivan' saved!"
```

### Функция { #example-function }

Функция `\App\Functions\one_service()` принимает два параметра, первый параметр `$service` – контейнер внедрит автоматически на основании конфигурации, второй параметр `$name` необходимо передать в методе контейнера `invoke()`. 

::: code-group


```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php //[!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use Kaspi\DiContainer\DiContainerBuilder;

$container = (new DiContainerBuilder())
    ->import(namespace: 'App\\', src: '/app/src')//[!code highlight]
    ->build();

$result = $container->invoke(
  '\App\Functions\one_service',//[!code ++]
  ['name' => 'Ivan']//[!code ++]
); 

var_dump($result);
```

```php [functions.php]
<?php
declare(strict_types=1);

// file: /app/src/Functions/functions.php //[!code highlight]

namespace App\Functions;

use App\Services\ServiceOne;

use function {sprintf, var_export};

if (!function_exists('App\Functions\one_service')) {
  function one_service(ServiceOne $service, string $name) {
          $service->save($name);
  
          return sprintf('The name %s saved!', var_export($name, true));
  }
}
```

<<< @/_code/src/Services/ServiceOne.php

:::


Выполните в терминале команду:

```shell
php /app/src/container_build.php
```

Появится сообщение вида:

```console
string(22) "The name 'Ivan' saved!"
```

Фактически метод `invoke()` выполнит следующий код:

```php
\App\Functions\one_service(
    new App\Service\ServiceOne(),
    name: 'Ivan',
);
```

### Метод PHP объекта { #example-object-method }

В ряде сценариев использования контейнера метод `invoke()` может оказаться удобным, если вам нужно создать экземпляр PHP-класса, а затем выполнить у него какой-либо метод, при этом внедрение зависимостей в параметры методов происходит автоматически на основании конфигурации контейнера.

::: code-group

```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php // [!code highlight]

require_once __DIR__.'/../vendor/autoload.php';

use Kaspi\DiContainer\DiContainerBuilder;
use App\Services\Foo;

$container = (new DiContainerBuilder())
    ->import(namespace: 'App\\', src: '/app/src')
    ->build();


$foo = new Foo();
$calculateResult = $foo->doCalculateSomething();

if (0 < $calculateResult) {
    $container->invoke([$foo, 'save']);
} else {
    $container->invoke([$foo, 'delete']);
}
```

```php [Foo.php]
<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php // [!code highlight]

namespace App\Services;

final class Foo
{
    // …
    
    public function doCalculateSomething(): int
    {
        // calculate data
    }
    
    public function save(Bar $bar): void
    {
        // …
    }
    
    public function delete(Baz $baz): void
    {
        // …
    }
}
```

```php [Bar.php]
<?php
declare(strict_types=1);

// file: /app/src/Services/Bar.php // [!code highlight]

namespace App\Services;

final class Bar
{
    // …
}
```

```php [Baz.php]
<?php
declare(strict_types=1);

// file: /app/src/Services/Baz.php // [!code highlight]

namespace App\Services;

final class Baz
{
    // …
}
```

:::
<!--@include: ../_include/term_notes.md-->
