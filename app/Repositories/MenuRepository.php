<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MenuRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function make(): self
    {
        try {
            $pdo = Database::get();
        } catch (\RuntimeException) {
            $pdo = Database::connect(require ROOT_PATH . '/config/database.php');
        }

        return new self($pdo);
    }

    /** @return array<string, mixed>|null */
    public function food(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT f.id, f.name, f.description, f.image_path, f.portion_label, f.portion_grams,
                    f.calories, f.protein_g, f.carbs_g, f.fat_g, f.category_id, f.is_active,
                    c.name AS category_name
             FROM food_items f
             JOIN food_categories c ON c.id = f.category_id
             WHERE f.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $rows = $this->attachAllergens([$row]);

        return $rows[0];
    }

    /** @return array<string, mixed>|null */
    public function activeFood(int $id): ?array
    {
        $food = $this->food($id);
        if ($food === null || (int) ($food['is_active'] ?? 0) !== 1) {
            return null;
        }

        return $food;
    }

    /** @return list<array{id: int, name: string}> */
    public function categories(): array
    {
        $rows = $this->pdo->query('SELECT id, name FROM food_categories ORDER BY sort_order, name')->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
        ], $rows);
    }

    /**
     * Active cafeteria dishes, optionally limited to one category.
     *
     * @return list<array<string, mixed>>
     */
    public function catalog(?int $categoryId = null): array
    {
        $sql = 'SELECT f.id, f.name, f.description, f.image_path, f.portion_label, f.portion_grams,
                       f.calories, f.protein_g, f.carbs_g, f.fat_g, f.category_id, f.is_active,
                       c.name AS category_name
                FROM food_items f
                JOIN food_categories c ON c.id = f.category_id
                WHERE f.is_active = 1';
        $params = [];
        if ($categoryId !== null) {
            $sql .= ' AND f.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        $sql .= ' ORDER BY c.sort_order, c.name, f.name';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $this->attachAllergens($stmt->fetchAll());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function attachAllergens(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['id']] = (int) $row['id'];
        }
        $placeholders = [];
        $params = [];
        $index = 0;
        foreach ($ids as $id) {
            $key = 'food' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
            $index++;
        }

        $stmt = $this->pdo->prepare(
            'SELECT fa.food_item_id, a.id, a.name
             FROM food_allergens fa
             JOIN allergens a ON a.id = fa.allergen_id
             WHERE fa.food_item_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY a.name'
        );
        $stmt->execute($params);
        $byFood = [];
        foreach ($stmt->fetchAll() as $allergen) {
            $foodId = (int) $allergen['food_item_id'];
            $byFood[$foodId][] = [
                'id' => (int) $allergen['id'],
                'name' => (string) $allergen['name'],
            ];
        }

        foreach ($rows as $i => $row) {
            $rows[$i]['id'] = (int) $row['id'];
            $rows[$i]['allergens'] = $byFood[(int) $row['id']] ?? [];
        }

        return $rows;
    }
}
