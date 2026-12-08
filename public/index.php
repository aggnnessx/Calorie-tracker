<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $requestPath;
    if ($requestPath !== '/' && is_file($file)) {
        return false;
    }
}

require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\DiaryApiController;
use App\Controllers\DiaryController;
use App\Controllers\FoodController;
use App\Controllers\MenuController;
use App\Controllers\PageController;
use App\Controllers\PlannerController;
use App\Controllers\ProfileController;
use App\Controllers\StatsController;
use App\Controllers\WeightController;
use App\Core\Router;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\OnboardingMiddleware;

$router = new Router();
$pages = new PageController();
$auth = new AuthController();
$dashboard = new DashboardController();

$profile = new ProfileController();
$foods = new FoodController();
$dayMenu = new MenuController();
$diary = new DiaryController();
$diaryApi = new DiaryApiController();
$planner = new PlannerController();
$weight = new WeightController();
$stats = new StatsController();

$router->get('/', [$pages, 'home']);
$router->get('/food', [$pages, 'food']);
$router->get('/diary', OnboardingMiddleware::wrap([$diary, 'show']));
$router->post('/diary/add', OnboardingMiddleware::wrap([$diary, 'add']));
$router->post('/diary/update', OnboardingMiddleware::wrap([$diary, 'update']));
$router->post('/diary/delete', OnboardingMiddleware::wrap([$diary, 'delete']));
$router->post('/api/diary/items', OnboardingMiddleware::wrap([$diaryApi, 'create']));
$router->post('/api/diary/items/update', OnboardingMiddleware::wrap([$diaryApi, 'update']));
$router->post('/api/diary/items/delete', OnboardingMiddleware::wrap([$diaryApi, 'delete']));
$router->get('/planner', OnboardingMiddleware::wrap([$planner, 'show']));
$router->post('/api/planner/generate', OnboardingMiddleware::wrap([$planner, 'generate']));
$router->post('/api/planner/log', OnboardingMiddleware::wrap([$planner, 'log']));
$router->get('/goals', OnboardingMiddleware::wrap([$pages, 'goals']));
$router->get('/weight', OnboardingMiddleware::wrap([$weight, 'show']));
$router->post('/weight', OnboardingMiddleware::wrap([$weight, 'save']));
$router->get('/stats', OnboardingMiddleware::wrap([$stats, 'show']));
$router->get('/onboarding', AuthMiddleware::wrap([$profile, 'showOnboarding']));
$router->post('/onboarding', AuthMiddleware::wrap([$profile, 'saveOnboarding']));
$router->get('/onboarding/done', AuthMiddleware::wrap([$profile, 'done']));
$router->get('/profile', OnboardingMiddleware::wrap([$profile, 'showProfile']));
$router->post('/profile', OnboardingMiddleware::wrap([$profile, 'saveProfile']));

$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/register', [$auth, 'showRegister']);
$router->post('/register', [$auth, 'register']);
$router->post('/logout', [$auth, 'logout']);

$router->get('/dashboard', OnboardingMiddleware::wrap([$dashboard, 'show']));
$router->get('/admin', AdminMiddleware::wrap([$foods, 'index']));
$router->get('/admin/foods', AdminMiddleware::wrap([$foods, 'index']));
$router->get('/admin/foods/new', AdminMiddleware::wrap([$foods, 'create']));
$router->get('/admin/foods/edit', AdminMiddleware::wrap([$foods, 'edit']));
$router->post('/admin/foods/save', AdminMiddleware::wrap([$foods, 'save']));
$router->get('/admin/menu', AdminMiddleware::wrap([$dayMenu, 'edit']));
$router->post('/admin/menu/save', AdminMiddleware::wrap([$dayMenu, 'save']));
$router->post('/admin/menu/copy', AdminMiddleware::wrap([$dayMenu, 'copy']));

$router->dispatch();
