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

echo "All planner checks passed\n";
