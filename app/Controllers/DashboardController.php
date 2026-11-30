<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\GoalRepository;
use App\Services\AuthService;
use App\Services\DiaryService;

final class DashboardController
{
    public function show(): void
    {
        $user = AuthService::user();
        $userId = $user === null ? 0 : (int) $user['id'];
        $goal = $user === null ? null : GoalRepository::make()->latest($userId);
        $diary = DiaryService::make();
        $today = date('Y-m-d');
        $emptyEaten = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0, 'price_paid' => 0.0];
        $eaten = $user === null ? $emptyEaten : $diary->totals($userId, $today);
        $remaining = $user === null ? null : $diary->remaining($userId, $today, $goal);
        $meals = $user === null
            ? ['breakfast' => [], 'lunch' => [], 'dinner' => [], 'snack' => []]
            : $diary->day($userId, $today)['meals'];
        View::render('dashboard.php', [
            'title' => 'Dashboard',
            'currentNav' => 'dashboard',
            'user' => $user,
            'goal' => $goal,
            'eaten' => $eaten,
            'remaining' => $remaining,
            'spent' => (float) $eaten['price_paid'],
            'meals' => $meals,
            'today' => $today,
        ]);
    }

    public function admin(): void
    {
        View::render('placeholder.php', [
            'title' => 'Admin',
            'currentNav' => '',
            'heading' => 'Admin',
            'message' => 'Staff tools for the menu and food catalog will go here.',
        ]);
    }
}
