<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Daily targets from body data.
 *
 * Mifflin-St Jeor, then round to the nearest kcal at each step
 * (half up). Activity multipliers: sedentary 1.2, light 1.375,
 * moderate 1.55, active 1.725, very_active 1.9.
 *
 * Goal change from TDEE: weight_loss -500, maintenance 0,
 * weight_gain +400, muscle_gain +250. Result is never below the
 * safe floor (1500 kcal for male, 1200 kcal for female).
 *
 * Macros from the final calorie target and body weight:
 * protein g/kg is 1.8 / 1.4 / 1.6 / 2.0 for those four goals,
 * fat is 25% of calories, carbs take the remaining calories.
 * 4 kcal per gram of protein or carbs, 9 kcal per gram of fat.
 */
final class NutritionCalculator
{
    /** @var array<string, float> */
    private const ACTIVITY = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
        'active' => 1.725,
        'very_active' => 1.9,
    ];

    /** @var array<string, int> */
    private const GOAL_DELTA = [
        'weight_loss' => -500,
        'maintenance' => 0,
        'weight_gain' => 400,
        'muscle_gain' => 250,
    ];

    /** @var array<string, float> */
    private const PROTEIN_PER_KG = [
        'weight_loss' => 1.8,
        'maintenance' => 1.4,
        'weight_gain' => 1.6,
        'muscle_gain' => 2.0,
    ];

    public static function ageFromBirthDate(string $birthDate, string $today): int
    {
        $born = self::parseDate($birthDate);
        $on = self::parseDate($today);
        if ($born > $on) {
            throw new InvalidArgumentException('Birth date is in the future.');
        }

        return $born->diff($on)->y;
    }

    private static function parseDate(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            !$date instanceof \DateTimeImmutable
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('Birth date is not a real date.');
        }

        return $date;
    }

    public static function bmr(string $gender, float $weightKg, float $heightCm, int $age): int
    {
        self::assertGender($gender);
        self::assertRange($weightKg, 25, 300, 'weight_kg');
        self::assertRange($heightCm, 100, 250, 'height_cm');
        self::assertRange($age, 14, 80, 'age');

        $bmr = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);
        $bmr += $gender === 'male' ? 5 : -161;

        return self::roundInt($bmr);
    }

    public static function tdee(int $bmr, string $activityLevel): int
    {
        if (!isset(self::ACTIVITY[$activityLevel])) {
            throw new InvalidArgumentException('Unknown activity level.');
        }

        return self::roundInt($bmr * self::ACTIVITY[$activityLevel]);
    }

    public static function safeFloor(string $gender): int
    {
        self::assertGender($gender);

        return $gender === 'male' ? 1500 : 1200;
    }

    public static function goalCalories(int $tdee, string $goal, string $gender): int
    {
        if (!isset(self::GOAL_DELTA[$goal])) {
            throw new InvalidArgumentException('Unknown fitness goal.');
        }

        $target = $tdee + self::GOAL_DELTA[$goal];

        return max(self::safeFloor($gender), $target);
    }

    /**
     * @return array{protein_g: int, carbs_g: int, fat_g: int}
     */
    public static function macros(int $calories, float $weightKg, string $goal): array
    {
        if (!isset(self::PROTEIN_PER_KG[$goal])) {
            throw new InvalidArgumentException('Unknown fitness goal.');
        }
        self::assertRange($weightKg, 25, 300, 'weight_kg');
        if ($calories < 1) {
            throw new InvalidArgumentException('Calories must be positive.');
        }

        $protein = self::roundInt($weightKg * self::PROTEIN_PER_KG[$goal]);
        $fat = self::roundInt(($calories * 0.25) / 9);
        $spent = ($protein * 4) + ($fat * 9);
        $carbs = self::roundInt(($calories - $spent) / 4);
        if ($carbs < 0) {
            $carbs = 0;
        }

        return [
            'protein_g' => $protein,
            'carbs_g' => $carbs,
            'fat_g' => $fat,
        ];
    }

    /**
     * @return array{bmr: int, tdee: int, calories: int, protein_g: int, carbs_g: int, fat_g: int}
     */
    public static function plan(
        string $gender,
        float $weightKg,
        float $heightCm,
        int $age,
        string $activityLevel,
        string $goal
    ): array {
        $bmr = self::bmr($gender, $weightKg, $heightCm, $age);
        $tdee = self::tdee($bmr, $activityLevel);
        $calories = self::goalCalories($tdee, $goal, $gender);
        $macros = self::macros($calories, $weightKg, $goal);

        return [
            'bmr' => $bmr,
            'tdee' => $tdee,
            'calories' => $calories,
        ] + $macros;
    }

    private static function assertGender(string $gender): void
    {
        if ($gender !== 'male' && $gender !== 'female') {
            throw new InvalidArgumentException('Gender must be male or female.');
        }
    }

    private static function assertRange(float|int $value, float $min, float $max, string $label): void
    {
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException($label . ' is out of range.');
        }
    }

    private static function roundInt(float $value): int
    {
        return (int) round($value, 0, PHP_ROUND_HALF_UP);
    }
}
