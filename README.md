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
