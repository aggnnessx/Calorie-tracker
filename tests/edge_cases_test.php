<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\ProfileController;
use App\Core\Database;
use App\Core\Validator;
use App\Repositories\FoodRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;
use App\Services\NutritionCalculator;
use App\Services\PlannerService;

function assert_same(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$label}: got " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

function assert_throws(callable $fn, string $label): void
{
    try {
        $fn();
    } catch (InvalidArgumentException) {
        echo "PASS {$label}\n";
        return;
    }
    fwrite(STDERR, "FAIL {$label}: expected InvalidArgumentException\n");
    exit(1);
}

assert_throws(static fn () => NutritionCalculator::plan('female', 55, 165, 13, 'moderate', 'maintenance'), 'P9 age 13 is rejected');
assert_throws(static fn () => NutritionCalculator::plan('male', 70, 175, 81, 'moderate', 'maintenance'), 'P9 age 81 is rejected');
assert_throws(static fn () => NutritionCalculator::plan('male', 24, 175, 20, 'moderate', 'maintenance'), 'P9 weight under 25 kg is rejected');
assert_throws(static fn () => NutritionCalculator::plan('male', 70, 99, 20, 'moderate', 'maintenance'), 'P9 height under 100 cm is rejected');
assert_throws(static fn () => NutritionCalculator::plan('male', 301, 175, 20, 'moderate', 'maintenance'), 'P9 weight over 300 kg is rejected');

/*
 * Female, 25 kg, 100 cm, 80 years, sedentary, weight loss.
 * BMR = 314, TDEE = 377, target would be -123, so the floor is 1200.
 * Protein 45 g, fat 33 g, carbs 181 g.
 */
$floor = NutritionCalculator::plan('female', 25, 100, 80, 'sedentary', 'weight_loss');
assert_same($floor['calories'], 1200, 'P10 weight-loss calories stay at the 1200 kcal floor');
assert_same($floor['protein_g'], 45, 'P10 protein matches the body weight');
assert_same($floor['fat_g'], 33, 'P10 fat is 25% of the floored calories');
assert_same($floor['carbs_g'], 181, 'P10 carbs use the calories left after protein and fat');
assert_same($floor['carbs_g'] >= 0 && $floor['protein_g'] >= 0 && $floor['fat_g'] >= 0, true, 'P10 macros stay at zero or above');

$heavy = NutritionCalculator::macros(1200, 300, 'muscle_gain');
assert_same($heavy['carbs_g'], 0, 'P10 carbs do not go negative when protein already spends the calories');
assert_same($heavy['protein_g'] >= 0 && $heavy['fat_g'] >= 0, true, 'P10 protein and fat stay at zero or above');

$planner = new PlannerService();
$foods = [
    ['id' => 1, 'name' => 'Chicken', 'calories' => 320, 'protein_g' => 45, 'carbs_g' => 0, 'fat_g' => 8, 'price' => 70, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 2, 'name' => 'Salad', 'calories' => 80, 'protein_g' => 2, 'carbs_g' => 6, 'fat_g' => 3, 'price' => 10, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 3, 'name' => 'Bread', 'calories' => 150, 'protein_g' => 5, 'carbs_g' => 28, 'fat_g' => 2, 'price' => 12, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 4, 'name' => 'Apple', 'calories' => 60, 'protein_g' => 0, 'carbs_g' => 16, 'fat_g' => 0, 'price' => 8, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 5, 'name' => 'Kefir', 'calories' => 90, 'protein_g' => 6, 'carbs_g' => 8, 'fat_g' => 3, 'price' => 5, 'is_available' => true, 'allergen_ids' => [2]],
    ['id' => 6, 'name' => 'Sold out soup', 'calories' => 90, 'protein_g' => 6, 'carbs_g' => 10, 'fat_g' => 2, 'price' => 4, 'is_available' => false, 'allergen_ids' => []],
];
$limits = [
    'allergen_ids' => [2],
    'remaining_calories' => 500,
    'remaining_protein' => 60,
    'remaining_budget' => 90,
];

$closed = $planner->explain(true, [], $limits);
assert_same($closed['message'], PlannerService::NO_MENU, 'P13 an empty catalog is explained');
assert_same($closed['results'], [], 'P13 an empty catalog returns no plates');

$exactCalories = $limits;
$exactCalories['remaining_calories'] = 60;
$exactNames = array_map(
    static fn (array $food): string => (string) $food['name'],
    $planner->filter($foods, $exactCalories)
);
assert_same($exactNames, ['Apple'], 'P14 a dish that uses the calories exactly is kept');

$ignoredBudget = $limits;
$ignoredBudget['remaining_budget'] = 8;
$ignoredBudget['allergen_ids'] = [];
$budgetNames = array_map(
    static fn (array $food): string => (string) $food['name'],
    $planner->filter($foods, $ignoredBudget)
);
assert_same(in_array('Chicken', $budgetNames, true), true, 'P14 a budget value does not drop a dish');
assert_same(in_array('Sold out soup', $budgetNames, true), false, 'P14 a sold-out dish stays off');

$tooLong = new Validator(['full_name' => str_repeat('A', 121), 'email' => str_repeat('a', 191)]);
$tooLong->maxLength('full_name', 120)->maxLength('email', 190);
assert_same($tooLong->fails(), true, 'a name or email past the column size fails validation');
assert_same(isset($tooLong->errors()['full_name'], $tooLong->errors()['email']), true, 'both length errors are reported');

try {
    $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
} catch (Throwable $e) {
    echo "SKIP database edges: " . $e->getMessage() . "\n";
    echo "ALL_OK\n";
    exit(0);
}

$auth = AuthService::make();
$rejected = $auth->register([
    'full_name' => str_repeat('A', 121),
    'email' => 'edge.' . bin2hex(random_bytes(3)) . '@uca.edu',
    'password' => 'secret123',
    'password_confirm' => 'secret123',
]);
assert_same($rejected['ok'], false, 'register rejects a name longer than 120 characters');
assert_same(isset($rejected['errors']['full_name']), true, 'register reports the name length');

$profile = (new ProfileController())->saveForUser(1, [
    'gender' => 'male',
    'birth_date' => '2004-04-04',
    'height_cm' => '175',
    'weight_kg' => '10',
    'activity_level' => 'moderate',
    'fitness_goal' => 'maintenance',
]);
assert_same($profile['ok'], false, 'profile rejects a weight under 25 kg');
assert_same(isset($profile['errors']['weight_kg']), true, 'profile reports the weight error');

$users = new UserRepository($pdo);
$ownerEmail = 'owner.' . bin2hex(random_bytes(3)) . '@uca.edu';
$otherEmail = 'other.' . bin2hex(random_bytes(3)) . '@uca.edu';
$ownerId = $users->create($ownerEmail, password_hash('secret123', PASSWORD_DEFAULT), 'Owner Student');
$otherId = $users->create($otherEmail, password_hash('secret123', PASSWORD_DEFAULT), 'Other Student');
$date = '2099-08-12';
$foodId = 0;
$otherFoodId = 0;
register_shutdown_function(static function () use ($pdo, $ownerId, $otherId, $date, &$foodId, &$otherFoodId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $ownerId]);
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $otherId]);
    if ($foodId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $foodId]);
    }
    if ($otherFoodId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $otherFoodId]);
    }
});

$catalog = new FoodRepository($pdo);
$categoryId = (int) $pdo->query("SELECT id FROM food_categories WHERE name = 'Main'")->fetchColumn();
$foodId = $catalog->create([
    'category_id' => $categoryId,
    'name' => 'Edge plov ' . bin2hex(random_bytes(2)),
    'description' => 'Edge test',
    'portion_label' => '1 plate',
    'portion_grams' => 300,
    'calories' => 400,
    'protein_g' => 15,
    'carbs_g' => 50,
    'fat_g' => 12,
    'is_active' => 1,
], []);
$otherFoodId = $catalog->create([
    'category_id' => $categoryId,
    'name' => 'Edge soup ' . bin2hex(random_bytes(2)),
    'description' => 'Edge test',
    'portion_label' => '1 bowl',
    'portion_grams' => 250,
    'calories' => 180,
    'protein_g' => 8,
    'carbs_g' => 20,
    'fat_g' => 6,
    'is_active' => 1,
], []);

$diary = DiaryService::make();
$badPortion = $diary->add($ownerId, $date, 'lunch', $foodId, '1.2');
assert_same($badPortion['ok'], false, 'P11 a serving outside the list is rejected');
$badPortion2 = $diary->add($ownerId, $date, 'lunch', $foodId, '4');
assert_same($badPortion2['ok'], false, 'P11 four servings is rejected');
assert_same(count($diary->day($ownerId, $date)['meals']['lunch']), 0, 'P11 a rejected serving saves nothing');

$missing = $diary->add($ownerId, $date, 'lunch', 0, '1');
assert_same($missing['ok'], false, 'P11 a dish that is not on the menu is rejected');

$added = $diary->add($ownerId, $date, 'lunch', $foodId, '1');
assert_same($added['ok'], true, 'the owner can log their own lunch');
$lineId = $added['id'];

$stolen = $diary->delete($otherId, $lineId);
assert_same($stolen, false, 'P12 another student cannot delete this diary line');
$edited = $diary->updateServings($otherId, $lineId, '2');
assert_same($edited['ok'], false, 'P12 another student cannot change this portion');
$still = $diary->day($ownerId, $date);
assert_same(count($still['meals']['lunch']), 1, 'P12 the line is still on the owner diary');
assert_same((float) $still['meals']['lunch'][0]['servings'], 1.0, 'P12 the portion is unchanged');

$pdo->prepare('UPDATE food_items SET is_active = 0 WHERE id = :id')->execute(['id' => $otherFoodId]);
$plate = $diary->addPlate($ownerId, $date, 'dinner', [$foodId, $otherFoodId]);
assert_same($plate['ok'], false, 'P14 a plate with one inactive dish is rejected');
assert_same($plate['ids'], [], 'P14 the rejected plate returns no saved lines');
assert_same(count($diary->day($ownerId, $date)['meals']['dinner']), 0, 'P14 a rejected plate saves nothing');

echo "ALL_OK\n";
