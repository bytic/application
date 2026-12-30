<?php

namespace Nip\Application;

use Nip\Http\Kernel\KernelInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\TerminableInterface;

/**
 * Entry point for the front controller (public/index.php).
 *
 * It plays the role of Symfony's own Kernel class: it boots the application on
 * the first request and hands the request over to the HTTP kernel.
 */
class Kernel implements HttpKernelInterface, TerminableInterface
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
    {
        $this->boot();

        return $this->getHttpKernel()->handle($request, $type, $catch);
    }

    public function terminate(Request $request, Response $response): void
    {
        // Nothing to clean up if no request was handled
        if (!$this->app->hasBeenBootstrapped()) {
            return;
        }

        $kernel = $this->getHttpKernel();
        if (method_exists($kernel, 'terminate')) {
            $kernel->terminate($request, $response);
        }
    }

    /**
     * Bootstrap the application. Safe to call more than once.
     */
    public function boot(): void
    {
        if ($this->app->hasBeenBootstrapped()) {
            return;
        }

        if (!$this->app->hasContainer()) {
            $this->app->initContainer();
        }
        if (!$this->app->has('app')) {
            $this->app->share('app', $this->app);
        }

        $this->app->bootstrap();
    }

    public function getApplication(): Application
    {
        return $this->app;
    }

    protected function getHttpKernel(): HttpKernelInterface
    {
        return $this->app->get(KernelInterface::class);
    }
}
