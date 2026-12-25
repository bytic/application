<?php

namespace Nip\Application\Bundles;

use Nip\Http\RequestStack;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;

/**
 * Adjusts the services of FrameworkBundle that overlap with ByTIC packages.
 */
class ByticServicesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->has('router')) {
            throw new LogicException(
                'A bundle defines the "router" service, which is the ByTIC router in this application.'
                . ' Remove the "framework.router" configuration.'
            );
        }

        // Errors are logged and rendered by the ByTIC HTTP kernel
        if ($container->hasDefinition('exception_listener')) {
            $container->removeDefinition('exception_listener');
        }

        // The HTTP kernel shares its request stack with the bundles
        if ($container->hasDefinition('request_stack') && class_exists(RequestStack::class)) {
            $container->getDefinition('request_stack')->setClass(RequestStack::class)->setPublic(true);
        }
    }
}
