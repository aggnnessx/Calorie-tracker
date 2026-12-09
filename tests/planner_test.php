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
]);
$names = array_map(static fn (array $food): string => (string) $food['name'], $kept);
assert_same($names, ['Plov', 'Apple'], 'drops allergen, unavailable, and over calories');

$ignored = $planner->filter($foods, [
    'allergen_ids' => [2],
    'remaining_calories' => 600,
    'remaining_budget' => 1,
]);
$ignoredNames = array_map(static fn (array $food): string => (string) $food['name'], $ignored);
assert_same($ignoredNames, ['Plov', 'Apple'], 'a budget value does not change which dishes fit');

$exact = $planner->filter(
    [['id' => 9, 'name' => 'Fit', 'calories' => 600, 'is_available' => true, 'allergen_ids' => []]],
    ['allergen_ids' => [], 'remaining_calories' => 600]
);
assert_same(count($exact), 1, 'a dish that matches the remaining calories stays');

$none = $planner->filter($foods, [
    'allergen_ids' => [],
    'remaining_calories' => 0,
]);
assert_same($none, [], 'nothing fits when calories are used up');

$limits = [
    'allergen_ids' => [],
    'remaining_calories' => 1000,
    'remaining_protein' => 50,
    'remaining_budget' => 200,
];
$plate = ['name' => 'Plov', 'calories' => 200, 'protein_g' => 40, 'is_available' => true, 'allergen_ids' => []];
assert_same($planner->score($plate, $limits), 0.8, 'default weights score protein and calories');
assert_same(
    $planner->score($plate, ['remaining_calories' => 1000, 'remaining_protein' => 0]),
    0.32,
    'protein fit is zero when no protein is left'
);

$proteinOnly = new PlannerService([
    'max_items' => 4,
    'weights' => ['protein' => 1, 'calories' => 0],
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

$ranked = new PlannerService([
    'max_items' => 4,
    'weights' => ['protein' => 0, 'calories' => 0],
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
assert_same($tieNames, ['Apple', 'Banana', 'Cheap', 'Costly'], 'ties go to higher protein, then lower calories, then name');

$config = require ROOT_PATH . '/config/planner.php';
assert_same($config['max_items'], 4, 'planner config caps a plate at four dishes');
assert_same($config['weights'], ['protein' => 0.6, 'calories' => 0.4], 'planner config stores the goal weights');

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
], 'a plate total adds kcal and macros');
assert_same(
    str_contains($suggested[0]['reason'], 'Best match for the protein and calories you have left.'),
    true,
    'the top plate explains why it was chosen'
);
assert_same($suggested[1]['reason'] !== '' && $suggested[2]['reason'] !== '', true, 'every plate has a reason');

$edges = new PlannerService();
$edgeLimits = ['allergen_ids' => [], 'remaining_calories' => 500, 'remaining_protein' => 40];
$edgeFoods = [
    ['id' => 1, 'name' => 'Plov', 'calories' => 200, 'protein_g' => 20, 'carbs_g' => 30, 'fat_g' => 8, 'is_available' => true, 'allergen_ids' => []],
];
assert_same($edges->explain(true, [], $edgeLimits)['message'], PlannerService::NO_MENU, 'an empty catalog is explained');
assert_same($edges->explain(false, $edgeFoods, $edgeLimits)['message'], PlannerService::NO_GOAL, 'no calorie target is explained');
$noCalories = $edgeLimits;
$noCalories['remaining_calories'] = 0;
assert_same($edges->explain(true, $edgeFoods, $noCalories)['message'], PlannerService::NO_CALORIES, 'zero calories left is explained');
assert_same($edges->explain(true, $edgeFoods, $noCalories)['results'], [], 'zero calories left returns no plates');
$tooBig = $edgeLimits;
$tooBig['remaining_calories'] = 50;
assert_same($edges->explain(true, $edgeFoods, $tooBig)['message'], PlannerService::NO_FIT, 'a dish above the calories left is explained');
$priced = $edgeLimits;
$priced['remaining_budget'] = 1;
assert_same($edges->explain(true, $edgeFoods, $priced)['message'], '', 'a budget key does not empty the plate');

echo "All planner checks passed\n";
