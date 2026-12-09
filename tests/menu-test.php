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

$users = new UserRepository($pdo);
$email = 'menu.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Menu Student');
$hiddenId = 0;
register_shutdown_function(static function () use ($pdo, $userId, &$hiddenId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    if ($hiddenId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $hiddenId]);
    }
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
$shown = $service->studentMenu($userId, null, false);
$indexed = [];
foreach ($shown['items'] as $item) {
    $indexed[$item['name']] = $item;
}
assert_true(isset($indexed['Plov'], $indexed['Kefir']), 'the catalog shows plov and kefir without a daily menu');
assert_true((int) $indexed['Plov']['calories'] === 540, 'plov keeps its calories');
assert_true($indexed['Kefir']['warning'] === ['Milk'], 'milk warning on kefir');
assert_true($indexed['Plov']['warning'] === [], 'plov has no warning for this student');

$mains = $service->studentMenu($userId, (int) $byName['Plov']['category_id'], false);
assert_true(count($mains['items']) >= 1 && $mains['items'][0]['category_id'] == $byName['Plov']['category_id'], 'category filter stays in one category');
$mainNames = array_map(static fn (array $row): string => (string) $row['name'], $mains['items']);
assert_true(in_array('Plov', $mainNames, true) && !in_array('Kefir', $mainNames, true), 'category filter keeps plov and drops kefir');

$safe = $service->studentMenu($userId, null, true);
$safeNames = array_map(static fn (array $row): string => (string) $row['name'], $safe['items']);
assert_true(in_array('Plov', $safeNames, true) && !in_array('Kefir', $safeNames, true), 'hide removes the allergen dish');

$guest = $service->studentMenu(null, null, true);
$guestNames = array_map(static fn (array $row): string => (string) $row['name'], $guest['items']);
assert_true(in_array('Kefir', $guestNames, true) && ($guest['items'][0]['warning'] ?? []) === [], 'guests are not filtered by allergens');

$menus = new MenuRepository($pdo);
$plov = $menus->food((int) $byName['Plov']['id']);
assert_true(is_array($plov) && $plov['name'] === 'Plov' && (int) $plov['calories'] === 540, 'food details load plov');
assert_true($menus->activeFood((int) $byName['Plov']['id']) !== null, 'an active dish can be logged');

$categoryId = (int) $pdo->query('SELECT id FROM food_categories ORDER BY id LIMIT 1')->fetchColumn();
$stmt = $pdo->prepare(
    'INSERT INTO food_items
        (category_id, name, description, portion_label, calories, protein_g, carbs_g, fat_g, is_active)
     VALUES (:category_id, :name, :description, :portion_label, 10, 1, 1, 1, 0)'
);
$stmt->execute([
    'category_id' => $categoryId,
    'name' => 'Hidden stew ' . bin2hex(random_bytes(2)),
    'description' => 'Not on the line',
    'portion_label' => '1 bowl',
]);
$hiddenId = (int) $pdo->lastInsertId();
assert_true($menus->activeFood($hiddenId) === null, 'an inactive dish is not in the catalog');
$catalogNames = array_map(static fn (array $row): string => (string) $row['name'], $service->studentMenu(null, null, false)['items']);
assert_true(!in_array((string) $pdo->query('SELECT name FROM food_items WHERE id = ' . $hiddenId)->fetchColumn(), $catalogNames, true), 'students do not see an inactive dish');

$namesFor = static function (string $meal) use ($service): array {
    return array_map(
        static fn (array $row): string => (string) $row['name'],
        $service->studentMenu(null, null, false, $meal)['items']
    );
};
$breakfastNames = $namesFor('breakfast');
$lunchNames = $namesFor('lunch');
$snackNames = $namesFor('snack');
assert_true(in_array('Oatmeal with milk', $breakfastNames, true) && in_array('Lepyoshka', $breakfastNames, true), 'breakfast includes oatmeal and bread');
assert_true(!in_array('Plov', $breakfastNames, true) && !in_array('Lagman', $breakfastNames, true) && !in_array('Borscht', $breakfastNames, true), 'breakfast hides lunch dishes');
assert_true(in_array('Plov', $lunchNames, true) && !in_array('Oatmeal with milk', $lunchNames, true), 'lunch includes plov and hides oatmeal');
assert_true(in_array('Apple', $snackNames, true) && !in_array('Lagman', $snackNames, true), 'a snack includes apple and hides lagman');
assert_true(in_array('Lepyoshka', $breakfastNames, true) && in_array('Lepyoshka', $lunchNames, true), 'bread is served at breakfast and lunch');
assert_true(in_array('Black tea', $lunchNames, true) && in_array('Apple', $lunchNames, true), 'tea and apple stay on the lunch list');

$breakfastCategories = [];
foreach ($service->studentMenu(null, null, false, 'breakfast')['items'] as $item) {
    $breakfastCategories[(string) $item['category_name']] = true;
}
assert_true(!isset($breakfastCategories['Main']) && !isset($breakfastCategories['Soup']), 'the breakfast planner list has no main or soup');

$html = View::make('partials/menu-cards.php', [
    'items' => [$indexed['Plov']],
    'emptyMessage' => '',
]);
assert_true(str_contains($html, '540 kcal') && str_contains($html, 'Contains') === false, 'cards show calories');
assert_true(!str_contains($html, 'som'), 'cards do not show a price');
assert_true(str_contains($html, 'assets/img/foods/plov.svg'), 'the plov card shows its own picture');
$foodPage = View::make('food.php', ['food' => $indexed['Plov'], 'warning' => []], null);
assert_true(str_contains($foodPage, 'assets/img/foods/plov.svg'), 'the plov page shows its own picture');

echo "All menu checks passed\n";
