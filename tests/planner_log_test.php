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
    echo "SKIP planner log: " . $e->getMessage() . "\n";
    exit(0);
}

$users = new UserRepository($pdo);
$email = 'plate.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Plate Student');
$date = '2099-07-11';
$foodIds = [];
register_shutdown_function(static function () use ($pdo, $userId, $date, &$foodIds): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    $pdo->prepare('DELETE FROM daily_menus WHERE menu_date = :date')->execute(['date' => $date]);
    foreach ($foodIds as $foodId) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $foodId]);
    }
});

$foods = new FoodRepository($pdo);
$categoryId = $foods->categories()[0]['id'];
$make = static function (string $name, int $calories) use ($foods, $categoryId, &$foodIds): int {
    $id = $foods->create([
        'category_id' => $categoryId,
        'name' => $name . ' ' . bin2hex(random_bytes(2)),
        'description' => 'Plate test',
        'portion_label' => '1 plate',
        'portion_grams' => 200,
        'calories' => $calories,
        'protein_g' => 10,
        'carbs_g' => 20,
        'fat_g' => 5,
        'base_price' => 30,
        'is_active' => 1,
    ], []);
    $foodIds[] = $id;

    return $id;
};
$first = $make('Plate rice', 200);
$second = $make('Plate chicken', 300);

$menu = MenuService::make();
$saved = $menu->save($date, [
    ['food_id' => $first, 'price' => '25'],
    ['food_id' => $second, 'price' => '40'],
], true);
assert_true($saved['ok'], 'test menu published');

$diary = DiaryService::make();
$logged = $diary->addPlate($userId, $date, 'lunch', [$first, $second, $first]);
assert_true($logged['ok'] && count($logged['ids']) === 2, 'a plate saves each dish once');
$day = $diary->day($userId, $date);
assert_true(count($day['meals']['lunch']) === 2, 'both dishes land in lunch');
assert_true((float) $day['totals']['calories'] === 500.0 && (float) $day['totals']['price_paid'] === 65.0, 'plate totals add the snapshots');

foreach ($logged['ids'] as $itemId) {
    $diary->delete($userId, $itemId);
}
assert_true((float) $diary->totals($userId, $date)['calories'] === 0.0, 'cleared before the failed plate');

$pdo->prepare('UPDATE daily_menu_items SET is_available = 0 WHERE food_item_id = :id')->execute(['id' => $second]);
$failed = $diary->addPlate($userId, $date, 'lunch', [$first, $second]);
assert_true(!$failed['ok'] && $failed['ids'] === [], 'a sold-out dish rejects the plate');
assert_true(count($diary->day($userId, $date)['meals']['lunch']) === 0, 'a failed plate saves nothing');

$badMeal = $diary->addPlate($userId, $date, 'brunch', [$first]);
assert_true(!$badMeal['ok'], 'an unknown meal is rejected');

echo "All planner log checks passed\n";
