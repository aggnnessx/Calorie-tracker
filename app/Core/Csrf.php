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
        Session::flash('error', 'Your form expired. Refresh the page and try again.');
        redirect(app_request_path());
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
}
