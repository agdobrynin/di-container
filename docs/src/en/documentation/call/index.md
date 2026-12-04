---
outline: [2,4]
title: Container method for callable types
---
### Container method for callable types { #title }

The container implements the `\Kaspi\DiContainer\Interfaces\DiContainerCallInterface` interface, which provides an `invoke()` method for executing any callable types[^CallableType] or values that the container can convert into a `callable` type.

**An important feature of the `invoke()` method is that dependency injection into the parameters of these callable types occurs automatically, based on the container's configuration.**

The `invoke()` method can execute any `callable` type, which means:
- Anonymous function.
- Function.
- Static method of a PHP class.
- Method of a PHP object.
- A PHP object that implements the [magic method `__invoke()`](https://www.php.net/manual/en/language.oop5.magic.php#object.invoke).
- **The `invoke()` method can convert** a non-static method of a PHP class into a `callable` type and execute it:
  - Executing a non-static method of a PHP class:
    ```php
    $container->invoke([App\Services\Foo::class, 'methodName']);
    $container->invoke(App\Services\Foo::class.'::methodName');
    ```
  - Executing the `__invoke()` magic method in a PHP class:
    ```php
    $container->invoke(App\Services\FooService::class);
    ```

Method signature:

```php 
\Kaspi\DiContainer\Interfaces\DiContainerCallInterface::invoke(
    array|callable|string $definition,
    array $arguments = [],
)
``` 

Parameters:
- `$definition` – a callable type or a value that can be converted into a `callable` type.
- `$arguments` – arguments for the callable type.

#### Arguments { #args }

The `$arguments` parameter of the `invoke()` method passes arguments to the callable type.

When declaring dependency injection for a specific parameter, use the name of that parameter as the array key within `$arguments`.

Parameters that do not receive arguments via `$arguments` will be injected by the container automatically, based on the configuration.

### Non-static method of a PHP class { #example-php-class }

Get the result of calling the `\App\Controllers\PostController::store()` method, passing an argument for the `$name` parameter.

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

Run the following command in the terminal:

```shell
php /app/src/container_build.php
```

A message like the following will appear:

```console
string(22) "The name 'Ivan' saved!"
```

In effect, the `invoke()` method will instantiate the `\App\Controllers\PostController` class injecting dependencies into its constructor and then invoke the `\App\Controllers\PostController::store()` method:

```php
(new \App\Controllers\PostController(serviceOne: new ServiceOne()))
    ->post('Ivan')
```

### The __invoke() magic method in a PHP class { #example-php-class-invoke }

The PHP class `App\Controllers\SavePostController` implements the magic method `__invoke()`, which can be executed via the container's `invoke()` method.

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

Run the following command in the terminal:

```shell
php /app/src/container_build.php
```

A message like the following will appear:

```console
string(22) "The name 'Ivan' saved!"
```

### PHP Function { #example-function }

The `\App\Functions\one_service()` function accepts two parameters: the first parameter, `$service`, is automatically injected by the container based on its configuration, while the second parameter, `$name`, must be passed via the container's `invoke()` method.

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


Run the following command in the terminal:

```shell
php /app/src/container_build.php
```

A message like the following will appear:

```console
string(22) "The name 'Ivan' saved!"
```

In effect, the `invoke()` method will execute the following code:

```php
\App\Functions\one_service(
    new App\Service\ServiceOne(),
    name: 'Ivan',
);
```

### PHP object method{ #example-object-method }

In some container usage scenarios, the `invoke()` method can be convenient if you need to instantiate a PHP class and then execute one of its methods, with dependency injection into the method parameters occurring automatically based on the container's configuration.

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
