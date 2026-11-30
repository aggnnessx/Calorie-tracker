<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Step 1 of the planner: drop dishes that fail a hard rule.
 * Scoring comes later. This class does not read the database.
 */
final class PlannerService
{
    /**
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_budget?: float|int|null} $limits
     * @return list<array<string, mixed>>
     */
    public function filter(array $foods, array $limits): array
    {
        $blocked = array_map('intval', $limits['allergen_ids'] ?? []);
        $remainingCalories = (float) ($limits['remaining_calories'] ?? 0);
        $hasBudget = array_key_exists('remaining_budget', $limits) && $limits['remaining_budget'] !== null;
        $remainingBudget = $hasBudget ? (float) $limits['remaining_budget'] : null;

        $kept = [];
        foreach ($foods as $food) {
            if (empty($food['is_available'])) {
                continue;
            }
            if ($this->hitsAllergen($food['allergen_ids'] ?? [], $blocked)) {
                continue;
            }
            if ((float) ($food['calories'] ?? 0) > $remainingCalories) {
                continue;
            }
            if ($remainingBudget !== null && (float) ($food['price'] ?? 0) > $remainingBudget) {
                continue;
            }
            $kept[] = $food;
        }

        return $kept;
    }

    /**
     * @param list<int|string> $foodAllergens
     * @param list<int> $blocked
     */
    private function hitsAllergen(array $foodAllergens, array $blocked): bool
    {
        foreach ($foodAllergens as $id) {
            if (in_array((int) $id, $blocked, true)) {
                return true;
            }
        }

        return false;
    }
}
