<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\ProfileController;
use App\Core\Database;
use App\Repositories\FoodRepository;
use App\Repositories\GoalRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\UserRepository;
use App\Services\NutritionCalculator;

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
    echo "SKIP profile save: " . $e->getMessage() . "\n";
    exit(0);
}

$users = new UserRepository($pdo);
$email = 'plan.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Plan Student');
register_shutdown_function(static function () use ($pdo, $userId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
});

$allergens = (new FoodRepository($pdo))->allergens();
assert_true($allergens !== [], 'allergens exist');
$allergenId = $allergens[0]['id'];

$birth = '2001-06-15';
$today = date('Y-m-d');
$age = NutritionCalculator::ageFromBirthDate($birth, $today);
$expected = NutritionCalculator::plan('male', 80, 180, $age, 'moderate', 'maintenance');

$controller = new ProfileController();
$saved = $controller->saveForUser($userId, [
    'gender' => 'male',
    'birth_date' => $birth,
    'height_cm' => '180',
    'weight_kg' => '80',
    'activity_level' => 'moderate',
    'fitness_goal' => 'maintenance',
    'allergens' => [(string) $allergenId, '99999'],
    'daily_budget' => '200',
]);

assert_true($saved['ok'], 'onboarding save succeeds');
assert_true($saved['plan'] === $expected, 'saved plan matches the calculator');

$profiles = new ProfileRepository($pdo);
$profile = $profiles->find($userId);
assert_true(is_array($profile) && $profile['gender'] === 'male' && (int) $profile['height_cm'] === 180, 'profile row saved');
assert_true($profiles->allergenIds($userId) === [$allergenId], 'allergen saved and unknown id dropped');
assert_true($profiles->latestWeight($userId) === 80.0, 'first weight saved');

$goal = (new GoalRepository($pdo))->latest($userId);
assert_true(is_array($goal) && (int) $goal['calories'] === $expected['calories'], 'goal calories saved');
assert_true((int) $goal['protein_g'] === $expected['protein_g'], 'goal protein saved');
assert_true((int) $goal['carbs_g'] === $expected['carbs_g'], 'goal carbs saved');
assert_true((int) $goal['fat_g'] === $expected['fat_g'], 'goal fat saved');

$user = $users->findById($userId);
assert_true(is_array($user) && (int) $user['onboarding_done'] === 1, 'onboarding marked done');

$again = NutritionCalculator::plan('male', 70, 180, $age, 'moderate', 'weight_loss');
$updated = $controller->saveForUser($userId, [
    'gender' => 'male',
    'birth_date' => $birth,
    'height_cm' => '180',
    'weight_kg' => '70',
    'activity_level' => 'moderate',
    'fitness_goal' => 'weight_loss',
    'allergens' => [],
]);
assert_true($updated['ok'] && $updated['plan'] === $again, 'profile edit recalculates');
$goal = (new GoalRepository($pdo))->latest($userId);
assert_true(is_array($goal) && (int) $goal['calories'] === $again['calories'], 'same-day goal row updated');
assert_true($profiles->latestWeight($userId) === 70.0, 'same-day weight updated');
assert_true($profiles->allergenIds($userId) === [], 'allergens can be cleared');

$bad = $controller->saveForUser($userId, ['gender' => 'male']);
assert_true(!$bad['ok'] && isset($bad['errors']['birth_date']), 'missing birth date is rejected');

echo "All profile checks passed\n";
