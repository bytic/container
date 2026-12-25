<?php

declare(strict_types=1);

namespace Nip\Container\Delegates;

use Nip\Container\Bridges\SymfonyContainer;
use Nip\Container\ContainerAwareTrait;
use Nip\Container\ServiceProviders\ServiceProviderAwareTrait;
use Nip\Container\Traits\ContainerArrayAccessTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 *
 */
class ServiceProvidersContainer implements ContainerDelegateInterface
{
    use ServiceProviderAwareTrait;
    use ContainerArrayAccessTrait;
    use ContainerAwareTrait;

    public const NAME = 'service-providers';

    public function get(string $id, int $invalidBehavior = ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE): ?object
    {
        $this->getProviderRepository()->register($id);

        $container = $this->getContainer();
        // Asking the container again would end up back here
        if ($container instanceof SymfonyContainer && !$container->isBound($id)) {
            throw new ServiceNotFoundException(
                $id,
                msg: sprintf('A service provider says it provides "%s", but does not register it.', $id)
            );
        }

        return $container->get($id);
    }

    public function has(string $id): bool
    {
        return $this->getProviderRepository()->provides($id);
    }
}
