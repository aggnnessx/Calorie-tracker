<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent()) {
            $_SESSION = $_SESSION ?? [];
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        $params = self::cookieParams(self::requestIsHttps());
        ini_set('session.cookie_secure', $params['secure'] ? '1' : '0');

        session_name('uca_tracker');
        session_set_cookie_params($params);
        session_start();
    }

    /**
     * Cookie flags for the session id.
     * Secure is on only for HTTPS, so a local XAMPP site on http still logs in.
     *
     * @return array{lifetime: int, path: string, httponly: true, samesite: string, secure: bool}
     */
    public static function cookieParams(bool $secure): array
    {
        $lifetime = (int) ($_ENV['SESSION_LIFETIME'] ?? 7200);
        $base = app_base_path();

        return [
            'lifetime' => $lifetime,
            'path' => $base === '' ? '/' : $base . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $secure,
        ];
    }

    public static function requestIsHttps(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') {
            return true;
        }

        $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

        return $proto === 'https';
    }

    public static function regenerate(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function forget(): void
    {
        self::start();
        $_SESSION = [];
        if (!headers_sent() && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => (string) ($params['samesite'] ?? 'Lax'),
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /** @return list<array{type: string, message: string}> */
    public static function pullFlash(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }

        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }
}
