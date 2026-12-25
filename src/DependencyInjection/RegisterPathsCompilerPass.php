<?php

namespace Nip\Application\DependencyInjection;

use Nip\Application\Application;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Class RegisterPaths
 * @package Nip\Application\Bootstrap\Bootstrapers
 */
class RegisterPathsCompilerPass implements CompilerPassInterface
{
    /**
     * Bootstrap the given application.
     *
     * @param Application $app
     * @return void
     */
    public function bootstrap(Application $app)
    {
        if (method_exists($app, 'bindPathsInContainer')) {
            $app->bindPathsInContainer();
        }
    }

    public function process(ContainerBuilder $container): void
    {
        $app = $container->get('app');

        foreach ($app->getPathParameters() as $name => $path) {
            $container->setParameter($name, $path);
        }
    }
}
