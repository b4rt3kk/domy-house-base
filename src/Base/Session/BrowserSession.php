<?php

declare(strict_types=1);

namespace Base\Session;

use Laminas\Stdlib\ArrayObject;
use RuntimeException;

final class BrowserSession
{
    private static ?self $current = null;
    private array $values = [];
    private bool $started = false;
    private float $requestTime;

    /** Null options select a request-local store for tests. Native storage starts lazily. */
    public function __construct(private ?array $options = [])
    {
        $this->requestTime = microtime(true);
    }

    public static function current(): self
    {
        return self::$current ??= new self();
    }

    public static function setCurrent(self $session): void
    {
        self::$current = $session;
    }

    private function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->options !== null) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                $options = $this->options;
                if (isset($options['use_only_cookies'])
                    && (bool) ini_get('session.use_only_cookies') === $options['use_only_cookies']) {
                    unset($options['use_only_cookies']);
                }
                if (!session_start($options)) {
                    throw new RuntimeException('Cannot start the browser session');
                }
            }
            $this->values = &$_SESSION;
            $this->validateBrowser();
        }
        $this->started = true;
    }

    private function validateBrowser(): void
    {
        // Keep the on-disk validator keys understood by the previous MVC image.
        $browser = [
            'Laminas\Session\Validator\RemoteAddr' => $_SERVER['REMOTE_ADDR'] ?? '',
            'Laminas\Session\Validator\HttpUserAgent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ];
        $previous = $this->values['__Laminas']['_VALID'] ?? null;
        $recognized = $browser + ['Laminas\Session\Validator\Id' => session_id()];
        if ($previous !== null || isset($this->values['Laminas_Auth'])) {
            $valid = is_array($previous) && !array_diff_key($previous, $recognized);
            foreach ($browser as $key => $value) {
                $valid = $valid && array_key_exists($key, $previous) && $previous[$key] === $value;
            }
            if (!$valid) {
                $this->values = [];
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Cannot invalidate the previous browser session');
                }
            }
        }
        $this->values['__Laminas']['_VALID'] = $browser + ['Laminas\Session\Validator\Id' => session_id()];
    }

    /** Legacy images and the current application both persist these named objects. */
    public function bag(string $name): ArrayObject
    {
        if (!preg_match('/\A[a-z0-9][a-z0-9_\\\\]+\z/i', $name)) {
            throw new \InvalidArgumentException('Invalid browser session namespace name');
        }
        $this->start();
        $metadata = $this->values['__Laminas'][$name] ?? [];
        if (isset($metadata['EXPIRE']) && time() > $metadata['EXPIRE']) {
            $this->clear($name);
        } elseif (isset($metadata['EXPIRE_HOPS']) && $this->requestTime > $metadata['EXPIRE_HOPS']['ts']) {
            $hops = $metadata['EXPIRE_HOPS']['hops'] - 1;
            if ($hops < 0) {
                $this->clear($name);
            } else {
                $this->expireAfterHops($name, $hops);
            }
        }

        $value = $this->values[$name] ?? [];
        if ($value instanceof ArrayObject) {
            return $value;
        }
        if (!is_array($value)) {
            throw new RuntimeException('Invalid browser session namespace');
        }
        return $this->values[$name] = new ArrayObject($value, ArrayObject::ARRAY_AS_PROPS);
    }

    /** Reading an unknown list preference must not allocate a new session namespace. */
    public function existingBag(string $name): ?ArrayObject
    {
        $this->start();
        return isset($this->values[$name]) ? $this->bag($name) : null;
    }

    public function clear(string $name): void
    {
        $this->start();
        unset($this->values[$name], $this->values['__Laminas'][$name]);
    }

    public function expireAfterSeconds(string $name, int $seconds): void
    {
        $this->start();
        $this->values['__Laminas'][$name]['EXPIRE'] = time() + $seconds;
    }

    public function expireAfterHops(string $name, int $hops): void
    {
        $this->start();
        $this->values['__Laminas'][$name]['EXPIRE_HOPS'] = ['hops' => $hops, 'ts' => $this->requestTime];
    }
}
