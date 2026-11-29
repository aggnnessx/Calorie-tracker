<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Repositories\FoodRepository;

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
    echo "SKIP food admin: " . $e->getMessage() . "\n";
    exit(0);
}

$foods = new FoodRepository($pdo);
$categories = $foods->categories();
$allergens = $foods->allergens();
assert_true($categories !== [] && $allergens !== [], 'catalog lists exist');

$name = 'Test stew ' . bin2hex(random_bytes(3));
$id = 0;
register_shutdown_function(static function () use ($pdo, &$id): void {
    if ($id > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $id]);
    }
});
$id = $foods->create([
    'category_id' => $categories[0]['id'],
    'name' => $name,
    'description' => 'A test bowl',
    'portion_label' => '1 bowl',
    'portion_grams' => 300,
    'calories' => 400,
    'protein_g' => 18.5,
    'carbs_g' => 40,
    'fat_g' => 12,
    'base_price' => 90,
    'is_active' => 1,
], [$allergens[0]['id']]);

$row = $foods->find($id);
assert_true(is_array($row) && $row['name'] === $name, 'food created');
assert_true($row['image_path'] === FoodRepository::DEFAULT_IMAGE, 'default image stored');
assert_true($foods->allergenIdsFor($id) === [$allergens[0]['id']], 'food allergen saved');

$found = $foods->search($name);
assert_true(count($found) === 1 && (int) $found[0]['id'] === $id, 'search finds the new food');

$foods->update($id, [
    'category_id' => $categories[0]['id'],
    'name' => $name,
    'description' => 'Updated bowl',
    'portion_label' => '1 plate',
    'portion_grams' => 320,
    'calories' => 450,
    'protein_g' => 20,
    'carbs_g' => 42,
    'fat_g' => 14,
    'base_price' => 100,
    'is_active' => 1,
], []);

$row = $foods->find($id);
assert_true(is_array($row) && (int) $row['calories'] === 450 && $row['portion_label'] === '1 plate', 'food updated');
assert_true($foods->allergenIdsFor($id) === [], 'food allergens cleared');
assert_true($row['image_path'] === FoodRepository::DEFAULT_IMAGE, 'edit keeps the default image');

$pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $id]);
$removed = $id;
$id = 0;
assert_true($foods->find($removed) === null, 'test food removed');
echo "All food checks passed\n";
