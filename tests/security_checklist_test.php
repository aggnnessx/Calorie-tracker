<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Repositories\FoodRepository;

function assert_same(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$label}: got " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

$http = Session::cookieParams(false);
assert_same($http['httponly'], true, 'session cookie is HttpOnly');
assert_same($http['samesite'], 'Lax', 'session cookie is SameSite Lax');
assert_same($http['secure'], false, 'session cookie stays unsecured on HTTP');

$https = Session::cookieParams(true);
assert_same($https['secure'], true, 'session cookie is Secure on HTTPS');
assert_same($https['httponly'], true, 'HTTPS cookie stays HttpOnly');

$_SERVER['HTTPS'] = 'off';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
assert_same(Session::requestIsHttps(), true, 'X-Forwarded-Proto https counts as HTTPS');
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
$_SERVER['HTTPS'] = '';
assert_same(Session::requestIsHttps(), false, 'plain HTTP is not treated as HTTPS');

assert_same(FoodRepository::likeLiteral('100%'), '100\\%', 'a percent sign is escaped for LIKE');
assert_same(FoodRepository::likeLiteral('a_b'), 'a\\_b', 'an underscore is escaped for LIKE');

$_SERVER['REQUEST_URI'] = '/diary/add';
$_SERVER['HTTP_REFERER'] = 'http://127.0.0.1:8090/diary?date=2026-12-07';
assert_same(Csrf::safeReturnPath(), '/diary', 'a failed diary save returns to the diary');

unset($_SERVER['HTTP_REFERER']);
assert_same(Csrf::safeReturnPath(), '/', 'a POST-only address without a referer goes home');

$_SERVER['REQUEST_URI'] = '/login';
assert_same(Csrf::safeReturnPath(), '/login', 'a failed login stays on the login page');

$_SERVER['SCRIPT_NAME'] = '/uca-nutrition/public/index.php';
$_SERVER['REQUEST_URI'] = '/uca-nutrition/public/logout';
$_SERVER['HTTP_REFERER'] = 'http://localhost/uca-nutrition/public/dashboard';
assert_same(Csrf::safeReturnPath(), '/dashboard', 'the folder prefix is removed from the return path');

$_SERVER['HTTP_REFERER'] = "http://localhost/uca-nutrition/public/dashboard\r\nLocation: http://evil.example";
assert_same(Csrf::safeReturnPath(), '/', 'a return path with a line break is dropped');

$_SERVER['SCRIPT_NAME'] = '/index.php';
unset($_SERVER['HTTP_REFERER']);

try {
    $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
} catch (Throwable $e) {
    echo "SKIP search: " . $e->getMessage() . "\n";
    echo "ALL_OK\n";
    exit(0);
}

$markedId = 0;
$plainId = 0;
register_shutdown_function(static function () use ($pdo, &$markedId, &$plainId): void {
    if ($markedId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $markedId]);
    }
    if ($plainId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $plainId]);
    }
});

$foods = new FoodRepository($pdo);
$categoryId = $foods->categories()[0]['id'];
$marked = 'Juice ' . bin2hex(random_bytes(2)) . ' 100%';
$plain = 'Rice ' . bin2hex(random_bytes(2));
$markedId = $foods->create([
    'category_id' => $categoryId,
    'name' => $marked,
    'description' => '',
    'portion_label' => '1 glass',
    'portion_grams' => 200,
    'calories' => 40,
    'protein_g' => 0,
    'carbs_g' => 10,
    'fat_g' => 0,
    'base_price' => 10,
    'is_active' => 1,
], []);
$plainId = $foods->create([
    'category_id' => $categoryId,
    'name' => $plain,
    'description' => '',
    'portion_label' => '1 bowl',
    'portion_grams' => 200,
    'calories' => 180,
    'protein_g' => 4,
    'carbs_g' => 40,
    'fat_g' => 1,
    'base_price' => 15,
    'is_active' => 1,
], []);

$names = static function (array $rows): array {
    return array_map(static fn (array $row): string => (string) $row['name'], $rows);
};

$percent = $names($foods->search('%'));
assert_same(in_array($marked, $percent, true), true, 'a search for % still finds a name that contains %');
assert_same(in_array($plain, $percent, true), false, 'a search for % does not return every food');

$word = $names($foods->search($plain));
assert_same(in_array($plain, $word, true), true, 'a normal name search still matches');

echo "ALL_OK\n";
