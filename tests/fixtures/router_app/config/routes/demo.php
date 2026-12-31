<?php

use Nip\Application\Tests\Fixtures\Bundles\DemoController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('demo.show', '/demo/{id}')->controller([DemoController::class, 'show']);
    $routes->add('demo.stream', '/stream')->controller([DemoController::class, 'stream']);
    // A listener adds the controller, as for Symfony UX Live Components
    $routes->add('demo.late', '/late/{id}');
    $routes->add('shared.name', '/from-symfony')->controller([DemoController::class, 'show']);
};
