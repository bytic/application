<?php

namespace Nip\Application\Bundles;

use ByTIC\EventDispatcher\DependencyInjection\EventDispatcherPass;
use Nip\Application\Application;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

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
            // bytic/translation has its own "translator". The application can still turn this one on.
            $container->prependExtensionConfig('framework', ['translator' => ['enabled' => false]]);
        }

        $container->addCompilerPass(new ByticServicesPass());
        if (class_exists(EventDispatcherPass::class)) {
            $container->addCompilerPass(new EventDispatcherPass());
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
