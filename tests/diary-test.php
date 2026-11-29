<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Repositories\FoodRepository;
use App\Repositories\UserRepository;
use App\Services\DiaryService;
use App\Services\MenuService;

function assert_true(bool $ok, string $label): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL {$label}\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

try {
    $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
} catch (Throwable $e) {
    echo "SKIP diary: " . $e->getMessage() . "\n";
    exit(0);
}

$users = new UserRepository($pdo);
$email = 'diary.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Diary Student');
$date = '2099-06-01';
$foodId = 0;
register_shutdown_function(static function () use ($pdo, $userId, $date, &$foodId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    $pdo->prepare('DELETE FROM daily_menus WHERE menu_date = :date')->execute(['date' => $date]);
    if ($foodId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $foodId]);
    }
});

$foods = new FoodRepository($pdo);
$categoryId = $foods->categories()[0]['id'];
$foodId = $foods->create([
    'category_id' => $categoryId,
    'name' => 'Diary plov ' . bin2hex(random_bytes(2)),
    'description' => 'Snapshot test',
    'portion_label' => '1 plate',
    'portion_grams' => 300,
    'calories' => 540,
    'protein_g' => 20,
    'carbs_g' => 68,
    'fat_g' => 20,
    'base_price' => 140,
    'is_active' => 1,
], []);

$menu = MenuService::make();
$saved = $menu->save($date, [['food_id' => $foodId, 'price' => '99']], true);
assert_true($saved['ok'], 'test menu published');

$diary = DiaryService::make();
$added = $diary->add($userId, $date, 'lunch', $foodId, '1');
assert_true($added['ok'], 'adds a menu item to lunch');

$day = $diary->day($userId, $date);
assert_true(count($day['meals']['lunch']) === 1, 'lunch has one line');
$line = $day['meals']['lunch'][0];
assert_true((float) $line['calories'] === 540.0 && (float) $line['price_paid'] === 99.0, 'snapshot stores kcal and day price');
assert_true((float) $day['totals']['calories'] === 540.0 && (float) $day['totals']['price_paid'] === 99.0, 'daily totals match the line');

$pdo->prepare('UPDATE food_items SET calories = 999, base_price = 5 WHERE id = :id')->execute(['id' => $foodId]);
$day = $diary->day($userId, $date);
assert_true((float) $day['meals']['lunch'][0]['calories'] === 540.0, 'later food edits do not change the snapshot');

$updated = $diary->updateServings($userId, (int) $line['id'], '2');
assert_true($updated['ok'], 'portion edit succeeds');
$day = $diary->day($userId, $date);
assert_true((float) $day['totals']['calories'] === 1080.0 && (float) $day['totals']['price_paid'] === 198.0, 'totals follow the new portion');

$removed = $diary->delete($userId, (int) $line['id']);
assert_true($removed, 'line deleted');
assert_true($diary->totals($userId, $date)['calories'] === 0.0, 'totals drop to zero');

$blocked = $diary->add($userId, $date, 'lunch', $foodId, '9');
assert_true(!$blocked['ok'], 'unknown portion is rejected');
assert_true(!$diary->delete($userId, 999999), 'another user line cannot be deleted by a missing id');

echo "All diary checks passed\n";
