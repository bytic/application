<?php

namespace Nip\Application\Bundles;

use Symfony\Component\DependencyInjection\Container;

/**
 * Base class of the container built from the bundles.
 */
class BundleContainer extends Container
{
    /**
     * Symfony refuses to set an id that a bundle uses for a private service, such
     * as Psr\Log\LoggerInterface. Nothing outside the bundles can see that service,
     * so the id is free for the service providers. The bundles keep their own.
     */
    public function set(string $id, ?object $service): void
    {
        $isPrivate = isset($this->getRemovedIds()[$id])
            && !isset($this->fileMap[$id])
            && !isset($this->methodMap[$id])
            && !isset($this->syntheticIds[$id]);
        if ($isPrivate && $service !== null) {
            $this->services[$id] = $service;

            return;
        }

        parent::set($id, $service);
    }
}
