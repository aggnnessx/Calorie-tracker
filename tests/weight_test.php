<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\ProfileController;
use App\Core\Database;
use App\Repositories\GoalRepository;
use App\Repositories\UserRepository;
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
    echo "SKIP weight: " . $e->getMessage() . "\n";
    exit(0);
}

$users = new UserRepository($pdo);
$email = 'weight.' . bin2hex(random_bytes(3)) . '@uca.edu';
$otherEmail = 'weight.other.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Weight Student');
$otherId = $users->create($otherEmail, password_hash('secret123', PASSWORD_DEFAULT), 'Other Student');
register_shutdown_function(static function () use ($pdo, $userId, $otherId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $otherId]);
});

$saved = (new ProfileController())->saveForUser($userId, [
    'gender' => 'male',
    'birth_date' => '2004-04-04',
    'height_cm' => '175',
    'weight_kg' => '70',
    'activity_level' => 'moderate',
    'fitness_goal' => 'maintenance',
]);
assert_true($saved['ok'], 'profile saved before the weigh-in');
$before = (int) (GoalRepository::make()->latest($userId)['calories'] ?? 0);
assert_true($before > 0, 'a target exists at 70 kg');

$weights = WeightService::make();
$future = $weights->add($userId, '2999-01-01', '71');
assert_true(!$future['ok'] && isset($future['errors']['log_date']), 'a future weigh-in is rejected');
$light = $weights->add($userId, date('Y-m-d'), '10');
assert_true(!$light['ok'] && isset($light['errors']['weight_kg']), 'a weight under 25 kg is rejected');

$heavier = $weights->add($userId, date('Y-m-d'), '90');
assert_true($heavier['ok'] && $heavier['calories'] !== null && $heavier['calories'] > $before, 'a higher latest weight raises the calorie target');
$after = (int) (GoalRepository::make()->latest($userId)['calories'] ?? 0);
assert_true($after === $heavier['calories'], 'the saved goal matches the recalculated target');

$history = $weights->history($userId);
assert_true($history !== [] && (float) $history[array_key_last($history)]['weight_kg'] === 90.0, 'the history ends at 90 kg');
assert_true($weights->history($otherId) === [], 'another student does not see this weight log');

$older = $weights->add($userId, '2020-01-15', '80');
assert_true($older['ok'] && $older['calories'] === null, 'an older weigh-in does not replace today’s target');
assert_true((int) (GoalRepository::make()->latest($userId)['calories'] ?? 0) === $after, 'today’s target stays on the latest weight');

echo "ALL_OK\n";
