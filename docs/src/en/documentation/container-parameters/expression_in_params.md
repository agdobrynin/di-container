---
outline: [2,4]
title: Container parameter placeholder
---
### Container parameter placeholder { #title }

A placeholder allows you to substitute values from other container parameters. To include a placeholder in a parameter value, you must specify the parameter name by enclosing it in `{` and `}` characters.

The value `'{emails.admin}'` will be interpreted as retrieving the value of a container parameter named `'emails.admin'`.

You can combine placeholders within the value of a container parameter.

> [!TIP]
> When combining placeholders within a string parameter, it is permissible to combine both numeric and string parameter values.
> 
> ```php
> <?php
> 
>   return [
>       'api.host' => 'api.example.com',
>       'api.host_port' => 8080,
>       'api.url' => '{api.host}:{api.host_port}',
>   ];
> ```
> Значение параметра `'api.url'` будет приведено к строке `'api.example.com:8080'`.


### Example of using placeholders { #example }

PHP classes:

```php
<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php //[!code highlight]

namespace App\Services;

final class Foo
{
    public function __construct(
        public readonly string $imagesPath,
        public readonly string $emails,
        public readonly array $notifyTo,
    ) {}    
}
```

Inject values into the constructor of the PHP class `\App\Services\Foo` via container parameters.

Container parameter configuration files:

::: code-group
<<< @/_code/config/app_params.php
<<< @/_code/config/dev_params.php
:::

The container parameter configuration file `app_params.php` contains the primary scalar values for parameters, while `dev_params.php` uses placeholders to construct the appropriate values for specific parameters.


#### Declarations of implementation in the configuration file { #example-php-definition }

In the `services.php` configuration file, declare an injection into the constructor of the PHP class `\App\Services\Foo` using the [`diParameter()`](../php-definition/di-parameter.md) helper function.

::: code-group

```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php // [!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use Kaspi\DiContainer\DiContainerBuilder;
use App\Services\Foo;

$container = (new DiContainerBuilder())
    ->loadParameters(// [!code highlight]
        '/app/config/app_params.php',// [!code highlight]
        '/app/config/dev_params.php',// [!code highlight]
    )// [!code highlight]
    ->load('/app/config/services.php')// [!code highlight]
    ->build();

$foo = $container->get(Foo::class);

var_dump($foo->imagesPath);
var_dump($foo->emails);
var_dump($foo->notifyTo);
```

```php [services.php]
<?php
declare(strict_types=1);

// file: /app/config/services.php

use App\Services\Foo;

use function Kaspi\DiContainer\{diAutowire, diParameter};

return static function (): Generator {
    yield diAutowire(Foo::class)
        ->bindArguments(//[!code ++]
            imagesPath: diParameter('storage.images'),//[!code ++]
            emails: diParameter('emails.as_string'),//[!code ++]
            notifyTo: diParameter('emails.as_array'),//[!code ++]
        );//[!code ++]
};
```
<<< @/_code/config/app_params.php
<<< @/_code/config/dev_params.php
::: 

Run the following command in the terminal:

```shell
php /app/src/container_build.php
```

A message like the following will appear:

```console
string(19) "/var/storage/images"
string(38) "admin@example.com, manager@example.com"
array(2) {
  [0]=>
  string(17) "admin@example.com"
  [1]=>
  string(19) "manager@example.com"
}
```

#### Declaring implementation via attributes { #example-attribute-definition }

Inject container parameters into the constructor of the PHP class `\App\Services\Foo` using the `\Kaspi\DiContainer\Attributes\Parameter` attribute.

::: code-group

```php [Foo.php]
<?php
declare(strict_types=1);

// file: /app/src/Services/Foo.php //[!code highlight]

namespace App\Services;

use Kaspi\DiContainer\Attributes\Parameter;//[!code ++]

final class Foo
{
    public function __construct(
        #[Parameter('storage.images')]//[!code ++]
        public readonly string $imagesPath,
        #[Parameter('emails.as_string')]//[!code ++]
        public readonly string $emails,
        #[Parameter('emails.as_array')]//[!code ++]
        public readonly array $notifyTo,
    ) {}    
}
```
:::

::: code-group
```php [container_build.php]
<?php
declare(strict_types=1);

// file: /app/src/container_build.php // [!code highlight]

require_once __DIR__.'/../vendor/autoload.php';//[!code warning]

use Kaspi\DiContainer\DiContainerBuilder;
use App\Services\Foo;

$container = (new DiContainerBuilder())
    ->loadParameters(// [!code highlight]
        '/app/config/app_params.php',// [!code highlight]
        '/app/config/dev_params.php',// [!code highlight]
    )// [!code highlight]
    ->import(namespace: 'App\\', src: '/app/src')// [!code highlight]
    ->build();

$foo = $container->get(Foo::class);

var_dump($foo->imagesPath);
var_dump($foo->emails);
var_dump($foo->notifyTo);
```

<<< @/_code/config/app_params.php
<<< @/_code/config/dev_params.php
:::

Run the following command in the terminal:

```shell
php /app/src/container_build.php
```

A message like the following will appear:

```console
string(19) "/var/storage/images"
string(38) "admin@example.com, manager@example.com"
array(2) {
  [0]=>
  string(17) "admin@example.com"
  [1]=>
  string(19) "manager@example.com"
}
```

### Character escaping { { #escape-symbol }

To escape the `{` character within a string, you must double it — `<code v-pre>{{</code> — to prevent it from being interpreted as a container parameter placeholder.

Let's look at an example: the container parameter `'params.foo'` should be represented by the string `'foo{bar}baz'`. Since the `{` character is reserved for the container parameter placeholder, it must be escaped, to do this the value must be represented by the string <code v-pre>'foo{{bar}baz'</code>.

```php
<?php

// file: /app/config/escaped_parameters.php //[!code highlight]

return [
     'params.foo' => 'foo{{bar}baz',
];
```

