<?php

namespace Nip\Application\Bootstrap\Bootstrapers;

use Nip\Application\Application;
use Nip\Application\Bundles\BundleKernel;
use Nip\Container\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Loads the Symfony bundles listed in config/bundles.php, if there are any.
 */
class RegisterBundles extends AbstractBootstraper
{
    /**
     * Bootstrap the given application.
     *
     * @param Application $app
     * @return void
     */
    public function bootstrap(Application $app)
    {
        if (!is_file(BundleKernel::bundlesFile($app))) {
            return;
        }

        $kernel = $this->createKernel($app);
        $kernel->boot();

        /** @var Container $container */
        $container = $app->getContainer();
        $previous = $container->getSymfonyContainer();
        $container->setSymfonyContainer($kernel->getContainer());
        if ($previous instanceof ContainerBuilder) {
            $this->copyServices($previous, $kernel->getContainer());
        }
        if (!$kernel->getContainer()->has('app')) {
            $container->set('app', $app);
        }
    }

    protected function createKernel(Application $app): BundleKernel
    {
        $debug = $_SERVER['APP_DEBUG'] ?? $_ENV['APP_DEBUG'] ?? false;

        return new BundleKernel($app, $app->environment(), filter_var($debug, FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * Keeps the services that were set before the bundles were loaded.
     */
    protected function copyServices(ContainerBuilder $from, ContainerInterface $to): void
    {
        foreach ($from->getServiceIds() as $id) {
            if ($id === 'service_container' || $to->has($id)) {
                continue;
            }
            $to->set($id, $from->initialized($id) ? $from->get($id) : function () use ($from, $id) {
                return $from->get($id);
            });
        }
    }
}
