<?php
declare(strict_types=1);

namespace Nip\Container\Traits;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 *
 */
trait BaseMethodsTrait
{
    /**
     * The services that a delegate is creating at this moment.
     *
     * @var array<string, true>
     */
    private array $askedDelegates = [];

    public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
    {
        try {
            $return = parent::get($id, $invalidBehavior);
            return $return;
        } catch (ServiceNotFoundException $e) {
            // A delegate asks this container again after it has registered the service. So this
            // exception comes from the service itself, which needs another one that is missing.
            if (isset($this->askedDelegates[$id])) {
                throw $e;
            }

            foreach ($this->delegates as $delegate) {
                if ($delegate->has($id)) {
                    $this->askedDelegates[$id] = true;
                    try {
                        return $delegate->get($id);
                    } finally {
                        unset($this->askedDelegates[$id]);
                    }
                }
            }

            if (ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE < $invalidBehavior) {
                return null;
            }

            throw $e;
        }
    }

    public function has($id): bool
    {
        $return = parent::has($id);
        if ($return) {
            return $return;
        }

        foreach ($this->delegates as $delegate) {
            if ($delegate->has($id)) {
                return true;
            }
        }

        return false;
    }

    public function remove($alias)
    {
        parent::remove($alias);
    }
}
