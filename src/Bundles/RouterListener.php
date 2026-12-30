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
 */
class RouterListener implements EventSubscriberInterface
{
    private const MATCHED = '_early_route_attributes';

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
        if (!$request->attributes->has('_controller')) {
            $this->forget($request);
        }
    }

    public function onRequestListenersDone(RequestEvent $event): void
    {
        $this->forget($event->getRequest());
    }

    public function onKernelFinishRequest(FinishRequestEvent $event): void
    {
        $this->listener->onKernelFinishRequest($event);
    }

    private function forget(Request $request): void
    {
        foreach ($request->attributes->all()[self::MATCHED] ?? [] as $name) {
            $request->attributes->remove($name);
        }
        $request->attributes->remove(self::MATCHED);
    }
}
