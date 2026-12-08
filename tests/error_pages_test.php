<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Router;
use App\Core\View;

$_SERVER['REQUEST_URI'] = '/this-page-does-not-exist';
ob_start();
(new Router())->dispatch('GET', '/this-page-does-not-exist');
$routed = (string) ob_get_clean();
$routedStatus = http_response_code();

function assert_contains(string $html, string $needle, string $label): void
{
    if (!str_contains($html, $needle)) {
        fwrite(STDERR, "FAIL {$label}: missing {$needle}\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

$missing = View::make('errors/status.php', [
    'code' => '404',
    'heading' => 'Page not found',
    'message' => 'That address is not part of the tracker.',
    'link' => '/',
    'linkLabel' => 'Back to the menu',
]);
assert_contains($missing, 'Page not found', '404 page names the error');
assert_contains($missing, 'That address is not part of the tracker.', '404 page explains the address');
assert_contains($missing, 'Back to the menu', '404 page links home');

$forbidden = View::make('errors/status.php', [
    'code' => '403',
    'heading' => 'Admins only',
    'message' => 'This screen is for cafeteria staff.',
    'link' => '/dashboard',
    'linkLabel' => 'Back to your dashboard',
]);
assert_contains($forbidden, '403', '403 page shows the status');
assert_contains($forbidden, 'Admins only', '403 page names the error');
assert_contains($forbidden, 'cafeteria staff', '403 page explains who can open it');

$expired = View::make('errors/status.php', [
    'code' => '419',
    'heading' => 'Form expired',
    'message' => 'The form expired. Refresh the page and try again.',
    'link' => '/diary',
    'linkLabel' => 'Go back',
]);
assert_contains($expired, 'Form expired', '419 page names the error');
assert_contains($expired, 'Refresh the page', '419 page tells the student what to do');

assert_contains($routed, 'Page not found', 'an unknown address renders the 404 page');
assert_contains((string) $routedStatus, '404', 'an unknown address returns status 404');

echo "ALL_OK\n";
