<?php

namespace Nip\Application\Traits;

/**
 * Trait CacheBootstrapTrait
 * @package Nip\Application\Traits
 */
trait CacheBootstrapTrait
{
    /**
     * Determine if the application configuration is cached.
     *
     * @return bool
     */
    public function configurationIsCached()
    {
        return file_exists($this->getCachedConfigPath());
    }

    /**
     * Get the path to the configuration cache file.
     *
     * @return string
     */
    public function getCachedConfigPath()
    {
        return $this->bootstrapPath('cache/config.php');
    }

    /**
     * Determine if the application routes are cached. When the Symfony bundles run in
     * debug mode the cache follows changes of the routes, so all of them must be loaded.
     *
     * @return bool
     */
    public function routesAreCached()
    {
        if ($this->usesBundleRouter() && $this->getContainer()->getParameter('kernel.debug')) {
            return false;
        }

        return file_exists($this->getCachedRoutesPath());
    }

    /**
     * Get the path to the routes cache folder
     *
     * @return string
     */
    public function getCachedRoutesPath()
    {
        if ($this->usesBundleRouter()) {
            return $this->getContainer()->getParameter('router.cache_dir');
        }

        return $this->bootstrapPath('cache/routes');
    }

    /**
     * Whether the router also has the routes of the Symfony bundles
     */
    private function usesBundleRouter(): bool
    {
        $container = $this->getContainer();

        return $container !== null && $container->hasParameter('router.cache_dir');
    }
}
