<?php

namespace Nip\Application\Bundles;

use Nip\Application\Application;
use Nip\Router\RouteCollection;
use Symfony\Component\Config\Exception\FileLocatorFileNotFoundException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Config\Loader\LoaderResolver;
use Symfony\Component\Routing\Loader\DirectoryLoader;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\RouterInterface;

/**
 * Loads the ByTIC routes file and the Symfony routes. The ByTIC ones come first.
 */
class RouteLoader extends Loader
{
    public function __construct(private RouterInterface $symfonyRouter, private Application $app)
    {
        parent::__construct();
    }

    public function load(mixed $resource, ?string $type = null): mixed
    {
        $collection = $this->loadByticRoutes($resource);

        $symfonyRoutes = clone $this->symfonyRouter->getRouteCollection();
        // Routes added later replace those with the same name
        $symfonyRoutes->remove(array_keys($collection->all()));
        $collection->addCollection($symfonyRoutes);

        return $collection;
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return is_string($resource);
    }

    /**
     * Looks in the same directories as Nip\Router\RouterServiceProvider. Unlike
     * there the file is optional, as an application may only have Symfony routes.
     */
    private function loadByticRoutes(string $file): RouteCollection
    {
        $locator = new FileLocator([
            $this->app->basePath() . DIRECTORY_SEPARATOR . 'routes',
            $this->app->path(),
            $this->app->basePath(),
        ]);

        $collection = new RouteCollection();
        try {
            $locator->locate($file);
        } catch (FileLocatorFileNotFoundException $exception) {
            return $collection;
        }

        $loader = new PhpFileLoader($locator);
        $loader->setResolver(new LoaderResolver([$loader, new DirectoryLoader($locator)]));
        $collection->addCollection($loader->load($file));

        return $collection;
    }
}
