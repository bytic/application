<?php

namespace Nip\Application\Tests\Bundles;

use Nip\Application\Application;
use Nip\Application\Bootstrap\Bootstrapers\RegisterBundles;
use Nip\Application\Bundles\Router;
use Nip\Application\Tests\AbstractTest;
use Nip\Application\Tests\Fixtures\Bundles\DemoController;
use Nip\Container\Container;
use Nip\Dispatcher\ActionDispatcherMiddleware;
use Nip\Http\Kernel\Kernel as HttpKernel;
use Nip\Router\Router as ByticRouter;
use Nyholm\Psr7\Response as PsrResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Runs ByTIC and Symfony routes from tests/fixtures/router_app through the HTTP kernel.
 */
class RouterTest extends AbstractTest
{
    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = sys_get_temp_dir() . '/bytic-router-' . bin2hex(random_bytes(6));
        (new Filesystem())->mirror(TEST_FIXTURE_PATH . '/router_app', $this->basePath);
    }

    public function tearDown(): void
    {
        (new Filesystem())->remove($this->basePath);
        parent::tearDown();
    }

    public function testOneRouterKnowsAllRoutes()
    {
        $app = $this->newApplication();
        $router = $app->get('router');

        self::assertInstanceOf(Router::class, $router);
        foreach ([ByticRouter::class, RouterInterface::class] as $id) {
            self::assertSame($router, $app->get($id));
        }
        self::assertSame('/bytic/3', $router->generate('bytic.page', ['id' => 3]));
        self::assertSame('/demo/3', $router->assemble('demo.show', ['id' => 3]));
        self::assertSame('/from-bytic', $app->get('url')->generate('shared.name'));
        self::assertTrue($app->get('routes')->has('demo.show'));
        self::assertSame(
            'https://example.test/demo/3',
            $router->generate('demo.show', ['id' => 3], UrlGeneratorInterface::ABSOLUTE_URL)
        );
    }

    public function testSymfonyRouteRunsAfterTheMiddleware()
    {
        $kernel = $this->newKernel($this->newApplication(), $seen);
        $response = $kernel->handle(Request::create('/demo/12'));

        self::assertSame('demo.show 12 middleware', $response->getContent());
        self::assertSame('yes', $response->headers->get('X-Middleware'));
        self::assertSame('bundle', $response->headers->get('X-Demo'));
        self::assertSame([null], $seen);
    }

    public function testByticRouteStillReachesTheDispatcher()
    {
        $kernel = $this->newKernel($this->newApplication(), $seen);
        $response = $kernel->handle(Request::create('/bytic/12'));

        self::assertSame('frontend.pages.view 12', $response->getContent());
        self::assertSame('yes', $response->headers->get('X-Middleware'));
    }

    public function testMiddlewareRunsForUnknownPaths()
    {
        $kernel = $this->newKernel($this->newApplication(), $seen);

        try {
            $kernel->handle(Request::create('/missing'), HttpKernel::MAIN_REQUEST, false);
            self::fail('The path should not be found');
        } catch (ResourceNotFoundException $exception) {
            self::assertCount(1, $seen);
        }
    }

    public function testStreamedResponseIsNotBuffered()
    {
        $kernel = $this->newKernel($this->newApplication(), $seen);
        $response = $kernel->handle(Request::create('/stream'));

        self::assertInstanceOf(StreamedResponse::class, $response);
        self::assertSame('yes', $response->headers->get('X-Middleware'));
        $this->expectOutputString('streamed');
        $response->sendContent();
    }

    public function testBundleListenersSeeTheSymfonyRouteOnly()
    {
        $app = $this->newApplication();
        $kernel = $this->newKernel($app, $seen);
        $routes = [];
        $app->get('event_dispatcher')->addListener(
            KernelEvents::REQUEST,
            function (RequestEvent $event) use (&$routes) {
                $routes[] = $event->getRequest()->attributes->get('_route');
            }
        );

        $kernel->handle(Request::create('/demo/1'));
        $kernel->handle(Request::create('/bytic/1'));

        self::assertSame(['demo.show', null], $routes);
    }

    public function testListenerCanChooseTheControllerOfARoute()
    {
        $app = $this->newApplication();
        $kernel = $this->newKernel($app, $seen);
        $app->get('event_dispatcher')->addListener(
            KernelEvents::REQUEST,
            function (RequestEvent $event) {
                $attributes = $event->getRequest()->attributes;
                if ($attributes->get('_route') === 'demo.late') {
                    $attributes->set('_controller', [new DemoController(), 'show']);
                }
            }
        );

        $response = $kernel->handle(Request::create('/late/7'));

        self::assertSame('demo.late 7 middleware', $response->getContent());
        self::assertSame('yes', $response->headers->get('X-Middleware'));
        self::assertSame('demo.show 7 middleware', $kernel->handle(Request::create('/demo/7'))->getContent());
    }

    public function testCacheFollowsTheRoutesInDebugModeOnly()
    {
        foreach (['0' => false, '1' => true] as $debug => $found) {
            $_SERVER['APP_DEBUG'] = (string) $debug;
            try {
                $this->newApplication()->get('router')->match('/demo/1');
                self::assertSame(!$debug, $this->newApplication()->routesAreCached());

                $file = $this->basePath . '/config/routes/new' . $debug . '.php';
                file_put_contents($file, str_replace(
                    ['demo.', '/demo/', '/stream', 'shared.name', '/from-symfony'],
                    ['new.', '/new' . $debug . '/', '/s' . $debug, 'x' . $debug, '/y' . $debug],
                    file_get_contents($this->basePath . '/config/routes/demo.php')
                ));

                try {
                    $this->newApplication()->get('router')->match('/new' . $debug . '/1');
                    self::assertTrue($found);
                } catch (ResourceNotFoundException $exception) {
                    self::assertFalse($found);
                }
            } finally {
                unset($_SERVER['APP_DEBUG']);
            }
        }
    }

    private function newApplication(): Application
    {
        $app = new Application($this->basePath);
        $app->setContainer(new Container());
        Container::setInstance($app->getContainer());
        $app->share('app', $app);
        (new RegisterBundles())->bootstrap($app);

        return $app;
    }

    /**
     * @param array|null $seen The route known when the middleware ran, for each request
     */
    private function newKernel(Application $app, ?array &$seen): HttpKernel
    {
        $seen = [];
        $first = new class ($seen) implements MiddlewareInterface {
            private $seen;

            public function __construct(array &$seen)
            {
                $this->seen = &$seen;
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->seen[] = $request->getAttribute('_route');

                return $handler->handle($request->withAttribute('from', 'middleware'))
                    ->withHeader('X-Middleware', 'yes');
            }
        };
        $dispatcher = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new PsrResponse(200, [], $request->getMCA() . ' ' . $request->getAttribute('id'));
            }
        };
        $app->getContainer()->set(ActionDispatcherMiddleware::class, $dispatcher);

        return new class ($app, $app->get('router'), $first) extends HttpKernel {
            public function __construct($app, $router, $first)
            {
                parent::__construct($app, $router);
                // The session is not needed here
                $this->middleware[0] = $first;
            }
        };
    }
}
