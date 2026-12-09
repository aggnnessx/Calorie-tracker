<?php

declare(strict_types=1);

/**
 * Three new students, one per goal that changes the target in a different direction.
 * Weight gain uses the same onboarding path and is covered by the calculator suite.
 */

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\ProfileController;
use App\Core\Database;
use App\Repositories\FoodRepository;
use App\Repositories\GoalRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;
use App\Services\NutritionCalculator;
use App\Services\PlannerService;
use App\Services\StatsService;
use App\Services\WeightService;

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
    echo "SKIP regression: " . $e->getMessage() . "\n";
    exit(0);
}

$stamp = bin2hex(random_bytes(3));
$accounts = [
    ['goal' => 'weight_loss', 'name' => 'Loss Student', 'gender' => 'female', 'weight' => '58', 'height' => '162', 'birth' => '2005-02-02', 'activity' => 'light'],
    ['goal' => 'maintenance', 'name' => 'Maintain Student', 'gender' => 'male', 'weight' => '74', 'height' => '178', 'birth' => '2003-08-15', 'activity' => 'moderate'],
    ['goal' => 'muscle_gain', 'name' => 'Muscle Student', 'gender' => 'male', 'weight' => '68', 'height' => '176', 'birth' => '2004-11-20', 'activity' => 'active'],
];

$ids = [];
$auth = AuthService::make();
foreach ($accounts as $account) {
    $email = $account['goal'] . '.' . $stamp . '@uca.edu';
    $registered = $auth->register([
        'full_name' => $account['name'],
        'email' => $email,
        'password' => 'student123',
        'password_confirm' => 'student123',
    ]);
    assert_true($registered['ok'], $account['goal'] . ' account registers');
    $row = (new UserRepository($pdo))->findByEmail($email);
    assert_true(is_array($row), $account['goal'] . ' account is stored');
    $ids[$account['goal']] = (int) $row['id'];
}

$date = '2099-12-14';
$foodId = 0;
register_shutdown_function(static function () use ($pdo, &$ids, $date, &$foodId): void {
    foreach ($ids as $id) {
        $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
    }
    if ($foodId > 0) {
        $pdo->prepare('DELETE FROM food_items WHERE id = :id')->execute(['id' => $foodId]);
    }
});

$foods = new FoodRepository($pdo);
$foodId = $foods->create([
    'category_id' => (int) $pdo->query("SELECT id FROM food_categories WHERE name = 'Main'")->fetchColumn(),
    'name' => 'Regression lagman ' . $stamp,
    'description' => 'Regression plate',
    'portion_label' => '1 bowl',
    'portion_grams' => 350,
    'calories' => 520,
    'protein_g' => 22,
    'carbs_g' => 62,
    'fat_g' => 18,
    'is_active' => 1,
], []);
assert_true($foodId > 0, 'regression dish is in the catalog');

$profile = new ProfileController();
$diary = DiaryService::make();
$goals = GoalRepository::make();
$today = date('Y-m-d');
$targets = [];

foreach ($accounts as $account) {
    $goal = $account['goal'];
    $userId = $ids[$goal];
    $saved = $profile->saveForUser($userId, [
        'gender' => $account['gender'],
        'birth_date' => $account['birth'],
        'height_cm' => $account['height'],
        'weight_kg' => $account['weight'],
        'activity_level' => $account['activity'],
        'fitness_goal' => $goal,
    ]);
    assert_true($saved['ok'], $goal . ' onboarding saves');

    $age = NutritionCalculator::ageFromBirthDate($account['birth'], $today);
    $expected = NutritionCalculator::plan(
        $account['gender'],
        (float) $account['weight'],
        (float) $account['height'],
        $age,
        $account['activity'],
        $goal
    );
    $stored = $goals->latest($userId);
    assert_true(is_array($stored), $goal . ' target is stored');
    assert_true((int) $stored['calories'] === $expected['calories'], $goal . ' calories match the calculator');
    assert_true((int) $stored['protein_g'] === $expected['protein_g'], $goal . ' protein matches the calculator');
    assert_true((int) $stored['calories'] >= NutritionCalculator::safeFloor($account['gender']), $goal . ' stays on the safe floor');
    $targets[$goal] = $expected['calories'];

    $added = $diary->add($userId, $date, 'lunch', $foodId, '1');
    assert_true($added['ok'], $goal . ' can log the catalog dish');
    $day = $diary->day($userId, $date);
    assert_true((float) $day['totals']['calories'] === 520.0 && !array_key_exists('price_paid', $day['totals']), $goal . ' diary total is the dish');
    $left = $diary->remaining($userId, $date, $stored);
    assert_true($left !== null && (float) $left['calories'] === (float) ($expected['calories'] - 520), $goal . ' remaining is target minus eaten');

    $menu = MenuService::make()->studentMenu($userId, null, false);
    $plan = (new PlannerService())->explain(true, [[
        'id' => $foodId,
        'name' => 'Regression lagman',
        'calories' => 520,
        'protein_g' => 22,
        'carbs_g' => 62,
        'fat_g' => 18,
        'is_available' => true,
        'allergen_ids' => [],
    ]], [
        'allergen_ids' => [],
        'remaining_calories' => $left['calories'],
        'remaining_protein' => $left['protein_g'],
        'remaining_budget' => 1,
    ]);
    $kinds = array_map(static fn (array $plate): string => (string) $plate['kind'], $plan['results']);
    assert_true($plan['results'] !== [] && !in_array('cheapest', $kinds, true), $goal . ' planner returns a plate without a cheapest option');
    assert_true(!isset($plan['results'][0]['totals']['price']), $goal . ' planner totals have no price');
    $names = array_map(static fn (array $item): string => (string) $item['name'], $menu['items']);
    assert_true(in_array('Regression lagman ' . $stamp, $names, true), $goal . ' sees the catalog dish');

    $week = StatsService::make()->week($userId, $today);
    assert_true(count($week['days']) === 7 && $week['target'] === $expected['calories'], $goal . ' week chart uses the saved target');
}

assert_true($targets['muscle_gain'] > $targets['maintenance'] || $targets['weight_loss'] < $targets['maintenance'], 'the three goals do not collapse to one target');
assert_true($targets['weight_loss'] !== $targets['muscle_gain'], 'weight loss and muscle gain differ');

$stolen = $diary->delete($ids['maintenance'], (int) $diary->day($ids['weight_loss'], $date)['meals']['lunch'][0]['id']);
assert_true($stolen === false, 'one student cannot delete another student line');
assert_true(count($diary->day($ids['weight_loss'], $date)['meals']['lunch']) === 1, 'the weight-loss diary line is still there');

$heavier = WeightService::make()->add($ids['maintenance'], $today, '90');
assert_true($heavier['ok'] && $heavier['calories'] !== null && $heavier['calories'] !== $targets['maintenance'], 'a new weigh-in recalculates only that student');
assert_true((int) $goals->latest($ids['weight_loss'])['calories'] === $targets['weight_loss'], 'another student target is unchanged');

echo "ALL_OK\n";
