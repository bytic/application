# ByTIC Application

Application package for the ByTIC framework.

## Front controller

The front controller follows the Symfony convention: `public/index.php` returns a kernel and
[`symfony/runtime`](https://symfony.com/doc/current/components/runtime.html) takes care of creating the request,
sending the response and terminating the kernel.

Install the runtime. It is a Composer plugin, so it has to be allowed:

```bash
composer config allow-plugins.symfony/runtime true
composer require symfony/runtime bytic/http
```

Then copy [`stubs/public/index.php`](stubs/public/index.php) to `public/index.php`, using your own application class
if you have one:

```php
use App\Application;
use Nip\Application\Kernel;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

return static function (array $context): Kernel {
    return new Kernel(new Application(dirname(__DIR__)));
};
```

`Nip\Application\Kernel` plays the role of Symfony's `App\Kernel`. On the first request it bootstraps the application,
then hands the request to the HTTP kernel bound to `Nip\Http\Kernel\KernelInterface`. If the application does not bind
one, `Nip\Http\Kernel\Kernel` is used.

`$context` holds the environment variables, including `APP_ENV` and `APP_DEBUG`. The runtime loads the `.env` file from
the project directory. If the file is somewhere else, set `extra.runtime.dotenv_path` in your `composer.json`.

### Without symfony/runtime

The kernel is a regular Symfony `HttpKernelInterface`, so it can also be run by hand:

```php
use Nip\Application\Application;
use Nip\Application\Kernel;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

$kernel = new Kernel(new Application(dirname(__DIR__)));
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
```

Existing front controllers that call `Nip\Http\Kernel\Kernel` directly keep working.

## Symfony bundles

Bundles are set up as in a Symfony application. List them in `config/bundles.php`:

```php
return [
    Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
];
```

and configure them in `config/packages/*.php` (or `.yaml`, with `symfony/yaml` installed). Files in
`config/packages/{APP_ENV}/` are only loaded for that environment. Most bundles need FrameworkBundle.

```php
// config/packages/framework.php
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', [
        'secret' => '%env(APP_SECRET)%',
        'http_method_override' => false,
        'handle_all_throwables' => true,
    ]);
};
```

A Symfony kernel then builds the container and the ByTIC container works on top of it, so service providers keep
working. With `bytic/event-dispatcher`, bundles and ByTIC packages share one event dispatcher. Without
`config/bundles.php` nothing changes.

The container is compiled into `storage/cache/symfony/{APP_ENV}`. Unless `APP_DEBUG` is on, delete that directory when
the bundles or their configuration change, for example on each deployment.

### Symfony routes

Routing works when `bytic/router` is installed and `framework.router` is configured:

```php
$container->extension('framework', [
    // ...
    'router' => ['utf8' => true],
]);
```

Symfony routes are loaded from `config/routes/*`, `config/routes/{APP_ENV}/*` and `config/routes.php` (or `.yaml`):

```php
// config/routes/controllers.php
return static function (RoutingConfigurator $routes): void {
    $routes->import('../../src/Controller/', 'attribute');
};
```

There is one router. It has these routes and the ByTIC ones from `routes.php`, so either side can generate URLs for the
other. ByTIC routes are matched first, and win when two routes have the same name. All requests go through the same
middleware as before. After it, a route with a `_controller` runs that Symfony controller, and other routes go to the
ByTIC dispatcher.

Symfony's redirect between `/path` and `/path/` is not done, as the ByTIC router does not have it. The compiled routes
are stored with the container, see above. When `config/bundles.php` exists, `config/routes.php`, `config/routes/` and
the `config/reference.php` that Symfony generates are not loaded as configuration.

### Records in controllers

With FrameworkBundle and `bytic/orm` 2.2, a controller can ask for a record, as for an entity of Doctrine:
`#[Route('/posts/{slug:post}')] public function show(Post $post)`. See the README of `bytic/orm`.

### Things to know

- `framework.translator` is off by default, because `bytic/translation` provides `translator`.
- Exceptions are logged and rendered by the ByTIC HTTP kernel, not by FrameworkBundle.
- `kernel.controller`, `kernel.controller_arguments` and `kernel.view` are dispatched for Symfony controllers, and for
  ByTIC ones with a version of `bytic/dispatcher` that supports it.
- ByTIC controllers can be services, with autowiring. Those that extend `Nip\Controllers\Controller` are made public
  and not shared, so that each call gets a new one.
- Services of ByTIC service providers cannot be injected into bundle services. The application itself can, as `app`.
- Commands of bundles are not added to the ByTIC console.
