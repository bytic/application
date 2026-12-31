<?php

namespace Nip\Application\Bundles;

use Nip\Router\RequestContext as ByticRequestContext;
use Nip\Router\Router as ByticRouter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RequestContext;

/**
 * The ByTIC router, with the routes of the Symfony bundles.
 */
class Router extends ByticRouter
{
    public function __construct(
        LoaderInterface $loader,
        array $options,
        RequestContext $defaultContext,
        ?LoggerInterface $logger = null,
        ?string $defaultLocale = null
    ) {
        $context = new ByticRequestContext(
            $defaultContext->getBaseUrl(),
            $defaultContext->getMethod(),
            $defaultContext->getHost(),
            $defaultContext->getScheme(),
            $defaultContext->getHttpPort(),
            $defaultContext->getHttpsPort(),
            $defaultContext->getPathInfo(),
            $defaultContext->getQueryString(),
            $defaultContext->getParameters()
        );
        parent::__construct($loader, 'routes.php', $options, $context, $logger);

        $this->defaultLocale = $defaultLocale;
    }

    /**
     * The middleware sets a new context for each request. Parameters set by
     * Symfony, such as "_locale", have to survive that.
     */
    public function setContext(RequestContext $context): void
    {
        foreach ($this->context->getParameters() as $name => $value) {
            if (!$context->hasParameter($name)) {
                $context->setParameter($name, $value);
            }
        }

        parent::setContext($context);
    }

    /**
     * With the controller that a listener of a bundle chose for a route that has none.
     */
    public function matchRequest(Request $request): array
    {
        $parameters = parent::matchRequest($request);
        $controller = $request->attributes->get(RouterListener::CONTROLLER);
        if ($controller !== null && !isset($parameters['_controller'])) {
            $parameters['_controller'] = $controller;
        }

        return $parameters;
    }
}
