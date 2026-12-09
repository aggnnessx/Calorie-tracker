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
     * Active cafeteria dishes. Unsafe items stay in the list with a warning
     * unless $hideUnsafe is set.
     *
     * @return array{items: list<array<string, mixed>>}
     */
    public function studentMenu(?int $userId, ?int $categoryId, bool $hideUnsafe, ?string $meal = null): array
    {
        $userAllergens = $userId === null ? [] : $this->profiles->allergenIds($userId);
        $items = [];
        foreach ($this->menus->catalog($categoryId, $meal) as $row) {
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

        return ['items' => $items];
    }
}
