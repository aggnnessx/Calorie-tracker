<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        Session::start();
        $token = $_SESSION['_csrf'] ?? '';
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf'] = $token;
        }
        return $token;
    }

    public static function check(?string $token = null): bool
    {
        Session::start();
        $token ??= self::requestToken();
        $expected = $_SESSION['_csrf'] ?? '';

        return is_string($expected)
            && $expected !== ''
            && is_string($token)
            && hash_equals($expected, $token);
    }

    public static function verify(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        if (self::check()) {
            return;
        }

        if (str_starts_with(app_request_path(), '/api/')) {
            json_response([
                'ok' => false,
                'error' => 'Your form expired. Refresh the page and try again.',
            ], 419);
        }

        http_response_code(419);
        View::render('errors/status.php', [
            'title' => 'Form expired',
            'currentNav' => '',
            'code' => '419',
            'heading' => 'Form expired',
            'message' => 'The form expired. Refresh the page and try again.',
            'link' => self::safeReturnPath(),
            'linkLabel' => 'Go back',
        ]);
        exit;
    }

    /**
     * Where a failed browser form should land.
     * A POST-only address such as /diary/add has no page, so sending the browser there would 404.
     */
    public static function safeReturnPath(): string
    {
        $current = app_request_path();
        $referer = self::refererPath();
        if ($referer !== null && $referer !== $current) {
            return $referer;
        }

        return self::isPostOnly($current) ? '/' : $current;
    }

    private static function requestToken(): string
    {
        if (isset($_POST['_csrf'])) {
            return (string) $_POST['_csrf'];
        }
        if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        $body = json_body();

        return isset($body['_csrf']) ? (string) $body['_csrf'] : '';
    }

    private static function refererPath(): ?string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $path = parse_url($referer, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return null;
        }

        $base = app_base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || str_contains($path, ':')) {
            return null;
        }
        if (preg_match('/[\r\n\0]/', $path) === 1) {
            return null;
        }

        return $path;
    }

    private static function isPostOnly(string $path): bool
    {
        return in_array($path, [
            '/logout',
            '/diary/add',
            '/diary/update',
            '/diary/delete',
            '/admin/foods/save',
            '/admin/menu/save',
            '/admin/menu/copy',
        ], true);
    }
}
