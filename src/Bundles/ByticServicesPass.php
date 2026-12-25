<?php

namespace Nip\Application\Bundles;

use Nip\Controllers\Controller;
use Nip\Http\RequestStack;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Adjusts the services of FrameworkBundle that overlap with ByTIC packages.
 */
class ByticServicesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        // Errors are logged and rendered by the ByTIC HTTP kernel
        if ($container->hasDefinition('exception_listener')) {
            $container->removeDefinition('exception_listener');
        }

        // The HTTP kernel shares its request stack with the bundles
        if ($container->hasDefinition('request_stack') && class_exists(RequestStack::class)) {
            $container->getDefinition('request_stack')->setClass(RequestStack::class)->setPublic(true);
        }

        // The HTTP kernel calls Symfony controllers with them
        foreach (['controller_resolver', 'argument_resolver'] as $id) {
            if ($container->has($id)) {
                $container->hasAlias($id)
                    ? $container->getAlias($id)->setPublic(true)
                    : $container->getDefinition($id)->setPublic(true);
            }
        }

        // ByTIC controllers keep the request and the response, so each call needs a new one
        foreach ($container->getDefinitions() as $id => $definition) {
            $class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);
            if (!$definition->isAbstract() && is_string($class) && is_subclass_of($class, Controller::class)) {
                $definition->setShared(false)->setPublic(true);
            }
        }
    }
}
