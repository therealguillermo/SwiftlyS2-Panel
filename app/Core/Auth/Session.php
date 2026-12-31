<?php

declare(strict_types=1);

namespace App\Core\Auth;

defined('SP_ROOT') || exit;

/** PHP's own sessions, kept in storage/sessions. Visitors who never sign in get no cookie. */
class Session
{
    private const string COOKIE = 'sp_session';
    private const int IDLE_SECONDS = 7200;
    private const int MAX_SECONDS = 86400 * 7;

    private bool $started = false;

    public function __construct(private readonly string $folder, private readonly string $path, private readonly bool $secure)
    {
    }

    public function get(string $key): mixed
    {
        // Reading does not create a session for someone who has none.
        if (!$this->started && isset($_COOKIE[self::COOKIE])) {
            $this->start();
        }

        return $this->started ? ($_SESSION[$key] ?? null) : null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    /** Reads a value and forgets it: nonces and one-time messages. */
    public function pull(string $key): mixed
    {
        $value = $this->get($key);
        if ($value !== null) {
            unset($_SESSION[$key]);
        }

        return $value;
    }

    /** A fresh, empty session under a new id, so an id known before the sign-in is worth nothing after it. */
    public function renew(): void
    {
        $this->start();
        $_SESSION = ['started' => time(), 'seen' => time()];
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        session_destroy();
        unset($_COOKIE[self::COOKIE]); // or reading from it would begin another
        setcookie(self::COOKIE, '', ['expires' => 1] + $this->cookie());
        $this->started = false;
    }

    private function start(): void
    {
        if ($this->started) {
            return;
        }
        session_name(self::COOKIE);
        session_save_path($this->folder);
        session_set_cookie_params(['lifetime' => 0] + $this->cookie());
        session_start([
            'use_strict_mode' => '1',
            'use_only_cookies' => '1',
            'gc_maxlifetime' => (string) self::IDLE_SECONDS,
            'gc_probability' => '1',
            'gc_divisor' => '100',
            'cache_limiter' => '',
        ]);
        $this->started = true;
        $now = time();
        if ($now - (int) ($_SESSION['seen'] ?? $now) > self::IDLE_SECONDS || $now - (int) ($_SESSION['started'] ?? $now) > self::MAX_SECONDS) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['started'] ??= $now;
        $_SESSION['seen'] = $now;
    }

    /** @return array{path: string, secure: bool, httponly: true, samesite: 'Lax'} */
    private function cookie(): array
    {
        return ['path' => $this->path, 'secure' => $this->secure, 'httponly' => true, 'samesite' => 'Lax'];
    }
}
