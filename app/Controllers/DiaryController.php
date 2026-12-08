<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Repositories\GoalRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;
use DateTimeImmutable;

final class DiaryController
{
    public function show(): void
    {
        $date = MenuService::normalizeDate((string) ($_GET['date'] ?? '')) ?? date('Y-m-d');
        $this->render($date);
    }

    public function add(): void
    {
        $user = AuthService::user();
        $date = $this->postedDate();
        if ($date === null) {
            Session::flash('error', 'Pick a real date.');
            redirect('/diary');
        }
        $result = DiaryService::make()->add(
            (int) ($user['id'] ?? 0),
            $date,
            (string) ($_POST['meal_type'] ?? ''),
            (int) ($_POST['food_id'] ?? 0),
            (string) ($_POST['servings'] ?? '')
        );
        Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Added to your diary.' : $result['error']);
        redirect('/diary?date=' . $date);
    }

    public function update(): void
    {
        $user = AuthService::user();
        $date = $this->postedDate();
        if ($date === null) {
            Session::flash('error', 'Pick a real date.');
            redirect('/diary');
        }
        $result = DiaryService::make()->updateServings(
            (int) ($user['id'] ?? 0),
            (int) ($_POST['item_id'] ?? 0),
            (string) ($_POST['servings'] ?? '')
        );
        Session::flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Portion updated.' : $result['error']);
        redirect('/diary?date=' . $date);
    }

    public function delete(): void
    {
        $user = AuthService::user();
        $date = $this->postedDate();
        if ($date === null) {
            Session::flash('error', 'Pick a real date.');
            redirect('/diary');
        }
        $removed = DiaryService::make()->delete((int) ($user['id'] ?? 0), (int) ($_POST['item_id'] ?? 0));
        Session::flash($removed ? 'success' : 'error', $removed ? 'Removed from your diary.' : 'That diary line was not found.');
        redirect('/diary?date=' . $date);
    }

    private function postedDate(): ?string
    {
        return MenuService::normalizeDate((string) ($_POST['date'] ?? ''));
    }

    private function render(string $date): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $diaryService = DiaryService::make();
        $diary = $diaryService->day($userId, $date);
        $menu = MenuService::make()->studentMenu($date, $userId, null, false);
        $goal = GoalRepository::make()->latest($userId);
        $remaining = $diaryService->remaining($userId, $date, $goal);
        $day = new DateTimeImmutable($date);

        View::render('diary.php', [
            'title' => 'Diary',
            'currentNav' => 'diary',
            'date' => $date,
            'prevDate' => $day->modify('-1 day')->format('Y-m-d'),
            'nextDate' => $day->modify('+1 day')->format('Y-m-d'),
            'meals' => $diary['meals'],
            'totals' => $diary['totals'],
            'menuItems' => $menu['items'],
            'menuPublished' => $menu['published'],
            'goal' => $goal,
            'remaining' => $remaining,
            'servings' => DiaryService::SERVINGS,
        ]);
    }
}
