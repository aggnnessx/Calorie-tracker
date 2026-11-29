<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class GoalRepository
{
    public function __construct(private PDO $pdo)
    {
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

    /** @return array<string, mixed>|null */
    public function latest(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, fitness_goal, bmr, tdee, calories, protein_g, carbs_g, fat_g, valid_from
             FROM nutrition_goals
             WHERE user_id = :user_id
             ORDER BY valid_from DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @param array{bmr: int, tdee: int, calories: int, protein_g: int, carbs_g: int, fat_g: int} $plan
     */
    public function save(int $userId, string $fitnessGoal, array $plan, string $validFrom): void
    {
        $existing = $this->pdo->prepare(
            'SELECT id FROM nutrition_goals WHERE user_id = :user_id AND valid_from = :valid_from LIMIT 1'
        );
        $existing->execute(['user_id' => $userId, 'valid_from' => $validFrom]);
        $id = $existing->fetchColumn();

        $values = [
            'fitness_goal' => $fitnessGoal,
            'bmr' => $plan['bmr'],
            'tdee' => $plan['tdee'],
            'calories' => $plan['calories'],
            'protein_g' => $plan['protein_g'],
            'carbs_g' => $plan['carbs_g'],
            'fat_g' => $plan['fat_g'],
        ];

        if ($id) {
            $stmt = $this->pdo->prepare(
                'UPDATE nutrition_goals
                 SET fitness_goal = :fitness_goal, bmr = :bmr, tdee = :tdee, calories = :calories,
                     protein_g = :protein_g, carbs_g = :carbs_g, fat_g = :fat_g
                 WHERE id = :id AND user_id = :user_id'
            );
            $stmt->execute($values + ['id' => (int) $id, 'user_id' => $userId]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO nutrition_goals
                (user_id, fitness_goal, bmr, tdee, calories, protein_g, carbs_g, fat_g, valid_from)
             VALUES
                (:user_id, :fitness_goal, :bmr, :tdee, :calories, :protein_g, :carbs_g, :fat_g, :valid_from)'
        );
        $stmt->execute($values + ['user_id' => $userId, 'valid_from' => $validFrom]);
    }
}
