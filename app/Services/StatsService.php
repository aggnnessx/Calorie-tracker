<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\GoalRepository;
use App\Repositories\MealLogRepository;
use DateTimeImmutable;

final class StatsService
{
    public function __construct(
        private MealLogRepository $logs,
        private GoalRepository $goals
    ) {
    }

    public static function make(): self
    {
        return new self(MealLogRepository::make(), GoalRepository::make());
    }

    /**
     * Seven days ending on $today, with the current calorie target.
     *
     * @return array{days: list<array{date: string, label: string, calories: float}>, target: int|null}
     */
    public function week(int $userId, string $today): array
    {
        $end = new DateTimeImmutable($today);
        $start = $end->modify('-6 days');
        $goal = $this->goals->latest($userId);
        $eaten = [];
        foreach ($this->logs->caloriesBetween($userId, $start->format('Y-m-d'), $today) as $row) {
            $eaten[$row['log_date']] = $row['calories'];
        }

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->modify('+' . $i . ' days');
            $key = $date->format('Y-m-d');
            $days[] = [
                'date' => $key,
                'label' => $date->format('D j M'),
                'calories' => $eaten[$key] ?? 0.0,
            ];
        }

        return [
            'days' => $days,
            'target' => $goal === null ? null : (int) $goal['calories'],
        ];
    }
}
