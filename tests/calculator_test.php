<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/app/bootstrap.php';

use App\Services\NutritionCalculator;

function assert_same(mixed $actual, mixed $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$label}: got " . var_export($actual, true) . ", expected " . var_export($expected, true) . "\n");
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

/*
 * Male, 80 kg, 180 cm, 25 years, moderate, maintenance.
 * BMR = 10*80 + 6.25*180 - 5*25 + 5 = 800 + 1125 - 125 + 5 = 1805
 * TDEE = round(1805 * 1.55) = round(2797.75) = 2798
 * Calories = 2798 (no change, above the 1500 floor)
 * Protein = round(80 * 1.4) = 112 g
 * Fat = round(2798 * 0.25 / 9) = round(77.722...) = 78 g
 * Carbs = round((2798 - 112*4 - 78*9) / 4) = round(1648 / 4) = 412 g
 */
$maintain = NutritionCalculator::plan('male', 80, 180, 25, 'moderate', 'maintenance');
assert_same($maintain['bmr'], 1805, 'male maintenance bmr');
assert_same($maintain['tdee'], 2798, 'male maintenance tdee');
assert_same($maintain['calories'], 2798, 'male maintenance calories');
assert_same($maintain['protein_g'], 112, 'male maintenance protein');
assert_same($maintain['fat_g'], 78, 'male maintenance fat');
assert_same($maintain['carbs_g'], 412, 'male maintenance carbs');

/*
 * Female, 50 kg, 160 cm, 19 years, sedentary, weight loss.
 * BMR = 10*50 + 6.25*160 - 5*19 - 161 = 500 + 1000 - 95 - 161 = 1244
 * TDEE = round(1244 * 1.2) = round(1492.8) = 1493
 * Raw goal = 1493 - 500 = 993, raised to the female floor of 1200
 * Protein = round(50 * 1.8) = 90 g
 * Fat = round(1200 * 0.25 / 9) = round(33.333...) = 33 g
 * Carbs = round((1200 - 360 - 297) / 4) = round(543 / 4) = 136 g
 */
$loss = NutritionCalculator::plan('female', 50, 160, 19, 'sedentary', 'weight_loss');
assert_same($loss['bmr'], 1244, 'female loss bmr');
assert_same($loss['tdee'], 1493, 'female loss tdee');
assert_same($loss['calories'], 1200, 'female loss hits safe floor');
assert_same($loss['protein_g'], 90, 'female loss protein');
assert_same($loss['fat_g'], 33, 'female loss fat');
assert_same($loss['carbs_g'], 136, 'female loss carbs');

/*
 * Male, 45 kg, 160 cm, 60 years, sedentary, weight loss.
 * BMR = 10*45 + 6.25*160 - 5*60 + 5 = 450 + 1000 - 300 + 5 = 1155
 * TDEE = round(1155 * 1.2) = 1386
 * Raw goal = 886, raised to the male floor of 1500
 */
$maleFloor = NutritionCalculator::plan('male', 45, 160, 60, 'sedentary', 'weight_loss');
assert_same($maleFloor['bmr'], 1155, 'male floor bmr');
assert_same($maleFloor['tdee'], 1386, 'male floor tdee');
assert_same($maleFloor['calories'], 1500, 'male loss hits safe floor');
assert_same(NutritionCalculator::safeFloor('male'), 1500, 'male safe floor constant');
assert_same(NutritionCalculator::safeFloor('female'), 1200, 'female safe floor constant');

/*
 * Male, 70 kg, 175 cm, 30 years, very active, muscle gain.
 * BMR = 10*70 + 6.25*175 - 5*30 + 5 = 700 + 1093.75 - 150 + 5 = 1648.75 → 1649
 * TDEE = round(1649 * 1.9) = round(3133.1) = 3133
 * Calories = 3133 + 250 = 3383
 * Protein = round(70 * 2.0) = 140 g
 * Fat = round(3383 * 0.25 / 9) = round(93.972...) = 94 g
 * Carbs = round((3383 - 560 - 846) / 4) = round(1977 / 4) = 494 g
 */
$muscle = NutritionCalculator::plan('male', 70, 175, 30, 'very_active', 'muscle_gain');
assert_same($muscle['bmr'], 1649, 'muscle gain bmr');
assert_same($muscle['tdee'], 3133, 'muscle gain tdee');
assert_same($muscle['calories'], 3383, 'muscle gain calories');
assert_same($muscle['protein_g'], 140, 'muscle gain protein');
assert_same($muscle['fat_g'], 94, 'muscle gain fat');
assert_same($muscle['carbs_g'], 494, 'muscle gain carbs');

/*
 * Female, 65 kg, 170 cm, 22 years, light activity, weight gain.
 * BMR = 10*65 + 6.25*170 - 5*22 - 161 = 650 + 1062.5 - 110 - 161 = 1441.5 → 1442
 * TDEE = round(1442 * 1.375) = round(1982.75) = 1983
 * Calories = 1983 + 400 = 2383
 * Protein = round(65 * 1.6) = 104 g
 * Fat = round(2383 * 0.25 / 9) = round(66.194...) = 66 g
 * Carbs = round((2383 - 416 - 594) / 4) = round(1373 / 4) = 343 g
 */
$gain = NutritionCalculator::plan('female', 65, 170, 22, 'light', 'weight_gain');
assert_same($gain['bmr'], 1442, 'weight gain bmr');
assert_same($gain['tdee'], 1983, 'weight gain tdee');
assert_same($gain['calories'], 2383, 'weight gain calories');
assert_same($gain['protein_g'], 104, 'weight gain protein');
assert_same($gain['fat_g'], 66, 'weight gain fat');
assert_same($gain['carbs_g'], 343, 'weight gain carbs');

assert_throws(
    static fn () => NutritionCalculator::bmr('other', 70, 175, 25),
    'rejects unknown gender'
);
assert_throws(
    static fn () => NutritionCalculator::tdee(1800, 'athlete'),
    'rejects unknown activity'
);
assert_throws(
    static fn () => NutritionCalculator::goalCalories(2000, 'bulk', 'male'),
    'rejects unknown goal'
);

echo "All calculator checks passed\n";
