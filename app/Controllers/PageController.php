<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\MenuRepository;
use App\Services\AuthService;
use App\Services\MenuService;

final class PageController
{
    public function home(): void
    {
        if (AuthService::needsOnboarding()) {
            redirect('/onboarding');
        }

        $date = MenuService::normalizeDate((string) ($_GET['date'] ?? '')) ?? date('Y-m-d');
        $categoryId = (int) ($_GET['category'] ?? 0);
        $hideUnsafe = isset($_GET['hide']) && (string) $_GET['hide'] === '1';
        $user = AuthService::user();
        $menu = MenuService::make()->studentMenu(
            $date,
            $user === null ? null : (int) $user['id'],
            $categoryId > 0 ? $categoryId : null,
            $hideUnsafe && $user !== null
        );

        View::render('home.php', [
            'title' => 'Menu',
            'currentNav' => 'menu',
            'menuDate' => $date,
            'categoryId' => $categoryId,
            'hideUnsafe' => $hideUnsafe,
            'menu' => $menu,
            'categories' => MenuRepository::make()->categories(),
            'signedIn' => $user !== null,
        ]);
    }

    public function diary(): void
    {
        View::render('placeholder.php', [
            'title' => 'Diary',
            'currentNav' => 'diary',
            'heading' => 'Food diary',
            'message' => 'Breakfast, lunch, dinner, and snacks for the selected day will be logged here.',
        ]);
    }

    public function goals(): void
    {
        View::render('placeholder.php', [
            'title' => 'Goals',
            'currentNav' => 'goals',
            'heading' => 'Nutrition goals',
            'message' => 'Calorie and macro targets calculated from the student profile will show here.',
        ]);
    }

    public function weight(): void
    {
        View::render('placeholder.php', [
            'title' => 'Weight',
            'currentNav' => 'weight',
            'heading' => 'Weight log',
            'message' => 'One weigh-in per day will be recorded here.',
        ]);
    }

}
