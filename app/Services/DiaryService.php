<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MealLogRepository;
use App\Repositories\MenuRepository;
use Throwable;

final class DiaryService
{
    /** @var list<string> */
    public const MEALS = ['breakfast', 'lunch', 'dinner', 'snack'];

    /** @var list<string> */
    public const SERVINGS = ['0.25', '0.50', '0.75', '1.00', '1.50', '2.00', '3.00'];

    public function __construct(
        private MealLogRepository $logs,
        private MenuRepository $menus
    ) {
    }

    public static function make(): self
    {
        return new self(MealLogRepository::make(), MenuRepository::make());
    }

    public static function normalizeServings(string $value): ?string
    {
        if (!is_numeric($value)) {
            return null;
        }
        $normalized = number_format((float) $value, 2, '.', '');

        return in_array($normalized, self::SERVINGS, true) ? $normalized : null;
    }

    /**
     * @return array{meals: array<string, list<array<string, mixed>>>, totals: array<string, float>}
     */
    public function day(int $userId, string $date): array
    {
        return [
            'meals' => $this->logs->itemsForDay($userId, $date),
            'totals' => $this->logs->totals($userId, $date),
        ];
    }

    /** @return array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price_paid: float} */
    public function totals(int $userId, string $date): array
    {
        return $this->logs->totals($userId, $date);
    }

    /**
     * Goal minus what was logged, never below zero. Null when there is no goal.
     *
     * @param array{calories?: float|int, protein_g?: float|int, carbs_g?: float|int, fat_g?: float|int}|null $goal
     * @return array{calories: float, protein_g: float, carbs_g: float, fat_g: float}|null
     */
    public function remaining(int $userId, string $date, ?array $goal): ?array
    {
        if ($goal === null) {
            return null;
        }

        $eaten = $this->totals($userId, $date);

        return [
            'calories' => round(max(0, (float) ($goal['calories'] ?? 0) - $eaten['calories']), 1),
            'protein_g' => round(max(0, (float) ($goal['protein_g'] ?? 0) - $eaten['protein_g']), 1),
            'carbs_g' => round(max(0, (float) ($goal['carbs_g'] ?? 0) - $eaten['carbs_g']), 1),
            'fat_g' => round(max(0, (float) ($goal['fat_g'] ?? 0) - $eaten['fat_g']), 1),
        ];
    }

    /**
     * Copy the menu's name, kcal, macros, and day price onto the log line.
     *
     * @return array{ok: bool, error: string, id: int}
     */
    public function add(int $userId, string $date, string $mealType, int $foodId, string $servings): array
    {
        if (!in_array($mealType, self::MEALS, true)) {
            return ['ok' => false, 'error' => 'Choose breakfast, lunch, dinner, or a snack.', 'id' => 0];
        }
        $servings = self::normalizeServings($servings) ?? '';
        if ($servings === '') {
            return ['ok' => false, 'error' => 'Choose a portion size.', 'id' => 0];
        }

        $food = $this->menus->publishedFood($date, $foodId);
        $detail = $this->menus->food($foodId);
        if ($food === null || $detail === null) {
            return ['ok' => false, 'error' => 'That dish is not on the published menu for this day.', 'id' => 0];
        }

        $count = (float) $servings;
        $id = $this->logs->addItem($userId, $date, $mealType, [
            'food_item_id' => $foodId,
            'food_name' => (string) $detail['name'],
            'servings' => $servings,
            'calories' => round((float) $detail['calories'] * $count, 1),
            'protein_g' => round((float) $detail['protein_g'] * $count, 1),
            'carbs_g' => round((float) $detail['carbs_g'] * $count, 1),
            'fat_g' => round((float) $detail['fat_g'] * $count, 1),
            'price_paid' => round((float) $food['price'] * $count, 2),
        ]);

        return ['ok' => true, 'error' => '', 'id' => $id];
    }

    /**
     * Save every dish on a plate into one meal. Availability is checked again
     * for each dish, and a failure rolls the whole plate back.
     *
     * @param list<int|string> $foodIds
     * @return array{ok: bool, error: string, ids: list<int>}
     */
    public function addPlate(int $userId, string $date, string $mealType, array $foodIds): array
    {
        if (!in_array($mealType, self::MEALS, true)) {
            return ['ok' => false, 'error' => 'Choose breakfast, lunch, dinner, or a snack.', 'ids' => []];
        }

        $ids = [];
        foreach ($foodIds as $foodId) {
            $id = (int) $foodId;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            return ['ok' => false, 'error' => 'Choose a plate to log.', 'ids' => []];
        }

        $pdo = $this->logs->pdo();
        $pdo->beginTransaction();
        try {
            $saved = [];
            foreach ($ids as $foodId) {
                $detail = $this->menus->food($foodId);
                $name = is_array($detail) ? (string) $detail['name'] : 'That dish';
                $published = $this->menus->publishedFood($date, $foodId);
                if ($detail === null || $published === null) {
                    $pdo->rollBack();

                    return ['ok' => false, 'error' => $name . ' is no longer on the published menu.', 'ids' => []];
                }
                $result = $this->add($userId, $date, $mealType, $foodId, '1.00');
                if (!$result['ok']) {
                    $pdo->rollBack();

                    return ['ok' => false, 'error' => $result['error'], 'ids' => []];
                }
                $saved[] = $result['id'];
            }
            $pdo->commit();

            return ['ok' => true, 'error' => '', 'ids' => $saved];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array{ok: bool, error: string} */
    public function updateServings(int $userId, int $itemId, string $servings): array
    {
        $servings = self::normalizeServings($servings) ?? '';
        if ($servings === '') {
            return ['ok' => false, 'error' => 'Choose a portion size.'];
        }
        $item = $this->logs->findItem($userId, $itemId);
        if ($item === null) {
            return ['ok' => false, 'error' => 'That diary line was not found.'];
        }

        $old = (float) $item['servings'];
        if ($old <= 0) {
            return ['ok' => false, 'error' => 'That diary line cannot be edited.'];
        }
        $factor = (float) $servings / $old;
        $this->logs->updateServings(
            $userId,
            $itemId,
            $servings,
            round((float) $item['calories'] * $factor, 1),
            round((float) $item['protein_g'] * $factor, 1),
            round((float) $item['carbs_g'] * $factor, 1),
            round((float) $item['fat_g'] * $factor, 1),
            round((float) $item['price_paid'] * $factor, 2)
        );

        return ['ok' => true, 'error' => ''];
    }

    public function delete(int $userId, int $itemId): bool
    {
        return $this->logs->deleteItem($userId, $itemId);
    }
}
