<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\AuthService;
use App\Services\StatsService;

final class StatsController
{
    public function show(): void
    {
        $user = AuthService::user();
        View::render('stats.php', [
            'title' => 'Statistics',
            'currentNav' => 'stats',
            'week' => StatsService::make()->week((int) ($user['id'] ?? 0), date('Y-m-d')),
        ]);
    }
}
