<?php

namespace Nip\Application\Tests\Fixtures\Bundles;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * A regular Symfony bundle with a private service and a listener.
 */
class DemoBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        return new class () extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
                $container->register('demo.private', \ArrayObject::class);
                $container->register(DemoSubscriber::class, DemoSubscriber::class)
                    ->setPublic(true)
                    ->addTag('kernel.event_subscriber');
            }

            public function getAlias(): string
            {
                return 'demo';
            }
        };
    }
}
