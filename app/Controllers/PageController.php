<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\GoalRepository;
use App\Repositories\MenuRepository;
use App\Repositories\ProfileRepository;
use App\Services\AuthService;
use App\Services\DiaryService;
use App\Services\MenuService;

final class PageController
{
    public function home(): void
    {
        if (AuthService::needsOnboarding()) {
            redirect('/onboarding');
        }

        $today = date('Y-m-d');
        $categoryId = (int) ($_GET['category'] ?? 0);
        $meal = (string) ($_GET['meal'] ?? '');
        if (!in_array($meal, DiaryService::MEALS, true)) {
            $meal = '';
        }
        $hideUnsafe = isset($_GET['hide']) && (string) $_GET['hide'] === '1';
        $user = AuthService::user();
        $menu = MenuService::make()->studentMenu(
            $user === null ? null : (int) $user['id'],
            $categoryId > 0 ? $categoryId : null,
            $hideUnsafe && $user !== null,
            $meal !== '' ? $meal : null
        );

        $goal = null;
        $remaining = null;
        $eaten = ['calories' => 0.0, 'protein_g' => 0.0, 'carbs_g' => 0.0, 'fat_g' => 0.0];
        if ($user !== null) {
            $diary = DiaryService::make();
            $goal = GoalRepository::make()->latest((int) $user['id']);
            $eaten = $diary->totals((int) $user['id'], $today);
            $remaining = $diary->remaining((int) $user['id'], $today, $goal);
        }

        View::render('home.php', [
            'title' => 'Menu',
            'currentNav' => 'menu',
            'menuDate' => $today,
            'categoryId' => $categoryId,
            'meal' => $meal,
            'hideUnsafe' => $hideUnsafe,
            'menu' => $menu,
            'categories' => MenuRepository::make()->categories(),
            'signedIn' => $user !== null,
            'goal' => $goal,
            'eaten' => $eaten,
            'remaining' => $remaining,
        ]);
    }

    public function food(): void
    {
        if (AuthService::needsOnboarding()) {
            redirect('/onboarding');
        }

        $id = (int) ($_GET['id'] ?? 0);
        $menus = MenuRepository::make();
        $food = $menus->food($id);
        if ($food === null) {
            http_response_code(404);
            View::render('errors/status.php', [
                'title' => 'Food not found',
                'currentNav' => 'menu',
                'code' => '404',
                'heading' => 'Food not found',
                'message' => 'That dish is not in the catalog.',
                'link' => '/',
                'linkLabel' => 'Back to the menu',
            ]);
            return;
        }

        $user = AuthService::user();
        $userAllergens = $user === null ? [] : ProfileRepository::make()->allergenIds((int) $user['id']);
        $warning = [];
        foreach ($food['allergens'] as $allergen) {
            if (in_array($allergen['id'], $userAllergens, true)) {
                $warning[] = $allergen['name'];
            }
        }
        View::render('food.php', [
            'title' => (string) $food['name'],
            'currentNav' => 'menu',
            'food' => $food,
            'warning' => $warning,
        ]);
    }

    public function goals(): void
    {
        $user = AuthService::user();
        $goal = $user === null ? null : GoalRepository::make()->latest((int) $user['id']);
        View::render('goals.php', [
            'title' => 'Goals',
            'currentNav' => 'goals',
            'goal' => $goal,
        ]);
    }

}
