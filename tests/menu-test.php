<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\View;
use App\Repositories\MenuRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\UserRepository;
use App\Services\MenuService;

function assert_true(bool $ok, string $label): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL {$label}\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

assert_true(MenuService::normalizeDate('2099-02-31') === null, 'rejects an impossible date');
assert_true(MenuService::normalizeDate('2099-04-02') === '2099-04-02', 'accepts a real date');

try {
    $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
} catch (Throwable $e) {
    echo "SKIP menu service: " . $e->getMessage() . "\n";
    exit(0);
}

$dates = ['2099-04-01', '2099-04-02', '2099-04-03'];
$users = new UserRepository($pdo);
$email = 'menu.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Menu Student');
register_shutdown_function(static function () use ($pdo, $userId, $dates): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    $pdo->exec("DELETE FROM daily_menus WHERE menu_date IN ('2099-04-01','2099-04-02','2099-04-03')");
});

$foods = $pdo->query(
    "SELECT f.id, f.name, f.category_id, f.calories, a.id AS allergen_id
     FROM food_items f
     LEFT JOIN food_allergens fa ON fa.food_item_id = f.id
     LEFT JOIN allergens a ON a.id = fa.allergen_id AND a.name = 'Milk'
     WHERE f.name IN ('Plov', 'Kefir')"
)->fetchAll();
$byName = [];
foreach ($foods as $food) {
    $byName[$food['name']] = $food;
}
assert_true(isset($byName['Plov'], $byName['Kefir']), 'plov and kefir exist');
$milkId = (int) $byName['Kefir']['allergen_id'];
assert_true($milkId > 0, 'kefir is tagged with milk');
(new ProfileRepository($pdo))->replaceAllergens($userId, [$milkId]);

$service = MenuService::make();
$draft = $service->save('2099-04-02', [
    ['food_id' => (int) $byName['Plov']['id'], 'price' => '99'],
    ['food_id' => (int) $byName['Kefir']['id'], 'price' => '15'],
], false);
assert_true($draft['ok'], 'draft save succeeds');

$hidden = $service->studentMenu('2099-04-02', $userId, null, false);
assert_true($hidden['published'] === false && $hidden['items'] === [], 'draft is hidden from students');

$live = $service->save('2099-04-02', [
    ['food_id' => (int) $byName['Plov']['id'], 'price' => '99'],
    ['food_id' => (int) $byName['Kefir']['id'], 'price' => '15'],
    ['food_id' => 999999, 'price' => '5'],
], true);
assert_true($live['ok'], 'publish succeeds');

$shown = $service->studentMenu('2099-04-02', $userId, null, false);
assert_true($shown['published'] === true && count($shown['items']) === 2, 'student sees both dishes');
$indexed = [];
foreach ($shown['items'] as $item) {
    $indexed[$item['name']] = $item;
}
assert_true((float) $indexed['Plov']['price'] === 99.0 && (int) $indexed['Plov']['calories'] === 540, 'plov keeps day price and calories');
assert_true((float) $indexed['Kefir']['price'] === 15.0, 'kefir day price saved');
assert_true($indexed['Kefir']['warning'] === ['Milk'], 'milk warning on kefir');
assert_true($indexed['Plov']['warning'] === [], 'plov has no warning for this student');

$mains = $service->studentMenu('2099-04-02', $userId, (int) $byName['Plov']['category_id'], false);
assert_true(count($mains['items']) === 1 && $mains['items'][0]['name'] === 'Plov', 'category filter keeps plov');

$safe = $service->studentMenu('2099-04-02', $userId, null, true);
assert_true(count($safe['items']) === 1 && $safe['items'][0]['name'] === 'Plov', 'hide removes the allergen dish');

$guest = $service->studentMenu('2099-04-02', null, null, true);
assert_true(count($guest['items']) === 2 && $guest['items'][0]['warning'] === [], 'guests are not filtered by allergens');

$missing = $service->copyYesterday('2099-04-02');
assert_true(!$missing['ok'], 'copy fails when yesterday is empty');

$copied = $service->copyYesterday('2099-04-03');
assert_true($copied['ok'] && $copied['published'] === false, 'copy creates an unpublished menu');
$copyRow = (new MenuRepository($pdo))->findByDate('2099-04-03');
assert_true(is_array($copyRow) && (int) $copyRow['is_published'] === 0, 'copied day stays a draft');
$copiedItems = $service->studentMenu('2099-04-03', null, null, false);
assert_true($copiedItems['items'] === [], 'draft copy is not on the student menu');
$copiedRows = (new MenuRepository($pdo))->items((int) $copyRow['id']);
$copiedNames = array_map(static fn (array $row): string => (string) $row['name'], $copiedRows);
sort($copiedNames);
assert_true($copiedNames === ['Kefir', 'Plov'], 'copy keeps both dishes');

$refused = $service->save('2099-04-01', [], true);
assert_true(!$refused['ok'] && isset($refused['errors']['foods']), 'publish needs at least one food');

$menus = new MenuRepository($pdo);
$plov = $menus->food((int) $byName['Plov']['id']);
assert_true(is_array($plov) && $plov['name'] === 'Plov' && (int) $plov['calories'] === 540, 'food details load plov');
$dayPrice = $menus->publishedFood('2099-04-02', (int) $byName['Plov']['id']);
assert_true(is_array($dayPrice) && (float) $dayPrice['price'] === 99.0, 'published day price is readable');
assert_true($menus->publishedFood('2099-04-03', (int) $byName['Plov']['id']) === null, 'draft day has no public price');

$html = View::make('partials/menu-cards.php', [
    'items' => $shown['items'],
    'emptyMessage' => '',
]);
assert_true(str_contains($html, '99 som') && str_contains($html, '540 kcal') && str_contains($html, 'Contains Milk'), 'cards show price, calories, and the warning');

echo "All menu checks passed\n";
