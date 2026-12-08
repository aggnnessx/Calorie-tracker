<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MealLogRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public static function make(): self
    {
        try {
            $pdo = Database::get();
        } catch (\RuntimeException) {
            $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
        }

        return new self($pdo);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function itemsForDay(int $userId, string $date): array
    {
        $grouped = [
            'breakfast' => [],
            'lunch' => [],
            'dinner' => [],
            'snack' => [],
        ];
        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.food_item_id, i.food_name, i.servings, i.calories, i.protein_g, i.carbs_g, i.fat_g, i.price_paid,
                    l.meal_type
             FROM meal_log_items i
             JOIN meal_logs l ON l.id = i.meal_log_id
             WHERE l.user_id = :user_id AND l.log_date = :log_date
             ORDER BY i.id'
        );
        $stmt->execute(['user_id' => $userId, 'log_date' => $date]);
        foreach ($stmt->fetchAll() as $row) {
            $meal = (string) $row['meal_type'];
            if (!isset($grouped[$meal])) {
                continue;
            }
            $grouped[$meal][] = $row;
        }

        return $grouped;
    }

    /** @return array{calories: float, protein_g: float, carbs_g: float, fat_g: float, price_paid: float} */
    public function totals(int $userId, string $date): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(i.calories), 0) AS calories,
                    COALESCE(SUM(i.protein_g), 0) AS protein_g,
                    COALESCE(SUM(i.carbs_g), 0) AS carbs_g,
                    COALESCE(SUM(i.fat_g), 0) AS fat_g,
                    COALESCE(SUM(i.price_paid), 0) AS price_paid
             FROM meal_log_items i
             JOIN meal_logs l ON l.id = i.meal_log_id
             WHERE l.user_id = :user_id AND l.log_date = :log_date'
        );
        $stmt->execute(['user_id' => $userId, 'log_date' => $date]);
        $row = $stmt->fetch() ?: [];

        return [
            'calories' => (float) ($row['calories'] ?? 0),
            'protein_g' => (float) ($row['protein_g'] ?? 0),
            'carbs_g' => (float) ($row['carbs_g'] ?? 0),
            'fat_g' => (float) ($row['fat_g'] ?? 0),
            'price_paid' => (float) ($row['price_paid'] ?? 0),
        ];
    }

    /** @return list<array{log_date: string, calories: float}> */
    public function caloriesBetween(int $userId, string $start, string $end): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.log_date, COALESCE(SUM(i.calories), 0) AS calories
             FROM meal_logs l
             LEFT JOIN meal_log_items i ON i.meal_log_id = l.id
             WHERE l.user_id = :user_id AND l.log_date BETWEEN :start_date AND :end_date
             GROUP BY l.log_date
             ORDER BY l.log_date'
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $start,
            'end_date' => $end,
        ]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'log_date' => (string) $row['log_date'],
                'calories' => (float) $row['calories'],
            ];
        }

        return $rows;
    }

    /**
     * @param array{food_item_id: int|null, food_name: string, servings: string, calories: float, protein_g: float, carbs_g: float, fat_g: float, price_paid: float} $line
     */
    public function addItem(int $userId, string $date, string $mealType, array $line): int
    {
        $mealId = $this->ensureMeal($userId, $date, $mealType);
        $stmt = $this->pdo->prepare(
            'INSERT INTO meal_log_items
                (meal_log_id, food_item_id, food_name, servings, calories, protein_g, carbs_g, fat_g, price_paid)
             VALUES
                (:meal_log_id, :food_item_id, :food_name, :servings, :calories, :protein_g, :carbs_g, :fat_g, :price_paid)'
        );
        $stmt->execute([
            'meal_log_id' => $mealId,
            'food_item_id' => $line['food_item_id'],
            'food_name' => $line['food_name'],
            'servings' => $line['servings'],
            'calories' => $line['calories'],
            'protein_g' => $line['protein_g'],
            'carbs_g' => $line['carbs_g'],
            'fat_g' => $line['fat_g'],
            'price_paid' => $line['price_paid'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findItem(int $userId, int $itemId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.food_item_id, i.food_name, i.servings, i.calories, i.protein_g, i.carbs_g, i.fat_g, i.price_paid,
                    l.meal_type, l.log_date
             FROM meal_log_items i
             JOIN meal_logs l ON l.id = i.meal_log_id
             WHERE i.id = :id AND l.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $itemId, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function updateServings(int $userId, int $itemId, string $servings, float $calories, float $protein, float $carbs, float $fat, float $price): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE meal_log_items i
             JOIN meal_logs l ON l.id = i.meal_log_id
             SET i.servings = :servings, i.calories = :calories, i.protein_g = :protein_g,
                 i.carbs_g = :carbs_g, i.fat_g = :fat_g, i.price_paid = :price_paid
             WHERE i.id = :id AND l.user_id = :user_id'
        );
        $stmt->execute([
            'servings' => $servings,
            'calories' => $calories,
            'protein_g' => $protein,
            'carbs_g' => $carbs,
            'fat_g' => $fat,
            'price_paid' => $price,
            'id' => $itemId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function deleteItem(int $userId, int $itemId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE i FROM meal_log_items i
             JOIN meal_logs l ON l.id = i.meal_log_id
             WHERE i.id = :id AND l.user_id = :user_id'
        );
        $stmt->execute(['id' => $itemId, 'user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }

    private function ensureMeal(int $userId, string $date, string $mealType): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO meal_logs (user_id, log_date, meal_type)
             VALUES (:user_id, :log_date, :meal_type)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'log_date' => $date,
            'meal_type' => $mealType,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
