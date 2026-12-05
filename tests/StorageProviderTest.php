<?php

declare(strict_types=1);

use Base\Cache\StorageInterface;
use Base\Cache\StorageProvider;
use Laminas\Cache\Service\StorageAdapterFactoryInterface;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;

final class StorageProviderTest extends TestCase
{
    public function testConfiguredStorageIsReusedAndInvalidated(): void
    {
        $storage = $this->createMock(StorageInterface::class);
        $storage->expects(self::once())->method('flush');
        $services = new ServiceManager(['services' => [StorageInterface::class => $storage]]);
        self::assertSame($storage, StorageProvider::get($services));
        StorageProvider::invalidate($storage);
    }

    public function testExistingConsumersKeepTheirConfiguredFactory(): void
    {
        $config = ['adapter' => 'legacy'];
        $factory = new class {
            public function createFromArrayConfiguration(array $config): object
            {
                return (object) $config;
            }
        };
        $services = new ServiceManager(['services' => [
            'Config' => ['cache' => $config],
            StorageAdapterFactoryInterface::class => $factory,
        ]]);
        self::assertSame('legacy', StorageProvider::get($services)->adapter);
    }
}
