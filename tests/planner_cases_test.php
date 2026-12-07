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
    ['id' => 1, 'name' => 'Chicken', 'calories' => 320, 'protein_g' => 45, 'carbs_g' => 0, 'fat_g' => 8, 'price' => 70, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 2, 'name' => 'Salad', 'calories' => 80, 'protein_g' => 2, 'carbs_g' => 6, 'fat_g' => 3, 'price' => 10, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 3, 'name' => 'Bread', 'calories' => 150, 'protein_g' => 5, 'carbs_g' => 28, 'fat_g' => 2, 'price' => 12, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 4, 'name' => 'Apple', 'calories' => 60, 'protein_g' => 0, 'carbs_g' => 16, 'fat_g' => 0, 'price' => 8, 'is_available' => true, 'allergen_ids' => []],
    ['id' => 5, 'name' => 'Kefir', 'calories' => 90, 'protein_g' => 6, 'carbs_g' => 8, 'fat_g' => 3, 'price' => 5, 'is_available' => true, 'allergen_ids' => [2]],
    ['id' => 6, 'name' => 'Sold out soup', 'calories' => 90, 'protein_g' => 6, 'carbs_g' => 10, 'fat_g' => 2, 'price' => 4, 'is_available' => false, 'allergen_ids' => []],
    ['id' => 7, 'name' => 'Feast', 'calories' => 900, 'protein_g' => 30, 'carbs_g' => 80, 'fat_g' => 40, 'price' => 40, 'is_available' => true, 'allergen_ids' => []],
];
$limits = [
    'allergen_ids' => [2],
    'remaining_calories' => 500,
    'remaining_protein' => 60,
    'remaining_budget' => 90,
];

$plates = $planner->varieties($foods, $limits);
$byKind = [];
foreach ($plates as $plate) {
    $byKind[$plate['kind']] = $plate;
}
$names = static function (array $plate): array {
    return array_map(static fn (array $item): string => (string) $item['name'], $plate['items']);
};

assert_same(array_keys($byKind), ['best', 'cheapest', 'protein'], 'P1 returns best match, cheapest, and highest protein');
assert_same($names($byKind['best']), ['Chicken', 'Salad', 'Apple'], 'P1 best match follows the weighted score');
assert_same($byKind['best']['title'], 'Best match', 'P1 best match is labeled');

assert_same($names($byKind['cheapest']), ['Apple', 'Salad', 'Bread'], 'P2 cheapest starts with the lowest prices');
assert_same($byKind['cheapest']['totals']['price'] < $byKind['best']['totals']['price'], true, 'P2 cheapest costs less than the best match');

assert_same($names($byKind['protein']), ['Chicken', 'Bread'], 'P3 highest protein leads with the richest dish');
assert_same(
    $byKind['protein']['totals']['protein_g'] > $byKind['best']['totals']['protein_g']
        && $byKind['protein']['totals']['protein_g'] > $byKind['cheapest']['totals']['protein_g'],
    true,
    'P3 highest protein beats the other plates'
);

$seen = [];
foreach ($plates as $plate) {
    foreach ($plate['items'] as $item) {
        $seen[] = $item['name'];
    }
}
assert_same(in_array('Kefir', $seen, true), false, 'P4 an allergen on the profile is left off every plate');
assert_same(in_array('Sold out soup', $seen, true), false, 'P5 a sold-out dish is left off every plate');
assert_same(in_array('Feast', $seen, true), false, 'P6 a dish over the calories left is left off every plate');

$tooPoor = $limits;
$tooPoor['remaining_budget'] = 3;
$poor = $planner->explain(true, true, $foods, $tooPoor);
assert_same($poor['message'], PlannerService::BUDGET_LOW, 'P7 a budget below every dish is explained');
assert_same($poor['results'], [], 'P7 a budget below every dish returns no plates');

$noneLeft = $limits;
$noneLeft['remaining_calories'] = 0;
$empty = $planner->explain(true, true, $foods, $noneLeft);
assert_same($empty['message'], PlannerService::NO_CALORIES, 'P8 no calories left is explained');
assert_same($empty['results'], [], 'P8 no calories left returns no plates');

echo "All planner cases P1-P8 passed\n";
