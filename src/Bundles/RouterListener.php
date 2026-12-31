<?php

namespace Nip\Application\Bundles;

use Nip\Http\Kernel\KernelInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\RouterListener as SymfonyRouterListener;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Lets the listeners of the bundles, such as the firewall, see the route of a Symfony controller.
 *
 * In the ByTIC kernel the middleware does the actual routing. So this listener leaves ByTIC
 * routes and unknown paths alone, and takes its result back before the middleware starts.
 *
 * Some bundles have routes without a controller and choose it in a listener of their own, such as
 * Symfony UX Live Component. The router then adds that controller to the route, see Router::matchRequest().
 */
class RouterListener implements EventSubscriberInterface
{
    /** The attribute that holds the controller of a listener until the middleware has found the route */
    public const CONTROLLER = '_listener_controller';

    private const MATCHED = '_early_route_attributes';

    /** Parameters of ByTIC routes, which Symfony routes to controllers do not have */
    private const BYTIC_PARAMETERS = ['module', 'controller', 'action'];

    private SymfonyRouterListener $listener;

    public function __construct(mixed ...$arguments)
    {
        $this->listener = new SymfonyRouterListener(...$arguments);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onKernelRequest', 32], ['onRequestListenersDone', -4096]],
            KernelEvents::FINISH_REQUEST => 'onKernelFinishRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->getKernel() instanceof KernelInterface) {
            // A sub-request handled by Symfony's own HTTP kernel
            $this->listener->onKernelRequest($event);

            return;
        }

        $request = $event->getRequest();
        if ($request->attributes->has('_controller')) {
            $this->listener->onKernelRequest($event);

            return;
        }

        $before = $request->attributes->all();
        try {
            $this->listener->onKernelRequest($event);
        } catch (NotFoundHttpException | MethodNotAllowedHttpException $exception) {
            return;
        }

        $request->attributes->set(
            self::MATCHED,
            array_keys(array_diff_key($request->attributes->all(), $before))
        );
        if (!$request->attributes->has('_controller') && $this->isByticRoute($request)) {
            $this->forget($request);
        }
    }

    public function onRequestListenersDone(RequestEvent $event): void
    {
        $attributes = $event->getRequest()->attributes;
        $matched = $attributes->all()[self::MATCHED] ?? null;
        if ($matched !== null && $attributes->has('_controller') && !in_array('_controller', $matched, true)) {
            $attributes->set(self::CONTROLLER, $attributes->get('_controller'));
            $attributes->remove('_controller');
        }
        $this->forget($event->getRequest());
    }

    public function onKernelFinishRequest(FinishRequestEvent $event): void
    {
        $this->listener->onKernelFinishRequest($event);
    }

    private function isByticRoute(Request $request): bool
    {
        // The query and the body do not count
        return array_intersect(self::BYTIC_PARAMETERS, $request->attributes->all()[self::MATCHED] ?? []) !== [];
    }

    private function forget(Request $request): void
    {
        foreach ($request->attributes->all()[self::MATCHED] ?? [] as $name) {
            $request->attributes->remove($name);
        }
        $request->attributes->remove(self::MATCHED);
    }
}
