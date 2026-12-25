<?php

namespace Nip\Application\Bootstrap\Bootstrapers;

use Nip\Application\Application;

/**
 * Makes the application paths, such as "path.storage", available in the container.
 */
class RegisterPaths extends AbstractBootstraper
{
    /**
     * Bootstrap the given application.
     *
     * @param Application $app
     * @return void
     */
    public function bootstrap(Application $app)
    {
        $app->bindPathsInContainer();
    }
}
