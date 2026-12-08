<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MenuRepository;
use App\Repositories\ProfileRepository;
use DateTimeImmutable;

final class MenuService
{
    public function __construct(
        private MenuRepository $menus,
        private ProfileRepository $profiles
    ) {
    }

    public static function make(): self
    {
        return new self(MenuRepository::make(), ProfileRepository::make());
    }

    public static function normalizeDate(string $value): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            !$date instanceof DateTimeImmutable
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $value;
    }

    /**
     * Published dishes for a date. Unsafe items stay in the list with a warning
     * unless $hideUnsafe is set.
     *
     * @return array{date: string, published: bool, items: list<array<string, mixed>>}
     */
    public function studentMenu(string $date, ?int $userId, ?int $categoryId, bool $hideUnsafe): array
    {
        $menu = $this->menus->findByDate($date);
        if ($menu === null || (int) $menu['is_published'] !== 1) {
            return ['date' => $date, 'published' => false, 'items' => []];
        }

        $userAllergens = $userId === null ? [] : $this->profiles->allergenIds($userId);
        $items = [];
        foreach ($this->menus->items((int) $menu['id'], $categoryId, true) as $row) {
            $hits = [];
            foreach ($row['allergens'] as $allergen) {
                if (in_array($allergen['id'], $userAllergens, true)) {
                    $hits[] = $allergen['name'];
                }
            }
            if ($hits !== [] && $hideUnsafe) {
                continue;
            }
            $row['warning'] = $hits;
            $items[] = $row;
        }

        return ['date' => $date, 'published' => true, 'items' => $items];
    }

    /**
     * @param list<array{food_id: int, price: string|float|int}> $items
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function save(string $date, array $items, bool $publish): array
    {
        if (self::normalizeDate($date) === null) {
            return ['ok' => false, 'errors' => ['date' => 'Pick a real date.']];
        }

        $catalog = [];
        foreach ($this->menus->catalog() as $food) {
            $catalog[$food['id']] = $food;
        }

        $clean = [];
        $errors = [];
        foreach ($items as $item) {
            $foodId = (int) $item['food_id'];
            if (!isset($catalog[$foodId]) || isset($clean[$foodId])) {
                continue;
            }
            $raw = trim((string) $item['price']);
            if ($raw === '') {
                $raw = (string) $catalog[$foodId]['base_price'];
            }
            if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100000) {
                $errors['price'] = 'Each day price must be between 0 and 100000.';
                continue;
            }
            $clean[$foodId] = ['food_id' => $foodId, 'price' => round((float) $raw, 2)];
        }

        if ($publish && $clean === []) {
            $errors['foods'] = 'Tick at least one food before publishing.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $this->menus->save($date, array_values($clean), $publish);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Copy the previous calendar day's dishes and prices onto $date.
     * The target stays published only if it was already published.
     *
     * @return array{ok: bool, published: bool, error: string}
     */
    public function copyYesterday(string $date): array
    {
        if (self::normalizeDate($date) === null) {
            return ['ok' => false, 'published' => false, 'error' => 'Pick a real date.'];
        }

        $yesterday = (new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
        $source = $this->menus->findByDate($yesterday);
        if ($source === null) {
            return ['ok' => false, 'published' => false, 'error' => 'Yesterday has no menu to copy.'];
        }

        $target = $this->menus->findByDate($date);
        $published = $target !== null && (int) $target['is_published'] === 1;
        $items = [];
        foreach ($this->menus->items((int) $source['id']) as $row) {
            if ((int) $row['is_available'] !== 1) {
                continue;
            }
            $items[] = ['food_id' => (int) $row['id'], 'price' => (string) $row['price']];
        }

        $saved = $this->save($date, $items, $published);
        if (!$saved['ok']) {
            return ['ok' => false, 'published' => $published, 'error' => 'Yesterday’s menu could not be copied.'];
        }

        return ['ok' => true, 'published' => $published, 'error' => ''];
    }
}
