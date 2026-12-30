<?php

namespace Nip\Application\Traits;

use ByTIC\Dotenv\HasEnv\HasEnviroment;

/**
 * Class EnviromentConfiguration
 * @package Nip\Application\Traits
 */
trait EnviromentConfiguration
{
    use HasEnviroment;

    /**
     * @inheritDoc
     */
    public function environmentPathGeneric()
    {
        return $this->basePath();
    }

    /**
     * Get or check the current application environment, set by APP_ENV.
     *
     * @return string|bool
     */
    public function environment()
    {
        $environment = (string) ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? 'prod');
        if (func_num_args() > 0) {
            $patterns = is_array(func_get_arg(0)) ? func_get_arg(0) : func_get_args();
            foreach ($patterns as $pattern) {
                if ($pattern == $environment) {
                    return true;
                }
            }
            return false;
        }
        return $environment;
    }
}
