<?php

namespace Nip\Application\Tests;

use Nip\Application\Application;
use Nip\Application\Bootstrap\Bootstrapers\RegisterHttpKernel;
use Nip\Application\Kernel;
use Nip\Container\Container;
use Nip\Http\Kernel\Kernel as HttpKernel;
use Nip\Http\Kernel\KernelInterface;
use Nip\Router\Router;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class KernelTest.
 */
class KernelTest extends AbstractTest
{
    public function testHandleBootsOnceAndDelegates()
    {
        $app = $this->newApplication();
        $request = Request::create('/');
        $response = new Response('ok');

        $httpKernel = \Mockery::mock(HttpKernel::class);
        $httpKernel->shouldReceive('handle')->twice()->with($request, Kernel::MAIN_REQUEST, true)->andReturn($response);
        $httpKernel->shouldReceive('terminate')->once()->with($request, $response);
        $app->share(KernelInterface::class, $httpKernel);

        $kernel = new Kernel($app);

        static::assertSame($response, $kernel->handle($request));
        static::assertSame($response, $kernel->handle($request));
        $kernel->terminate($request, $response);

        static::assertSame(1, $app->bootstraps);
        static::assertSame($app, $app->get('app'));
    }

    public function testTerminateBeforeHandleDoesNothing()
    {
        $app = $this->newApplication();
        (new Kernel($app))->terminate(Request::create('/'), new Response());

        static::assertSame(0, $app->bootstraps);
    }

    public function testRegisterHttpKernelBindsDefault()
    {
        $app = $this->newApplication();
        $app->share('router', \Mockery::mock(Router::class));

        (new RegisterHttpKernel())->bootstrap($app);

        static::assertInstanceOf(HttpKernel::class, $app->get(KernelInterface::class));
        static::assertSame($app->get(KernelInterface::class), $app->get(KernelInterface::class));
    }

    public function testRegisterHttpKernelKeepsApplicationKernel()
    {
        $app = $this->newApplication();
        $httpKernel = \Mockery::mock(HttpKernel::class);
        $app->share(KernelInterface::class, $httpKernel);

        (new RegisterHttpKernel())->bootstrap($app);

        static::assertSame($httpKernel, $app->get(KernelInterface::class));
    }

    public function testTerminatingCallbacksAreCalled()
    {
        $calls = [];
        $app = $this->newApplication();
        $app->share('cleanup', new class ($calls) {
            private $calls;

            public function __construct(array &$calls)
            {
                $this->calls = &$calls;
            }

            public function __invoke()
            {
                $this->calls[] = 'service';
            }
        });

        $app->terminating(function () use (&$calls) {
            $calls[] = 'closure';
        });
        $app->terminating('cleanup');
        $app->terminate();

        static::assertSame(['closure', 'service'], $calls);
    }

    private function newApplication(): Application
    {
        $app = new class () extends Application {
            public $bootstraps = 0;

            public function bootstrapWith(array $bootstrappers)
            {
                $this->hasBeenBootstrapped = true;
                $this->bootstraps++;
            }
        };
        $app->setContainer(new Container());

        return $app;
    }
}
