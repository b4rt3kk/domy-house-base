<?php

declare(strict_types=1);

use Base\Logger\Driver\File;
use Base\Logger\Logger;
use PHPUnit\Framework\TestCase;

final class FileLoggerTest extends TestCase
{
    public function testFirstWriteAndSizeBasedRotation(): void
    {
        $directory = sys_get_temp_dir() . '/base-logger-' . bin2hex(random_bytes(6));
        mkdir($directory);
        $path = $directory . '/application.log';
        try {
            $driver = new File();
            $driver->setLogsDir($directory);
            $driver->setFileName('application.log');
            $driver->setMaxFileSize(1);
            $driver->logMessage('first', Logger::MESSAGE_INFO);
            self::assertStringContainsString('first', file_get_contents($path));
            self::assertFileDoesNotExist($path . '1');

            $driver->logMessage('second', Logger::MESSAGE_INFO);
            self::assertStringContainsString('first', file_get_contents($path . '1'));
            self::assertStringContainsString('second', file_get_contents($path));
        } finally {
            foreach ([$path, $path . '1'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($directory);
        }
    }
}
