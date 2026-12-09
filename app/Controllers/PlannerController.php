<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\GoalRepository;
use App\Repositories\ProfileRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;
use App\Services\PlannerService;

final class PlannerController
{
    public function show(): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $goal = GoalRepository::make()->latest($userId);
        $today = date('Y-m-d');
        $remaining = DiaryService::make()->remaining($userId, $today, $goal);
        $calories = '';
        if ($remaining !== null) {
            $calories = rtrim(rtrim(number_format((float) $remaining['calories'], 1, '.', ''), '0'), '.');
        }

        View::render('planner.php', [
            'title' => 'Planner',
            'currentNav' => 'planner',
            'today' => $today,
            'calories' => $calories,
            'hasGoal' => $goal !== null,
        ]);
    }

    public function generate(): void
    {
        $user = AuthService::user();
        if ($user === null) {
            json_response(['ok' => false, 'error' => 'Sign in to plan a plate.', 'message' => '', 'results' => []], 401);
        }

        $input = json_body();
        if ($input === []) {
            $input = $_POST;
        }
        $userId = (int) $user['id'];
        $date = $this->date($input['date'] ?? null);
        if ($date === false) {
            json_response([
                'ok' => false,
                'error' => 'Pick a real date.',
                'message' => 'Pick a real date.',
                'results' => [],
            ], 422);
        }
        if (self::rejectedBudget($input['budget'] ?? null) !== null) {
            json_response([
                'ok' => false,
                'error' => 'The planner does not take a budget.',
                'message' => 'The planner does not take a budget.',
                'results' => [],
            ], 422);
        }
        $calories = $this->calories($input['calories'] ?? null);
        if ($calories === false) {
            json_response([
                'ok' => false,
                'error' => 'Enter calories between 0 and 20000.',
                'message' => 'Enter calories between 0 and 20000.',
                'results' => [],
            ], 422);
        }

        $meal = (string) ($input['meal_type'] ?? '');
        if (!in_array($meal, DiaryService::MEALS, true)) {
            json_response([
                'ok' => false,
                'error' => 'Choose breakfast, lunch, dinner, or a snack.',
                'message' => 'Choose breakfast, lunch, dinner, or a snack.',
                'results' => [],
            ], 422);
        }

        $goal = GoalRepository::make()->latest($userId);
        $menu = MenuService::make()->studentMenu($userId, null, false, $meal);
        $diary = DiaryService::make();
        $remaining = $goal === null ? null : $diary->remaining($userId, $date, $goal);
        $limits = [
            'allergen_ids' => ProfileRepository::make()->allergenIds($userId),
            'remaining_calories' => $calories ?? ($remaining['calories'] ?? 0),
            'remaining_protein' => $remaining['protein_g'] ?? 0,
        ];

        $foods = [];
        foreach ($menu['items'] as $item) {
            $allergenIds = [];
            foreach ($item['allergens'] ?? [] as $allergen) {
                $allergenIds[] = (int) ($allergen['id'] ?? 0);
            }
            $foods[] = [
                'id' => (int) ($item['id'] ?? 0),
                'name' => (string) ($item['name'] ?? ''),
                'calories' => (float) ($item['calories'] ?? 0),
                'protein_g' => (float) ($item['protein_g'] ?? 0),
                'carbs_g' => (float) ($item['carbs_g'] ?? 0),
                'fat_g' => (float) ($item['fat_g'] ?? 0),
                'is_available' => true,
                'allergen_ids' => $allergenIds,
            ];
        }

        $plan = (new PlannerService())->explain($goal !== null, $foods, $limits);
        json_response([
            'ok' => true,
            'error' => '',
            'message' => $plan['message'],
            'results' => $plan['results'],
        ]);
    }

    /** A non-blank budget is refused. Blank means the field was not sent. */
    public static function rejectedBudget(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return 'The planner does not take a budget.';
    }

    /** @return string|false */
    private function date(mixed $value): string|false
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return date('Y-m-d');
        }

        return MenuService::normalizeDate($raw) ?? false;
    }

    /** @return float|null|false null means use what the diary still has left */
    private function calories(mixed $value): float|null|false
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 20000) {
            return false;
        }

        return round((float) $value, 1);
    }

    public function log(): void
    {
        $user = AuthService::user();
        if ($user === null) {
            json_response(['ok' => false, 'error' => 'Sign in to log a meal.', 'message' => '', 'ids' => []], 401);
        }

        $input = json_body();
        if ($input === []) {
            $input = $_POST;
        }
        $userId = (int) $user['id'];
        $date = $this->date($input['date'] ?? null);
        if ($date === false) {
            json_response([
                'ok' => false,
                'error' => 'Pick a real date.',
                'message' => 'Pick a real date.',
                'ids' => [],
            ], 422);
        }
        $mealType = (string) ($input['meal_type'] ?? '');
        $foodIds = $input['food_ids'] ?? [];
        if (!is_array($foodIds)) {
            $foodIds = [];
        }

        $diary = DiaryService::make();
        $result = $diary->addPlate($userId, $date, $mealType, $foodIds);
        $goal = GoalRepository::make()->latest($userId);
        if (!$result['ok']) {
            json_response([
                'ok' => false,
                'error' => $result['error'],
                'message' => $result['error'],
                'ids' => [],
                'totals' => $diary->totals($userId, $date),
                'remaining' => $diary->remaining($userId, $date, $goal),
            ], 422);
        }

        json_response([
            'ok' => true,
            'error' => '',
            'message' => 'Logged to your diary.',
            'ids' => $result['ids'],
            'totals' => $diary->totals($userId, $date),
            'remaining' => $diary->remaining($userId, $date, $goal),
        ]);
    }
}
