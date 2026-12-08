<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Repositories\GoalRepository;
use App\Repositories\ProfileRepository;

final class WeightService
{
    public function __construct(
        private ProfileRepository $profiles,
        private GoalRepository $goals
    ) {
    }

    public static function make(): self
    {
        return new self(ProfileRepository::make(), GoalRepository::make());
    }

    /** @return list<array{log_date: string, weight_kg: float}> */
    public function history(int $userId): array
    {
        return $this->profiles->weightHistory($userId);
    }

    /**
     * Save one weigh-in. When that date is the latest, rebuild today's targets
     * from the profile and this weight.
     *
     * @return array{ok: bool, errors: array<string, string>, calories: int|null}
     */
    public function add(int $userId, string $date, string $weightRaw): array
    {
        $validator = new Validator([
            'log_date' => $date,
            'weight_kg' => $weightRaw,
        ]);
        $validator
            ->required('log_date', 'Date')
            ->required('weight_kg', 'Weight')
            ->range('weight_kg', 25, 300);

        $normalized = MenuService::normalizeDate($validator->value('log_date'));
        if ($validator->value('log_date') !== '' && $normalized === null) {
            $validator->addError('log_date', 'Pick a real date.');
        }
        if ($normalized !== null && $normalized > date('Y-m-d')) {
            $validator->addError('log_date', 'A weigh-in cannot be in the future.');
        }

        if ($validator->fails() || $normalized === null) {
            return ['ok' => false, 'errors' => $validator->errors(), 'calories' => null];
        }

        $weight = round((float) $validator->value('weight_kg'), 2);
        $this->profiles->saveWeight($userId, $normalized, $weight);

        return [
            'ok' => true,
            'errors' => [],
            'calories' => $this->recalculateIfLatest($userId, $normalized),
        ];
    }

    private function recalculateIfLatest(int $userId, string $date): ?int
    {
        $latestDate = '';
        foreach ($this->profiles->weightHistory($userId) as $row) {
            if ($row['log_date'] >= $latestDate) {
                $latestDate = $row['log_date'];
            }
        }
        if ($date !== $latestDate) {
            return null;
        }

        $profile = $this->profiles->find($userId);
        $weight = $this->profiles->latestWeight($userId);
        if ($profile === null || $weight === null) {
            return null;
        }

        $today = date('Y-m-d');
        $age = NutritionCalculator::ageFromBirthDate((string) $profile['birth_date'], $today);
        $plan = NutritionCalculator::plan(
            (string) $profile['gender'],
            $weight,
            (float) $profile['height_cm'],
            $age,
            (string) $profile['activity_level'],
            (string) $profile['fitness_goal']
        );
        $this->goals->save($userId, (string) $profile['fitness_goal'], $plan, $today);

        return $plan['calories'];
    }
}
