<?php

namespace Nip\Application\Tests\Traits;

use Nip\Application\Application;
use Nip\Application\Tests\AbstractTest;

/**
 * Class EnviromentConfigurationTest
 * @package Nip\Application\Tests\Traits
 */
class EnviromentConfigurationTest extends AbstractTest
{
    public function testEnvironmentFile()
    {
        $application = new Application();
        self::assertSame('.env', $application->environmentFile());

        $application->loadEnvironmentFrom('.env.live');
        self::assertSame('.env.live', $application->environmentFile());
    }

    public function testEnvironmentFilePath()
    {
        $application = new Application();
        self::assertSame($application->basePath() . '/.env', $application->environmentFilePath());
    }

    public function testEnvironment()
    {
        $previous = $_SERVER['APP_ENV'] ?? null;
        $_SERVER['APP_ENV'] = 'staging';
        try {
            $application = new Application();
            self::assertSame('staging', $application->environment());
            self::assertTrue($application->environment('local', 'staging'));
            self::assertFalse($application->environment(['local', 'prod']));
        } finally {
            unset($_SERVER['APP_ENV']);
            if ($previous !== null) {
                $_SERVER['APP_ENV'] = $previous;
            }
        }
    }
}
