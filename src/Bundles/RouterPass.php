<?php

namespace Nip\Application\Bundles;

use Nip\Router\RequestContext;
use Nip\Router\Router as ByticRouter;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

/**
 * Puts the ByTIC router in the place of FrameworkBundle's one. It knows the routes of both.
 */
class RouterPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('router')) {
            return;
        }
        if (!$container->hasDefinition('router.default')) {
            throw new LogicException(
                'A bundle defines its own "router" service, which is the ByTIC router in this application.'
            );
        }
        if (!class_exists(ByticRouter::class)) {
            throw new LogicException('Install "bytic/router" to use the "framework.router" configuration.');
        }

        // The kernel loads config/routes, see BundleKernel::loadRoutes()
        $container->getDefinition('kernel')->addTag('routing.route_loader');

        // FrameworkBundle's router stays only to load the Symfony routes
        $symfonyRouter = $container->getDefinition('router.default');
        $container->removeDefinition('router.default');
        $container->setDefinition('router.symfony', $symfonyRouter);
        $context = $container->getDefinition('router.request_context');
        $container->removeDefinition('router.request_context');
        $container->setDefinition('router.default_context', $context);
        $symfonyRouter->replaceArgument(3, new Reference('router.default_context'));

        // Next to the compiled container, as the routes can differ between environments
        $container->setParameter('router.cache_dir', '%kernel.cache_dir%/routes');
        $container->register('router.loader', RouteLoader::class)
            ->setArguments([new Reference('router.symfony'), new Reference('app')]);

        $router = $container->register('router.default', Router::class)
            ->setArguments([
                new Reference('router.loader'),
                [
                    'cache_dir' => '%router.cache_dir%',
                    'debug' => '%kernel.debug%',
                    'strict_requirements' => $symfonyRouter->getArgument(2)['strict_requirements'] ?? true,
                ],
                new Reference('router.default_context'),
                new Reference('logger', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
                '%kernel.default_locale%',
            ])
            ->addMethodCall('setConfigCacheFactory', [new Reference('config_cache_factory')])
            ->addTag('monolog.logger', ['channel' => 'router']);
        foreach ($symfonyRouter->getMethodCalls() as [$method, $arguments]) {
            if ($method === 'addExpressionLanguageProvider') {
                $router->addMethodCall($method, $arguments);
            }
        }

        $container->setDefinition(
            'router.request_context',
            (new Definition(RequestContext::class))->setFactory([new Reference('router'), 'getContext'])
        );

        // Ids of Nip\Router\RouterServiceProvider
        $container->setAlias(ByticRouter::class, 'router')->setPublic(true);
        $container->getAlias(RouterInterface::class)->setPublic(true);
        $container->register('routes', RouteCollection::class)
            ->setFactory([new Reference('router'), 'getRoutes'])
            ->setPublic(true);
        $container->register('url', UrlGeneratorInterface::class)
            ->setFactory([new Reference('router'), 'getGenerator'])
            ->setPublic(true);

        $container->getDefinition('router_listener')
            ->setClass(RouterListener::class)
            ->replaceArgument(2, null);
        $container->removeDefinition('router.cache_warmer');
    }
}
