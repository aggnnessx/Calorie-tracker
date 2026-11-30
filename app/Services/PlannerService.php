<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Hard filters, then a scored greedy plate of at most a few dishes.
 * This class does not read the database.
 */
final class PlannerService
{
    /** @var array{max_items: int, weights: array{protein: float, calories: float, price: float}} */
    private array $config;

    /** @param array<string, mixed>|null $config */
    public function __construct(?array $config = null)
    {
        $file = ROOT_PATH . '/config/planner.php';
        $loaded = $config ?? (is_file($file) ? require $file : []);
        $weights = is_array($loaded['weights'] ?? null) ? $loaded['weights'] : [];
        $max = (int) ($loaded['max_items'] ?? 4);

        $this->config = [
            'max_items' => $max > 0 ? $max : 4,
            'weights' => [
                'protein' => (float) ($weights['protein'] ?? 0.5),
                'calories' => (float) ($weights['calories'] ?? 0.3),
                'price' => (float) ($weights['price'] ?? 0.2),
            ],
        ];
    }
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
     * Score one dish against what is left. Weights come from config/planner.php.
     *
     * @param array<string, mixed> $food
     * @param array{remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     */
    public function score(array $food, array $limits): float
    {
        $weights = $this->config['weights'];
        $proteinRemaining = (float) ($limits['remaining_protein'] ?? 0);
        $caloriesRemaining = (float) ($limits['remaining_calories'] ?? 0);
        $hasBudget = array_key_exists('remaining_budget', $limits) && $limits['remaining_budget'] !== null;
        $budget = $hasBudget ? (float) $limits['remaining_budget'] : null;

        $proteinFit = $proteinRemaining > 0
            ? min((float) ($food['protein_g'] ?? 0), $proteinRemaining) / $proteinRemaining
            : 0.0;
        $calorieFit = $caloriesRemaining > 0
            ? 1 - ((float) ($food['calories'] ?? 0) / $caloriesRemaining)
            : 0.0;
        $priceFit = $budget === null
            ? 0.5
            : ($budget > 0 ? 1 - ((float) ($food['price'] ?? 0) / $budget) : 0.0);

        $score = ($weights['protein'] * $this->unit($proteinFit))
            + ($weights['calories'] * $this->unit($calorieFit))
            + ($weights['price'] * $this->unit($priceFit));

        return round($score, 4);
    }

    /**
     * Highest score first, then the next dishes that still fit. Stops at max_items.
     *
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @return array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, price: float}, leftover: array{calories: float, protein_g: float, budget: float|null}}
     */
    public function combine(array $foods, array $limits): array
    {
        $eligible = $this->filter($foods, $limits);
        foreach ($eligible as $index => $food) {
            $eligible[$index]['score'] = $this->score($food, $limits);
        }

        usort($eligible, function (array $a, array $b): int {
            $byScore = $b['score'] <=> $a['score'];
            if ($byScore !== 0) {
                return $byScore;
            }
            $byProtein = ((float) ($b['protein_g'] ?? 0)) <=> ((float) ($a['protein_g'] ?? 0));
            if ($byProtein !== 0) {
                return $byProtein;
            }
            $byPrice = ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0));
            if ($byPrice !== 0) {
                return $byPrice;
            }

            return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        $leftCalories = (float) ($limits['remaining_calories'] ?? 0);
        $leftProtein = (float) ($limits['remaining_protein'] ?? 0);
        $hasBudget = array_key_exists('remaining_budget', $limits) && $limits['remaining_budget'] !== null;
        $leftBudget = $hasBudget ? (float) $limits['remaining_budget'] : null;
        $picked = [];
        $usedCalories = 0.0;
        $usedProtein = 0.0;
        $usedPrice = 0.0;

        foreach ($eligible as $food) {
            if (count($picked) >= $this->config['max_items']) {
                break;
            }
            $calories = (float) ($food['calories'] ?? 0);
            $price = (float) ($food['price'] ?? 0);
            if ($calories > $leftCalories) {
                continue;
            }
            if ($leftBudget !== null && $price > $leftBudget) {
                continue;
            }
            $picked[] = $food;
            $leftCalories -= $calories;
            $leftProtein -= (float) ($food['protein_g'] ?? 0);
            if ($leftBudget !== null) {
                $leftBudget -= $price;
            }
            $usedCalories += $calories;
            $usedProtein += (float) ($food['protein_g'] ?? 0);
            $usedPrice += $price;
        }

        return [
            'items' => $picked,
            'totals' => [
                'calories' => round($usedCalories, 1),
                'protein_g' => round($usedProtein, 1),
                'price' => round($usedPrice, 2),
            ],
            'leftover' => [
                'calories' => round(max(0, $leftCalories), 1),
                'protein_g' => round(max(0, $leftProtein), 1),
                'budget' => $leftBudget === null ? null : round(max(0, $leftBudget), 2),
            ],
        ];
    }

    private function unit(float $value): float
    {
        return max(0.0, min(1.0, $value));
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
