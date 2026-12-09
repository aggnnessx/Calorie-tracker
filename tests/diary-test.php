<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\View;
use App\Repositories\FoodRepository;
use App\Repositories\UserRepository;
use App\Services\DiaryService;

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
register_shutdown_function(static function () use ($pdo, $userId, &$foodId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    if ($foodId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $foodId]);
    }
});

$foods = new FoodRepository($pdo);
$categoryId = (int) $pdo->query("SELECT id FROM food_categories WHERE name = 'Main'")->fetchColumn();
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
    'is_active' => 1,
], []);

$diary = DiaryService::make();
$added = $diary->add($userId, $date, 'lunch', $foodId, '1');
assert_true($added['ok'], 'an active dish logs on any date without a daily menu');

$day = $diary->day($userId, $date);
assert_true(count($day['meals']['lunch']) === 1, 'lunch has one line');
$line = $day['meals']['lunch'][0];
assert_true((float) $line['calories'] === 540.0 && !array_key_exists('price_paid', $line), 'snapshot stores kcal and not a price');
assert_true((float) $day['totals']['calories'] === 540.0 && !array_key_exists('price_paid', $day['totals']), 'daily totals match the line');

$left = $diary->remaining($userId, $date, [
    'calories' => 2000,
    'protein_g' => 100,
    'carbs_g' => 250,
    'fat_g' => 70,
]);
assert_true(
    $left !== null
    && $left['calories'] === 1460.0
    && $left['protein_g'] === 80.0
    && $left['carbs_g'] === 182.0
    && $left['fat_g'] === 50.0,
    'remaining calories and macros are goal minus the snapshot'
);
$over = $diary->remaining($userId, $date, ['calories' => 100, 'protein_g' => 1, 'carbs_g' => 1, 'fat_g' => 1]);
assert_true($over['calories'] === 0.0 && $over['protein_g'] === 0.0 && $over['carbs_g'] === 0.0 && $over['fat_g'] === 0.0, 'remaining never goes below zero');
assert_true($diary->remaining($userId, $date, null) === null, 'no goal means no remaining target');

$dashboard = View::make('dashboard.php', [
    'user' => ['full_name' => 'Diary Student'],
    'goal' => ['calories' => 2000, 'protein_g' => 100, 'carbs_g' => 250, 'fat_g' => 70],
    'eaten' => $day['totals'],
    'remaining' => $left,
    'meals' => $day['meals'],
    'today' => $date,
], null);
assert_true(!str_contains($dashboard, 'som') && !str_contains($dashboard, 'price_paid'), 'the dashboard response has no price');
$diaryPage = View::make('diary.php', [
    'user' => ['full_name' => 'Diary Student'],
    'date' => $date,
    'meals' => $day['meals'],
    'totals' => $day['totals'],
    'remaining' => $left,
    'menuItems' => [],
    'goal' => ['calories' => 2000],
], null);
assert_true(!str_contains($diaryPage, 'som') && !str_contains($diaryPage, 'price_paid'), 'the diary page has no price');

$pdo->prepare('UPDATE food_items SET calories = 999 WHERE id = :id')->execute(['id' => $foodId]);
$day = $diary->day($userId, $date);
assert_true((float) $day['meals']['lunch'][0]['calories'] === 540.0, 'later food edits do not change the snapshot');

$updated = $diary->updateServings($userId, (int) $line['id'], '2');
assert_true($updated['ok'], 'portion edit succeeds');
$day = $diary->day($userId, $date);
assert_true((float) $day['totals']['calories'] === 1080.0, 'portion edit scales the saved calories, not the new catalog calories');

$pdo->prepare('UPDATE food_items SET is_active = 0 WHERE id = :id')->execute(['id' => $foodId]);
$inactive = $diary->add($userId, '2099-06-02', 'lunch', $foodId, '1');
assert_true(!$inactive['ok'], 'an inactive dish is not logged');

$removed = $diary->delete($userId, (int) $line['id']);
assert_true($removed, 'line deleted');
assert_true($diary->totals($userId, $date)['calories'] === 0.0, 'totals drop to zero');

$blocked = $diary->add($userId, $date, 'lunch', $foodId, '9');
assert_true(!$blocked['ok'], 'unknown portion is rejected');
assert_true(!$diary->delete($userId, 999999), 'another user line cannot be deleted by a missing id');

$plovId = (int) $pdo->query("SELECT id FROM food_items WHERE name = 'Plov'")->fetchColumn();
$breakfastPlov = $diary->add($userId, '2099-06-03', 'breakfast', $plovId, '1');
assert_true(!$breakfastPlov['ok'] && str_contains($breakfastPlov['error'], 'not served at this meal'), 'breakfast refuses plov');
$lunchPlov = $diary->add($userId, '2099-06-03', 'lunch', $plovId, '1');
assert_true($lunchPlov['ok'], 'lunch accepts active plov without a daily menu');

echo "All diary checks passed\n";
