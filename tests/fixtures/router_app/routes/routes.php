<?php

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('bytic.page', '/bytic/{id}')
        ->defaults(['module' => 'frontend', 'controller' => 'pages', 'action' => 'view']);
    $routes->add('shared.name', '/from-bytic')
        ->defaults(['module' => 'frontend', 'controller' => 'pages', 'action' => 'index']);
};
