<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\GoalRepository;
use App\Services\AuthService;

final class DashboardController
{
    public function show(): void
    {
        $user = AuthService::user();
        $goal = $user === null ? null : GoalRepository::make()->latest((int) $user['id']);
        View::render('dashboard.php', [
            'title' => 'Dashboard',
            'currentNav' => 'dashboard',
            'user' => $user,
            'goal' => $goal,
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
