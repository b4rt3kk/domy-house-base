<?php

declare(strict_types=1);

namespace Base\Cache;

use Laminas\Cache\Service\StorageAdapterFactoryInterface;
use Laminas\Cache\Storage\Adapter\Filesystem;
use Psr\Container\ContainerInterface;

final class StorageProvider
{
    /** Older consumers supply the Laminas factory via their service manager. */
    public static function get(ContainerInterface $services, ?\PDO $connection = null): object
    {
        if ($services->has(StorageScopeFactory::class)) {
            return $services->get(StorageScopeFactory::class)->open($connection);
        }
        if ($services->has(StorageInterface::class)) {
            return $services->get(StorageInterface::class);
        }
        return $services->get(StorageAdapterFactoryInterface::class)
            ->createFromArrayConfiguration($services->get('Config')['cache']);
    }

    public static function invalidate(object $storage): void
    {
        if ($storage instanceof VersionedStorage) {
            $storage->flush();
            return;
        }
        if ($storage instanceof StorageInterface || get_class($storage) === Filesystem::class) {
            try {
                $storage->flush();
            } catch (\Exception $error) {
                // Preserve the model write result when invalidation fails.
            }
        }
    }
}
