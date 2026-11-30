<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\GoalRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;

final class DiaryApiController
{
    public function create(): void
    {
        $input = $this->input();
        $userId = $this->userId();
        $date = MenuService::normalizeDate((string) ($input['date'] ?? '')) ?? date('Y-m-d');
        $diary = DiaryService::make();
        $result = $diary->add(
            $userId,
            $date,
            (string) ($input['meal_type'] ?? ''),
            (int) ($input['food_id'] ?? 0),
            (string) ($input['servings'] ?? '')
        );
        if (!$result['ok']) {
            $this->respond($diary, $userId, $date, false, $result['error'], null, 422);
        }

        $item = $diary->day($userId, $date);
        $saved = null;
        foreach ($item['meals'] as $lines) {
            foreach ($lines as $line) {
                if ((int) $line['id'] === $result['id']) {
                    $saved = $line;
                }
            }
        }
        $this->respond($diary, $userId, $date, true, 'Added to your diary.', $saved);
    }

    public function update(): void
    {
        $input = $this->input();
        $userId = $this->userId();
        $date = MenuService::normalizeDate((string) ($input['date'] ?? '')) ?? date('Y-m-d');
        $diary = DiaryService::make();
        $itemId = (int) ($input['item_id'] ?? 0);
        $result = $diary->updateServings($userId, $itemId, (string) ($input['servings'] ?? ''));
        if (!$result['ok']) {
            $this->respond($diary, $userId, $date, false, $result['error'], null, 422);
        }

        $saved = null;
        foreach ($diary->day($userId, $date)['meals'] as $lines) {
            foreach ($lines as $line) {
                if ((int) $line['id'] === $itemId) {
                    $saved = $line;
                }
            }
        }
        $this->respond($diary, $userId, $date, true, 'Portion updated.', $saved);
    }

    public function delete(): void
    {
        $input = $this->input();
        $userId = $this->userId();
        $date = MenuService::normalizeDate((string) ($input['date'] ?? '')) ?? date('Y-m-d');
        $diary = DiaryService::make();
        $itemId = (int) ($input['item_id'] ?? 0);
        if (!$diary->delete($userId, $itemId)) {
            $this->respond($diary, $userId, $date, false, 'That diary line was not found.', null, 404);
        }

        $this->respond($diary, $userId, $date, true, 'Removed from your diary.', ['id' => $itemId]);
    }

    /** @return array<string, mixed> */
    private function input(): array
    {
        $json = json_body();

        return $json !== [] ? $json : $_POST;
    }

    private function userId(): int
    {
        $user = AuthService::user();
        if ($user === null) {
            json_response(['ok' => false, 'error' => 'Sign in to use the diary.'], 401);
        }

        return (int) $user['id'];
    }

    /** @param array<string, mixed>|null $item */
    private function respond(
        DiaryService $diary,
        int $userId,
        string $date,
        bool $ok,
        string $message,
        ?array $item,
        int $status = 200
    ): never {
        $goal = GoalRepository::make()->latest($userId);
        json_response([
            'ok' => $ok,
            'message' => $ok ? $message : '',
            'error' => $ok ? '' : $message,
            'item' => $item === null ? null : $this->presentItem($item),
            'totals' => $diary->totals($userId, $date),
            'remaining' => $diary->remaining($userId, $date, $goal),
        ], $status);
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function presentItem(array $item): array
    {
        if (!isset($item['food_name'])) {
            return ['id' => (int) ($item['id'] ?? 0)];
        }

        return [
            'id' => (int) $item['id'],
            'meal_type' => (string) ($item['meal_type'] ?? ''),
            'food_name' => (string) $item['food_name'],
            'servings' => number_format((float) $item['servings'], 2, '.', ''),
            'calories' => (float) $item['calories'],
            'protein_g' => (float) $item['protein_g'],
            'carbs_g' => (float) $item['carbs_g'],
            'fat_g' => (float) $item['fat_g'],
            'price_paid' => (float) $item['price_paid'],
        ];
    }
}
