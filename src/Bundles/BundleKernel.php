<?php

namespace Nip\Application\Bundles;

use ByTIC\EventDispatcher\DependencyInjection\EventDispatcherPass;
use ByTIC\Queue\Messenger\JobMessageHandler;
use Bytic\Scheduler\Symfony\EventMessageHandler;
use Bytic\Scheduler\Symfony\EventScheduleProvider;
use Nip\Application\Application;
use Nip\Records\Symfony\HttpKernel\RecordValueResolver;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Builds the service container from Symfony bundles.
 *
 * It only builds the container. Requests are handled by Nip\Application\Kernel.
 * Bundles are listed in config/bundles.php and configured in config/packages, as in a Symfony application.
 */
class BundleKernel extends Kernel
{
    protected Application $app;

    public function __construct(Application $app, string $environment, bool $debug)
    {
        parent::__construct($environment, $debug);

        $this->app = $app;
    }

    public static function bundlesFile(Application $app): string
    {
        return $app->configPath() . DIRECTORY_SEPARATOR . 'bundles.php';
    }

    public function registerBundles(): iterable
    {
        foreach (require static::bundlesFile($this->app) as $class => $environments) {
            if ($environments[$this->environment] ?? $environments['all'] ?? false) {
                yield new $class();
            }
        }
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container) {
            $container->addResource(new FileResource(static::bundlesFile($this->app)));
        });

        $path = $this->app->configPath() . '/packages';
        foreach ([$path, $path . '/' . $this->environment] as $directory) {
            if (is_dir($directory)) {
                $loader->load($directory . '/*.{php,yaml,yml}', 'glob');
            }
        }
    }

    /**
     * Loads the Symfony routes: config/routes/{environment}/*, config/routes/* and config/routes.*.
     */
    public function loadRoutes(LoaderInterface $loader): RouteCollection
    {
        $collection = new RouteCollection();
        $path = $this->app->configPath() . '/routes';
        foreach ([$path . '/' . $this->environment, $path] as $directory) {
            if (is_dir($directory)) {
                $this->importRoutes($collection, $loader, $directory . '/*.{php,yaml,yml}', 'glob');
            }
        }
        foreach (['php', 'yaml', 'yml'] as $extension) {
            if (is_file($path . '.' . $extension)) {
                $this->importRoutes($collection, $loader, $path . '.' . $extension);
            }
        }

        return $collection;
    }

    private function importRoutes(
        RouteCollection $collection,
        LoaderInterface $loader,
        string $resource,
        ?string $type = null
    ): void {
        $collection->addCollection($loader->getResolver()->resolve($resource, $type)->load($resource, $type));
    }

    public function getProjectDir(): string
    {
        return $this->app->basePath();
    }

    public function getCacheDir(): string
    {
        return $this->app->storagePath() . '/cache/symfony/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return $this->app->storagePath() . '/logs';
    }

    protected function build(ContainerBuilder $container): void
    {
        $container->register('app', get_class($this->app))->setSynthetic(true)->setPublic(true);

        if ($container->hasExtension('framework')) {
            $container->prependExtensionConfig('framework', [
                // bytic/translation has its own "translator". The application can still turn this one on.
                'translator' => ['enabled' => false],
                // Used when the application has a "router" configuration, as in Symfony
                'router' => ['enabled' => false, 'resource' => 'kernel::loadRoutes', 'type' => 'service'],
            ]);
        }

        $this->registerPackages($container);

        $container->addCompilerPass(new ByticServicesPass());
        $container->addCompilerPass(new RouterPass());
        if (class_exists(EventDispatcherPass::class)) {
            $container->addCompilerPass(new EventDispatcherPass());
        }
    }

    /**
     * Lets Symfony Messenger run the jobs of bytic/queue, and Symfony Scheduler the events of bytic/scheduler.
     * Controllers can ask for the records of bytic/orm.
     */
    private function registerPackages(ContainerBuilder $container): void
    {
        $services = [
            JobMessageHandler::class => MessageBusInterface::class,
            EventMessageHandler::class => MessageBusInterface::class,
            EventScheduleProvider::class => ScheduleProviderInterface::class,
        ];
        foreach ($services as $class => $needs) {
            if (interface_exists($needs) && class_exists($class)) {
                $container->register($class, $class)->setAutoconfigured(true);
            }
        }

        // Before Symfony's own resolver, which gives the text of a route parameter with the name of the argument
        if (interface_exists(ValueResolverInterface::class) && class_exists(RecordValueResolver::class)) {
            $container->register(RecordValueResolver::class, RecordValueResolver::class)
                ->addTag('controller.argument_value_resolver', [
                    'priority' => 110,
                    'name' => RecordValueResolver::class,
                ]);
        }
    }

    protected function getKernelParameters(): array
    {
        return array_merge(parent::getKernelParameters(), $this->app->getPathParameters());
    }

    protected function getContainerBaseClass(): string
    {
        return '\\' . BundleContainer::class;
    }
}
