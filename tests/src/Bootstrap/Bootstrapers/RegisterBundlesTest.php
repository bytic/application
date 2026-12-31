<?php

namespace Nip\Application\Tests\Bootstrap\Bootstrapers;

use Nip\Application\Application;
use Nip\Application\Bootstrap\Bootstrapers\LoadConfiguration;
use Nip\Application\Bootstrap\Bootstrapers\RegisterBundles;
use Nip\Application\Bootstrap\Bootstrapers\RegisterPaths;
use Nip\Application\Tests\AbstractTest;
use Nip\Application\Tests\Fixtures\Bundles\DemoSubscriber;
use Nip\Container\Container;
use Nip\Http\Kernel\Kernel as HttpKernel;
use Nip\Router\Router;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Loads FrameworkBundle and a demo bundle from tests/fixtures/bundles_app.
 */
class RegisterBundlesTest extends AbstractTest
{
    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        // A new directory for each test, so that no compiled container is reused
        $this->basePath = sys_get_temp_dir() . '/bytic-bundles-' . bin2hex(random_bytes(6));
        (new Filesystem())->mirror(TEST_FIXTURE_PATH . '/bundles_app', $this->basePath);
    }

    public function tearDown(): void
    {
        (new Filesystem())->remove($this->basePath);
        parent::tearDown();
    }

    public function testBundleListenersReceiveKernelEvents()
    {
        $app = $this->bootstrapBundles();
        $app->share('request', new \stdClass());

        $kernel = new HttpKernel($app, \Mockery::mock(Router::class));
        self::assertSame($app->get('event_dispatcher'), $kernel->getEventDispatcher());
        self::assertSame($app->get('events'), $kernel->getEventDispatcher());
        self::assertSame($app->get('request_stack'), $kernel->getRequestStack());

        $kernel->getEventDispatcher()->addListener(
            KernelEvents::REQUEST,
            function ($event) {
                $event->setResponse(new Response('ok'));
            }
        );
        $response = $kernel->handle(Request::create('/'));

        self::assertSame('ok', $response->getContent());
        self::assertSame('bundle', $response->headers->get('X-Demo'));
        self::assertInstanceOf(DemoSubscriber::class, $app->get(DemoSubscriber::class));
    }

    public function testServicesSetBeforeTheBundlesAreKept()
    {
        $app = $this->newApplication();
        $app->share('early', $early = new \stdClass());
        $app->share('lazy', function () {
            return new \ArrayObject();
        });
        (new RegisterBundles())->bootstrap($app);

        self::assertSame($early, $app->get('early'));
        self::assertInstanceOf(\ArrayObject::class, $app->get('lazy'));
        self::assertSame($app, $app->get('app'));
    }

    public function testPrivateBundleServicesCanBeReplaced()
    {
        $app = $this->bootstrapBundles();
        self::assertFalse($app->has('demo.private'));

        $app->share('demo.private', $service = new \stdClass());
        self::assertSame($service, $app->get('demo.private'));
    }

    public function testServicesForFormsAndViewsAreAvailable()
    {
        file_put_contents($this->basePath . '/config/bundles.php', '<?php return [
            Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ["all" => true],
            Symfony\Bundle\TwigBundle\TwigBundle::class => ["all" => true],
        ];');
        $app = $this->bootstrapBundles();

        self::assertInstanceOf(\Twig\Environment::class, $app->get('bundles.twig'));
        self::assertInstanceOf(\Symfony\Component\Form\FormFactoryInterface::class, $app->get('bundles.form.factory'));
        self::assertInstanceOf(
            \Symfony\Component\Validator\Validator\ValidatorInterface::class,
            $app->get('bundles.validator')
        );
        self::assertFalse($app->has('twig'));
    }

    public function testServicesForQueuesAndNotificationsAreAvailable()
    {
        file_put_contents(
            $this->basePath . '/config/packages/messenger.php',
            '<?php use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container) {
                $container->extension("framework", ["messenger" => true, "notifier" => true]);
            };'
        );
        $app = $this->bootstrapBundles();

        self::assertInstanceOf(
            \Symfony\Component\Messenger\MessageBusInterface::class,
            $app->get('bundles.messenger.default_bus')
        );
        self::assertInstanceOf(\Symfony\Component\Notifier\NotifierInterface::class, $app->get('bundles.notifier'));
    }

    public function testMonologChannelsAreAvailable()
    {
        file_put_contents($this->basePath . '/config/bundles.php', '<?php return [
            Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ["all" => true],
            Symfony\Bundle\MonologBundle\MonologBundle::class => ["all" => true],
        ];');
        file_put_contents(
            $this->basePath . '/config/packages/messenger.php',
            '<?php use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
            return static function (ContainerConfigurator $container) {
                $container->extension("monolog", [
                    "channels" => ["payments"],
                    "handlers" => ["main" => ["type" => "test"]],
                ]);
            };'
        );
        $app = $this->bootstrapBundles();

        self::assertSame('app', $app->get('bundles.monolog.logger')->getName());
        self::assertSame('payments', $app->get('bundles.monolog.logger.payments')->getName());
        self::assertFalse($app->has('monolog.logger'));
    }

    public function testCompiledContainerIsReused()
    {
        $this->bootstrapBundles();
        $app = $this->bootstrapBundles();

        self::assertSame($app, $app->get('app'));
        self::assertDirectoryExists($this->basePath . '/storage/cache/symfony');
    }

    public function testPathsAndConfiguration()
    {
        $app = $this->bootstrapBundles();
        (new RegisterPaths())->bootstrap($app);
        (new LoadConfiguration())->bootstrap($app);

        self::assertSame($this->basePath . '/storage', (string) $app->get('path.storage'));
        self::assertSame('UTC', $app->get('config')->get('app.timezone'));
        self::assertFalse($app->get('config')->has('bundles'));
        self::assertFalse($app->get('config')->has('framework'));
    }

    public function testNothingChangesWithoutBundles()
    {
        unlink($this->basePath . '/config/bundles.php');
        $app = $this->bootstrapBundles();

        self::assertInstanceOf(ContainerBuilder::class, $app->getContainer()->getSymfonyContainer());
    }

    private function bootstrapBundles(): Application
    {
        $app = $this->newApplication();
        (new RegisterBundles())->bootstrap($app);

        return $app;
    }

    private function newApplication(): Application
    {
        $app = new Application($this->basePath);
        $app->setContainer(new Container());
        Container::setInstance($app->getContainer());
        $app->share('app', $app);

        return $app;
    }
}
