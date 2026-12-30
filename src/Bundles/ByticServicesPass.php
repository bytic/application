<?php

namespace Nip\Application\Bundles;

use Nip\Controllers\Controller;
use Nip\Form\Symfony\Extension\RequestHandler;
use Nip\Http\RequestStack;
use Symfony\Component\DependencyInjection\Alias;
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

        // Forms, views, queues and notifications use these services of the bundles, which are private in Symfony. They get names of
        // their own, so that services of the application with Symfony's names keep working.
        foreach (['twig', 'form.factory', 'validator', 'messenger.default_bus', 'notifier'] as $id) {
            if ($container->has($id)) {
                $container->setAlias('bundles.' . $id, new Alias($id, true));
            }
        }

        // Symfony forms also accept the request of ByTIC controllers
        $handler = 'form.type_extension.form.request_handler';
        if ($container->hasDefinition($handler) && class_exists(RequestHandler::class)) {
            $container->getDefinition($handler)->setClass(RequestHandler::class)->setArguments([]);
        }

        if (!class_exists(Controller::class)) {
            return;
        }

        // ByTIC controllers keep the request and the response, so each call needs a new one
        foreach ($container->getDefinitions() as $id => $definition) {
            $class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);
            if ($definition->isAbstract() || !is_string($class)) {
                continue;
            }
            // Null for classes that need a package that is not installed
            $reflection = $container->getReflectionClass($class, false);
            if ($reflection !== null && $reflection->isSubclassOf(Controller::class)) {
                $definition->setShared(false)->setPublic(true);
            }
        }
    }
}
