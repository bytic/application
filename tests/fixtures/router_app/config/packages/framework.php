<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', [
        'secret' => 'test',
        'router' => ['utf8' => true, 'default_uri' => 'https://example.test'],
        'http_method_override' => false,
        'handle_all_throwables' => true,
    ]);
};
