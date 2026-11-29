<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Repositories\MenuRepository;
use App\Services\MenuService;

final class MenuController
{
    public function edit(): void
    {
        $date = MenuService::normalizeDate((string) ($_GET['date'] ?? '')) ?? date('Y-m-d');
        $this->render($date, [], $this->storedSelection($date));
    }

    public function save(): void
    {
        $date = MenuService::normalizeDate((string) ($_POST['date'] ?? '')) ?? '';
        $publish = (string) ($_POST['action'] ?? '') === 'publish';
        $selection = $this->postedSelection();
        $items = [];
        foreach ($selection as $foodId => $price) {
            $items[] = ['food_id' => $foodId, 'price' => $price];
        }

        $result = MenuService::make()->save($date, $items, $publish);
        if (!$result['ok']) {
            $this->render($date === '' ? date('Y-m-d') : $date, $result['errors'], $selection);
            return;
        }

        Session::flash('success', $publish ? 'The menu is published.' : 'Draft saved. Students see it after you publish.');
        redirect('/admin/menu?date=' . $date);
    }

    public function copy(): void
    {
        $date = MenuService::normalizeDate((string) ($_POST['date'] ?? '')) ?? date('Y-m-d');
        $result = MenuService::make()->copyYesterday($date);
        if (!$result['ok']) {
            Session::flash('error', $result['error']);
            redirect('/admin/menu?date=' . $date);
        }

        $message = $result['published']
            ? 'Yesterday’s dishes were copied onto this published day.'
            : 'Yesterday’s dishes were copied. Publish the day when it is ready.';
        Session::flash('success', $message);
        redirect('/admin/menu?date=' . $date);
    }

    /**
     * @param array<string, string> $errors
     * @param array<int, string> $selection food id => day price
     */
    private function render(string $date, array $errors, array $selection): void
    {
        $menus = MenuRepository::make();
        $menu = $date === '' ? null : $menus->findByDate($date);
        $foods = $menus->catalog();
        foreach ($foods as $i => $food) {
            $id = (int) $food['id'];
            $foods[$i]['checked'] = array_key_exists($id, $selection);
            $foods[$i]['day_price'] = $selection[$id] ?? (string) $food['base_price'];
        }

        View::render('admin/menu.php', [
            'title' => 'Day menu',
            'currentNav' => 'day-menu',
            'date' => $date,
            'published' => $menu !== null && (int) $menu['is_published'] === 1,
            'foods' => $foods,
            'errors' => $errors,
        ]);
    }

    /** @return array<int, string> */
    private function storedSelection(string $date): array
    {
        $menus = MenuRepository::make();
        $menu = $menus->findByDate($date);
        if ($menu === null) {
            return [];
        }

        $selection = [];
        foreach ($menus->items((int) $menu['id']) as $row) {
            $selection[(int) $row['id']] = (string) $row['price'];
        }

        return $selection;
    }

    /** @return array<int, string> */
    private function postedSelection(): array
    {
        $raw = $_POST['foods'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $prices = $_POST['price'] ?? [];
        if (!is_array($prices)) {
            $prices = [];
        }

        $selection = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id <= 0 || array_key_exists($id, $selection)) {
                continue;
            }
            $price = $prices[$id] ?? $prices[(string) $id] ?? '';
            $selection[$id] = is_scalar($price) ? trim((string) $price) : '';
        }

        return $selection;
    }
}
