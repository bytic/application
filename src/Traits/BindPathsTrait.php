<?php

namespace Nip\Application\Traits;

/**
 * Class BindPathsTrait
 * @package Nip\Application\Traits
 */
trait BindPathsTrait
{
    /**
     * The base path for the Laravel installation.
     *
     * @var string
     */
    protected $basePath = null;

    /**
     * The custom database path defined by the developer.
     *
     * @var string
     */
    protected $databasePath;

    /**
     * The custom storage path defined by the developer.
     *
     * @var string
     */
    protected $storagePath;

    /**
     * The application paths by the name they have in the container.
     *
     * @return array<string, string>
     */
    public function getPathParameters(): array
    {
        return [
            'path' => $this->path(),
            'path.base' => $this->basePath(),
            'path.lang' => $this->langPath(),
            'path.config' => $this->configPath(),
            'path.public' => $this->publicPath(),
            'path.storage' => $this->storagePath(),
            'path.database' => $this->databasePath(),
            'path.resources' => $this->resourcePath(),
            'path.bootstrap' => $this->bootstrapPath(),
        ];
    }

    /**
     * Sets the paths in the container. Names that are already taken are kept.
     */
    public function bindPathsInContainer(): void
    {
        $container = $this->getContainer();
        foreach ($this->getPathParameters() as $name => $path) {
            if (!$container->has($name)) {
                $container->setParameter($name, $path);
            }
        }
    }

    /**
     * Set the base path for the application.
     *
     * @param string $basePath
     * @return $this
     */
    public function setBasePath($basePath)
    {
        $this->basePath = rtrim($basePath, '\/');
        return $this;
    }

    /**
     * Get the path to the application "app" directory.
     *
     * @return string
     */
    public function path()
    {
        return $this->basePath() . DIRECTORY_SEPARATOR . 'application';
    }

    /**
     * Get the base path of the Laravel installation.
     *
     * @return string
     */
    public function basePath()
    {
        if ($this->basePath === null) {
            $this->initBasePath();
        }
        return $this->basePath;
    }

    protected function initBasePath()
    {
        $this->setBasePath($this->generateBasePath());
    }

    /**
     * @return string
     */
    protected function generateBasePath()
    {
        if (defined('ROOT_PATH')) {
            return ROOT_PATH;
        }
        return '';
    }

    /**
     * Get the path to the language files.
     *
     * @return string
     */
    public function langPath()
    {
        return $this->resourcePath() . DIRECTORY_SEPARATOR . 'lang';
    }

    /**
     * Get the path to the resources directory.
     *
     * @return string
     */
    public function resourcePath()
    {
        return $this->basePath() . DIRECTORY_SEPARATOR . 'resources';
    }

    /**
     * Get the path to the application configuration files.
     *
     * @return string
     */
    public function configPath()
    {
        return $this->basePath() . DIRECTORY_SEPARATOR . 'config';
    }

    /**
     * Get the path to the public / web directory.
     *
     * @return string
     */
    public function publicPath()
    {
        return $this->basePath() . DIRECTORY_SEPARATOR . 'public';
    }

    /**
     * Get the path to the storage directory.
     *
     * @return string
     */
    public function storagePath()
    {
        return $this->storagePath ?: $this->basePath() . DIRECTORY_SEPARATOR . 'storage';
    }

    /**
     * Get the path to the database directory.
     *
     * @return string
     */
    public function databasePath()
    {
        return $this->databasePath ?: $this->basePath() . DIRECTORY_SEPARATOR . 'database';
    }

    /**
     * Get the path to the bootstrap directory.
     *
     * @param string $path Optionally, a path to append to the bootstrap path
     * @return string
     */
    public function bootstrapPath($path = '')
    {
        return $this->basePath() . DIRECTORY_SEPARATOR . 'bootstrap' . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }
}
