<?php

declare(strict_types=1);

use Base\Session\BrowserSession;
use PHPUnit\Framework\TestCase;

final class BrowserSessionTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testNativeSessionRetainsNamespacesAndInvalidatesChangedBrowser(): void
    {
        $directory = sys_get_temp_dir() . '/base-browser-' . bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        $options = ['save_path' => $directory, 'use_cookies' => 0, 'use_strict_mode' => 1];
        try {
            $_SERVER['HTTP_USER_AGENT'] = 'test browser';
            $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
            $session = new BrowserSession($options);
            $session->bag('Laminas_Auth')->session = 7;
            $session->bag('angular_login')->url = '/admin';
            $session->bag('FlashMessenger')->info = 'saved';
            $session->expireAfterSeconds('angular_login', -1);
            $session->expireAfterHops('FlashMessenger', 1);
            $id = session_id();
            session_write_close();

            $next = new BrowserSession($options);
            self::assertSame(7, $next->bag('Laminas_Auth')->session);
            self::assertFalse(isset($next->bag('angular_login')->url));
            self::assertSame('saved', $next->bag('FlashMessenger')->info);
            self::assertSame('saved', $next->bag('FlashMessenger')->info);
            session_write_close();

            $later = new BrowserSession($options);
            self::assertFalse(isset($later->bag('FlashMessenger')->info));
            self::assertSame($id, session_id());
            session_write_close();

            $_SERVER['HTTP_USER_AGENT'] = 'different browser';
            self::assertFalse(isset((new BrowserSession($options))->bag('Laminas_Auth')->session));
            self::assertNotSame($id, session_id());
            self::assertFileDoesNotExist($directory . '/sess_' . $id);
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            foreach (glob($directory . '/sess_*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
