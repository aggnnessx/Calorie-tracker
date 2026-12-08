<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ROOT_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\View;
use App\Repositories\MealLogRepository;
use App\Repositories\UserRepository;
use App\Services\StatsService;

function assert_same(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$label}: got " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

try {
    $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
} catch (Throwable $e) {
    echo "SKIP stats: " . $e->getMessage() . "\n";
    exit(0);
}

$users = new UserRepository($pdo);
$email = 'stats.' . bin2hex(random_bytes(3)) . '@uca.edu';
$userId = $users->create($email, password_hash('secret123', PASSWORD_DEFAULT), 'Stats Student');
register_shutdown_function(static function () use ($pdo, $userId): void {
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
});

$logs = MealLogRepository::make();
$line = [
    'food_item_id' => null,
    'food_name' => 'Test plate',
    'servings' => '1.00',
    'calories' => 400,
    'protein_g' => 20,
    'carbs_g' => 40,
    'fat_g' => 10,
    'price_paid' => 50,
];
$logs->addItem($userId, '2026-12-08', 'lunch', $line);
$line['calories'] = 250;
$logs->addItem($userId, '2026-12-08', 'dinner', $line);
$line['calories'] = 900;
$logs->addItem($userId, '2026-12-06', 'lunch', $line);

$week = StatsService::make()->week($userId, '2026-12-08');
assert_same(count($week['days']), 7, 'the chart covers seven days');
assert_same($week['days'][0]['date'], '2026-12-02', 'the week starts six days back');
assert_same($week['days'][6]['date'], '2026-12-08', 'the week ends on the given day');
assert_same($week['days'][6]['calories'], 650.0, 'today adds every meal');
assert_same($week['days'][4]['calories'], 900.0, 'an earlier day keeps its own total');
assert_same($week['days'][1]['calories'], 0.0, 'a day with no log is zero');
assert_same($week['target'], null, 'a student without a plan has no target line');

$other = StatsService::make()->week($userId + 999999, '2026-12-08');
assert_same($other['days'][6]['calories'], 0.0, 'another id does not see these calories');

$html = View::make('stats.php', [
    'week' => $week,
]);
assert_same(str_contains($html, 'id="calorie-chart"'), true, 'the page has a chart canvas');
assert_same(str_contains($html, 'chart.umd.min.js'), true, 'the page loads Chart.js');
assert_same(str_contains($html, '650'), true, 'the table shows today’s calories');

echo "ALL_OK\n";
