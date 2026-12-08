<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ProfileRepository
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

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, birth_date, gender, height_cm, activity_level, fitness_goal
             FROM user_profiles
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** @return list<int> */
    public function allergenIds(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT allergen_id FROM user_allergens WHERE user_id = :user_id ORDER BY allergen_id'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function latestWeight(int $userId): ?float
    {
        $stmt = $this->pdo->prepare(
            'SELECT weight_kg FROM weight_logs WHERE user_id = :user_id ORDER BY log_date DESC, id DESC LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $value = $stmt->fetchColumn();

        return $value === false ? null : (float) $value;
    }

    /** @return list<array{log_date: string, weight_kg: float}> */
    public function weightHistory(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT log_date, weight_kg
             FROM weight_logs
             WHERE user_id = :user_id
             ORDER BY log_date ASC, id ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'log_date' => (string) $row['log_date'],
                'weight_kg' => (float) $row['weight_kg'],
            ];
        }

        return $rows;
    }

    public function saveProfile(
        int $userId,
        string $birthDate,
        string $gender,
        int $heightCm,
        string $activityLevel,
        string $fitnessGoal
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_profiles (user_id, birth_date, gender, height_cm, activity_level, fitness_goal)
             VALUES (:user_id, :birth_date, :gender, :height_cm, :activity_level, :fitness_goal)
             ON DUPLICATE KEY UPDATE
                birth_date = VALUES(birth_date),
                gender = VALUES(gender),
                height_cm = VALUES(height_cm),
                activity_level = VALUES(activity_level),
                fitness_goal = VALUES(fitness_goal)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'birth_date' => $birthDate,
            'gender' => $gender,
            'height_cm' => $heightCm,
            'activity_level' => $activityLevel,
            'fitness_goal' => $fitnessGoal,
        ]);
    }

    /** @param list<int> $allergenIds */
    public function replaceAllergens(int $userId, array $allergenIds): void
    {
        $this->pdo->prepare('DELETE FROM user_allergens WHERE user_id = :user_id')->execute(['user_id' => $userId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO user_allergens (user_id, allergen_id) VALUES (:user_id, :allergen_id)'
        );
        foreach ($allergenIds as $allergenId) {
            $insert->execute(['user_id' => $userId, 'allergen_id' => $allergenId]);
        }
    }

    public function saveWeight(int $userId, string $logDate, float $weightKg): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO weight_logs (user_id, log_date, weight_kg)
             VALUES (:user_id, :log_date, :weight_kg)
             ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'log_date' => $logDate,
            'weight_kg' => $weightKg,
        ]);
    }

    public function markOnboardingDone(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET onboarding_done = 1 WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
