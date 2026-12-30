<?php

namespace Nip\Application\Bootstrap\Bootstrapers;

use Nip\Application\Application;
use Nip\Http\Kernel\Kernel;
use Nip\Http\Kernel\KernelInterface;

/**
 * Binds the default HTTP kernel, unless the application registered its own.
 */
class RegisterHttpKernel extends AbstractBootstraper
{
    /**
     * Bootstrap the given application.
     *
     * @param Application $app
     * @return void
     */
    public function bootstrap(Application $app)
    {
        if (!class_exists(Kernel::class) || $app->has(KernelInterface::class)) {
            return;
        }

        $app->share(KernelInterface::class, function () use ($app) {
            return new Kernel($app, $app->get('router'));
        });
    }
}
