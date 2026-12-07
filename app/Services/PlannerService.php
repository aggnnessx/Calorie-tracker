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

        return $this->take($eligible, $limits);
    }

    /**
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @param callable(array<string, mixed>, array<string, mixed>): int $compare
     * @return array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}, leftover: array{calories: float, protein_g: float, budget: float|null}}
     */
    private function pack(array $foods, array $limits, callable $compare): array
    {
        $ranked = $foods;
        usort($ranked, $compare);

        return $this->take($ranked, $limits);
    }

    /**
     * @param list<array<string, mixed>> $ranked
     * @param array{remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @return array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}, leftover: array{calories: float, protein_g: float, budget: float|null}}
     */
    private function take(array $ranked, array $limits): array
    {
        $leftCalories = (float) ($limits['remaining_calories'] ?? 0);
        $leftProtein = (float) ($limits['remaining_protein'] ?? 0);
        $hasBudget = array_key_exists('remaining_budget', $limits) && $limits['remaining_budget'] !== null;
        $leftBudget = $hasBudget ? (float) $limits['remaining_budget'] : null;
        $picked = [];
        $usedCalories = 0.0;
        $usedProtein = 0.0;
        $usedCarbs = 0.0;
        $usedFat = 0.0;
        $usedPrice = 0.0;

        foreach ($ranked as $food) {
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
            $usedCarbs += (float) ($food['carbs_g'] ?? 0);
            $usedFat += (float) ($food['fat_g'] ?? 0);
            $usedPrice += $price;
        }

        return [
            'items' => $picked,
            'totals' => [
                'calories' => round($usedCalories, 1),
                'protein_g' => round($usedProtein, 1),
                'carbs_g' => round($usedCarbs, 1),
                'fat_g' => round($usedFat, 1),
                'price' => round($usedPrice, 2),
            ],
            'leftover' => [
                'calories' => round(max(0, $leftCalories), 1),
                'protein_g' => round(max(0, $leftProtein), 1),
                'budget' => $leftBudget === null ? null : round(max(0, $leftBudget), 2),
            ],
        ];
    }

    public const NO_MENU = 'The cafeteria has not published a menu for this day.';
    public const NO_GOAL = 'Set a calorie target before planning a plate.';
    public const NO_CALORIES = 'You have no calories left today.';
    public const NO_FIT = 'Nothing on today\'s menu fits the calories you have left.';
    public const BUDGET_LOW = 'Nothing on today\'s menu fits the budget you have left.';

    /**
     * Up to three different plates, or a message when nothing can be planned.
     *
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @return array{message: string, results: list<array{reason: string, items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}}>}
     */
    public function explain(bool $published, bool $hasGoal, array $foods, array $limits): array
    {
        if (!$published) {
            return ['message' => self::NO_MENU, 'results' => []];
        }
        if (!$hasGoal) {
            return ['message' => self::NO_GOAL, 'results' => []];
        }
        if ((float) ($limits['remaining_calories'] ?? 0) <= 0) {
            return ['message' => self::NO_CALORIES, 'results' => []];
        }

        $openBudget = $limits;
        $openBudget['remaining_budget'] = null;
        if ($this->filter($foods, $openBudget) === []) {
            return ['message' => self::NO_FIT, 'results' => []];
        }
        if ($this->filter($foods, $limits) === []) {
            return ['message' => self::BUDGET_LOW, 'results' => []];
        }

        return ['message' => '', 'results' => $this->varieties($foods, $limits)];
    }

    /**
     * Three plates: the weighted best match, the cheapest fit, and the highest protein.
     *
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @return list<array{kind: string, title: string, reason: string, items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}}>
     */
    public function varieties(array $foods, array $limits): array
    {
        $eligible = $this->filter($foods, $limits);
        $plans = [
            [
                'kind' => 'best',
                'title' => 'Best match',
                'detail' => 'Best match for the protein, calories, and price you have left.',
                'plate' => $this->combine($foods, $limits),
            ],
            [
                'kind' => 'cheapest',
                'title' => 'Cheapest',
                'detail' => 'Lowest price that still fits your calories and budget.',
                'plate' => $this->pack($eligible, $limits, function (array $a, array $b): int {
                    $byPrice = ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0));
                    if ($byPrice !== 0) {
                        return $byPrice;
                    }
                    $byProtein = ((float) ($b['protein_g'] ?? 0)) <=> ((float) ($a['protein_g'] ?? 0));
                    if ($byProtein !== 0) {
                        return $byProtein;
                    }

                    return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
                }),
            ],
            [
                'kind' => 'protein',
                'title' => 'Highest protein',
                'detail' => 'The most protein that still fits your calories and budget.',
                'plate' => $this->pack($eligible, $limits, function (array $a, array $b): int {
                    $byProtein = ((float) ($b['protein_g'] ?? 0)) <=> ((float) ($a['protein_g'] ?? 0));
                    if ($byProtein !== 0) {
                        return $byProtein;
                    }
                    $byCalories = ((float) ($a['calories'] ?? 0)) <=> ((float) ($b['calories'] ?? 0));
                    if ($byCalories !== 0) {
                        return $byCalories;
                    }

                    return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
                }),
            ],
        ];

        $results = [];
        foreach ($plans as $plan) {
            if ($plan['plate']['items'] === []) {
                continue;
            }
            $presented = $this->presentPlate($plan['plate']);
            $names = array_map(static fn (array $item): string => (string) $item['name'], $presented['items']);
            $results[] = [
                'kind' => $plan['kind'],
                'title' => $plan['title'],
                'reason' => $plan['title'] . '. ' . $this->joinNames($names) . '. ' . $plan['detail'],
                'items' => $presented['items'],
                'totals' => $presented['totals'],
            ];
        }

        return $results;
    }

    /**
     * @param list<array<string, mixed>> $foods
     * @param array{allergen_ids?: list<int>, remaining_calories?: float|int, remaining_protein?: float|int, remaining_budget?: float|int|null} $limits
     * @return list<array{reason: string, items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}}>
     */
    public function suggest(array $foods, array $limits, int $count = 3): array
    {
        $count = max(1, $count);
        $excluded = [];
        $seen = [];
        $plates = [];

        for ($attempt = 0; count($plates) < $count && $attempt < 8; $attempt++) {
            $pool = [];
            foreach ($foods as $food) {
                if (!in_array((int) ($food['id'] ?? 0), $excluded, true)) {
                    $pool[] = $food;
                }
            }
            $plate = $this->combine($pool, $limits);
            if ($plate['items'] === []) {
                break;
            }

            $ids = array_map(static fn (array $item): int => (int) ($item['id'] ?? 0), $plate['items']);
            $anchor = $ids[0];
            sort($ids);
            $key = implode('-', $ids);
            $excluded[] = $anchor;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $plates[] = $plate;
        }

        $results = [];
        foreach ($plates as $index => $plate) {
            $presented = $this->presentPlate($plate);
            $results[] = [
                'reason' => $this->reason($presented, $index, $results[0] ?? null),
                'items' => $presented['items'],
                'totals' => $presented['totals'],
            ];
        }

        return $results;
    }

    /**
     * @param array{items: list<array<string, mixed>>} $plate
     * @return array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}}
     */
    private function presentPlate(array $plate): array
    {
        $items = [];
        $totals = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0, 'price' => 0.0];
        foreach ($plate['items'] as $item) {
            $line = [
                'id' => (int) ($item['id'] ?? 0),
                'name' => (string) ($item['name'] ?? ''),
                'calories' => round((float) ($item['calories'] ?? 0), 1),
                'protein_g' => round((float) ($item['protein_g'] ?? 0), 1),
                'carbs_g' => round((float) ($item['carbs_g'] ?? 0), 1),
                'fat_g' => round((float) ($item['fat_g'] ?? 0), 1),
                'price' => round((float) ($item['price'] ?? 0), 2),
            ];
            $items[] = $line;
            $totals['calories'] += $line['calories'];
            $totals['protein_g'] += $line['protein_g'];
            $totals['carbs_g'] += $line['carbs_g'];
            $totals['fat_g'] += $line['fat_g'];
            $totals['price'] += $line['price'];
        }

        return [
            'items' => $items,
            'totals' => [
                'calories' => round($totals['calories'], 1),
                'protein_g' => round($totals['protein_g'], 1),
                'carbs_g' => round($totals['carbs_g'], 1),
                'fat_g' => round($totals['fat_g'], 1),
                'price' => round($totals['price'], 2),
            ],
        ];
    }

    /**
     * @param array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}} $plate
     * @param array{items: list<array<string, mixed>>, totals: array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price: float}}|null $first
     */
    private function reason(array $plate, int $index, ?array $first): string
    {
        $names = array_map(static fn (array $item): string => (string) $item['name'], $plate['items']);
        $label = $this->joinNames($names);
        if ($index === 0) {
            return $label . '. Best match for the protein, calories, and price you have left.';
        }
        if ($first !== null && $plate['totals']['price'] < $first['totals']['price']) {
            return $label . '. Costs less than the top plate and still fits.';
        }

        return $label . '. Another combination that fits the calories you have left.';
    }

    /** @param list<string> $names */
    private function joinNames(array $names): string
    {
        $names = array_values(array_filter($names, static fn (string $name): bool => $name !== ''));
        $count = count($names);
        if ($count === 0) {
            return 'This plate';
        }
        if ($count === 1) {
            return $names[0];
        }
        if ($count === 2) {
            return $names[0] . ' and ' . $names[1];
        }

        $last = array_pop($names);

        return implode(', ', $names) . ', and ' . $last;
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
