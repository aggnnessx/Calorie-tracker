<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/app/bootstrap.php';

use App\Services\PlannerService;

function assert_same(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$label}: got " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

$planner = new PlannerService();
$foods = [
    ['id' => 1, 'name' => 'Plov', 'calories' => 540, 'price' => 140, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 2, 'name' => 'Kefir', 'calories' => 130, 'price' => 35, 'is_available' => true, 'allergen_ids' => [2]],
    ['id' => 3, 'name' => 'Apple', 'calories' => 80, 'price' => 20, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 4, 'name' => 'Sold out lagman', 'calories' => 100, 'price' => 10, 'is_available' => false, 'allergen_ids' => []],
    ['id' => 5, 'name' => 'Big plov', 'calories' => 900, 'price' => 50, 'is_available' => 1, 'allergen_ids' => []],
];

$kept = $planner->filter($foods, [
    'allergen_ids' => [2],
    'remaining_calories' => 600,
    'remaining_budget' => 100,
]);
$names = array_map(static fn (array $food): string => (string) $food['name'], $kept);
assert_same($names, ['Apple'], 'drops allergen, unavailable, over budget, and over calories');

$openBudget = $planner->filter($foods, [
    'allergen_ids' => [],
    'remaining_calories' => 600,
    'remaining_budget' => null,
]);
$openNames = array_map(static fn (array $food): string => (string) $food['name'], $openBudget);
assert_same($openNames, ['Plov', 'Kefir', 'Apple'], 'a blank budget does not reject a pricey dish');

$exact = $planner->filter(
    [['id' => 9, 'name' => 'Fit', 'calories' => 600, 'price' => 100, 'is_available' => true, 'allergen_ids' => []]],
    ['allergen_ids' => [], 'remaining_calories' => 600, 'remaining_budget' => 100]
);
assert_same(count($exact), 1, 'a dish that matches the remaining calories and budget stays');

$none = $planner->filter($foods, [
    'allergen_ids' => [],
    'remaining_calories' => 0,
    'remaining_budget' => 0,
]);
assert_same($none, [], 'nothing fits when calories and budget are used up');

$limits = [
    'allergen_ids' => [],
    'remaining_calories' => 1000,
    'remaining_protein' => 50,
    'remaining_budget' => 200,
];
$plate = ['name' => 'Plov', 'calories' => 200, 'protein_g' => 40, 'price' => 50, 'is_available' => true, 'allergen_ids' => []];
assert_same($planner->score($plate, $limits), 0.79, 'default weights score protein, calories, and price');
assert_same(
    $planner->score($plate, ['remaining_calories' => 1000, 'remaining_protein' => 50, 'remaining_budget' => null]),
    0.74,
    'a blank budget uses the neutral price fit'
);
assert_same(
    $planner->score($plate, ['remaining_calories' => 1000, 'remaining_protein' => 0, 'remaining_budget' => 200]),
    0.39,
    'protein fit is zero when no protein is left'
);

$proteinOnly = new PlannerService([
    'max_items' => 4,
    'weights' => ['protein' => 1, 'calories' => 0, 'price' => 0],
]);
assert_same($proteinOnly->score($plate, $limits), 0.8, 'config weights change the score');

$many = [];
foreach ([50, 40, 30, 20, 10] as $index => $protein) {
    $many[] = [
        'name' => 'Dish ' . $protein,
        'calories' => 10,
        'protein_g' => $protein,
        'price' => 5,
        'is_available' => true,
        'allergen_ids' => [],
    ];
}
$combo = $planner->combine($many, [
    'allergen_ids' => [],
    'remaining_calories' => 1000,
    'remaining_protein' => 100,
    'remaining_budget' => null,
]);
$comboNames = array_map(static fn (array $food): string => (string) $food['name'], $combo['items']);
assert_same($comboNames, ['Dish 50', 'Dish 40', 'Dish 30', 'Dish 20'], 'greedy plate stops at four items');
assert_same($combo['totals']['calories'], 40.0, 'plate calories are the sum of the four dishes');
assert_same($combo['leftover']['calories'], 960.0, 'leftover calories stay after the plate');

$skip = $planner->combine([
    ['name' => 'Feast', 'calories' => 800, 'protein_g' => 90, 'price' => 10, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Bite', 'calories' => 100, 'protein_g' => 5, 'price' => 10, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Crumb', 'calories' => 40, 'protein_g' => 1, 'price' => 10, 'is_available' => true, 'allergen_ids' => []],
], [
    'allergen_ids' => [],
    'remaining_calories' => 850,
    'remaining_protein' => 100,
    'remaining_budget' => null,
]);
$skipNames = array_map(static fn (array $food): string => (string) $food['name'], $skip['items']);
assert_same($skipNames, ['Feast', 'Crumb'], 'a dish that no longer fits is skipped');

$budgeted = $proteinOnly->combine([
    ['name' => 'High', 'calories' => 100, 'protein_g' => 40, 'price' => 20, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Mid', 'calories' => 100, 'protein_g' => 10, 'price' => 20, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Side', 'calories' => 100, 'protein_g' => 5, 'price' => 5, 'is_available' => true, 'allergen_ids' => []],
], [
    'allergen_ids' => [],
    'remaining_calories' => 500,
    'remaining_protein' => 100,
    'remaining_budget' => 30,
]);
$budgetNames = array_map(static fn (array $food): string => (string) $food['name'], $budgeted['items']);
assert_same($budgetNames, ['High', 'Side'], 'greedy plate skips a dish that exceeds the leftover budget');
assert_same($budgeted['leftover']['budget'], 5.0, 'leftover budget is what the plate did not spend');

$ranked = new PlannerService([
    'max_items' => 4,
    'weights' => ['protein' => 0, 'calories' => 0, 'price' => 0],
]);
$ties = $ranked->combine([
    ['name' => 'Zebra', 'calories' => 10, 'protein_g' => 10, 'price' => 20, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Costly', 'calories' => 10, 'protein_g' => 30, 'price' => 40, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Cheap', 'calories' => 10, 'protein_g' => 30, 'price' => 5, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Banana', 'calories' => 10, 'protein_g' => 30, 'price' => 5, 'is_available' => true, 'allergen_ids' => []],
    ['name' => 'Apple', 'calories' => 10, 'protein_g' => 30, 'price' => 5, 'is_available' => true, 'allergen_ids' => []],
], [
    'allergen_ids' => [],
    'remaining_calories' => 100,
    'remaining_protein' => 0,
    'remaining_budget' => null,
]);
$tieNames = array_map(static fn (array $food): string => (string) $food['name'], $ties['items']);
assert_same($tieNames, ['Apple', 'Banana', 'Cheap', 'Costly'], 'ties go to higher protein, then lower price, then name');

$config = require ROOT_PATH . '/config/planner.php';
assert_same($config['max_items'], 4, 'planner config caps a plate at four dishes');
assert_same($config['weights'], ['protein' => 0.5, 'calories' => 0.3, 'price' => 0.2], 'planner config stores the goal weights');

$plates = [];
foreach ([60, 50, 40, 30, 20, 10] as $protein) {
    $plates[] = [
        'id' => $protein,
        'name' => 'Dish ' . $protein,
        'calories' => 80,
        'protein_g' => $protein,
        'carbs_g' => 10,
        'fat_g' => 5,
        'price' => 12,
        'is_available' => true,
        'allergen_ids' => [],
    ];
}
$planLimits = [
    'allergen_ids' => [],
    'remaining_calories' => 200,
    'remaining_protein' => 100,
    'remaining_budget' => null,
];
$suggested = $planner->suggest($plates, $planLimits, 3);
assert_same(count($suggested), 3, 'suggest returns three different plates');
$suggestedNames = array_map(
    static fn (array $plate): array => array_map(static fn (array $item): string => (string) $item['name'], $plate['items']),
    $suggested
);
assert_same($suggestedNames, [
    ['Dish 60', 'Dish 50'],
    ['Dish 50', 'Dish 40'],
    ['Dish 40', 'Dish 30'],
], 'each plate drops the previous anchor dish');
assert_same($suggested[0]['totals'], [
    'calories' => 160.0,
    'protein_g' => 110.0,
    'carbs_g' => 20.0,
    'fat_g' => 10.0,
    'price' => 24.0,
], 'a plate total adds kcal, macros, and price');
assert_same(
    str_contains($suggested[0]['reason'], 'Best match for the protein, calories, and price you have left.'),
    true,
    'the top plate explains why it was chosen'
);
assert_same($suggested[1]['reason'] !== '' && $suggested[2]['reason'] !== '', true, 'every plate has a reason');

$cheap = $plates;
$cheap[2]['price'] = 4;
$cheap[3]['price'] = 4;
$cheaper = $planner->suggest($cheap, $planLimits, 3);
assert_same(
    str_contains($cheaper[2]['reason'], 'Costs less than the top plate'),
    true,
    'a cheaper later plate says so'
);

$edges = new PlannerService();
$edgeLimits = ['allergen_ids' => [], 'remaining_calories' => 500, 'remaining_protein' => 40, 'remaining_budget' => 10];
$edgeFoods = [
    ['id' => 1, 'name' => 'Plov', 'calories' => 200, 'protein_g' => 20, 'carbs_g' => 30, 'fat_g' => 8, 'price' => 40, 'is_available' => true, 'allergen_ids' => []],
];
assert_same($edges->explain(false, true, $edgeFoods, $edgeLimits)['message'], PlannerService::NO_MENU, 'no menu is explained');
assert_same($edges->explain(true, false, $edgeFoods, $edgeLimits)['message'], PlannerService::NO_GOAL, 'no calorie target is explained');
$noCalories = $edgeLimits;
$noCalories['remaining_calories'] = 0;
assert_same($edges->explain(true, true, $edgeFoods, $noCalories)['message'], PlannerService::NO_CALORIES, 'zero calories left is explained');
assert_same($edges->explain(true, true, $edgeFoods, $noCalories)['results'], [], 'zero calories left returns no plates');
$tooBig = $edgeLimits;
$tooBig['remaining_calories'] = 50;
$tooBig['remaining_budget'] = null;
assert_same($edges->explain(true, true, $edgeFoods, $tooBig)['message'], PlannerService::NO_FIT, 'a dish above the calories left is explained');
assert_same($edges->explain(true, true, $edgeFoods, $edgeLimits)['message'], PlannerService::BUDGET_LOW, 'a budget below every dish is explained');

echo "All planner checks passed\n";
