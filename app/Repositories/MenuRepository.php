<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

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
                    f.calories, f.protein_g, f.carbs_g, f.fat_g, f.base_price, f.category_id,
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
    public function publishedFood(string $date, int $foodId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dmi.price
             FROM daily_menu_items dmi
             JOIN daily_menus m ON m.id = dmi.menu_id
             WHERE m.menu_date = :menu_date
               AND m.is_published = 1
               AND dmi.is_available = 1
               AND dmi.food_item_id = :food_id
             LIMIT 1'
        );
        $stmt->execute(['menu_date' => $date, 'food_id' => $foodId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByDate(string $date): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, menu_date, is_published FROM daily_menus WHERE menu_date = :menu_date LIMIT 1'
        );
        $stmt->execute(['menu_date' => $date]);
        $row = $stmt->fetch();

        return $row ?: null;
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
     * Active foods for the builder, with the allergens on each dish.
     *
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        $rows = $this->pdo->query(
            'SELECT f.id, f.name, f.portion_label, f.calories, f.protein_g, f.carbs_g, f.fat_g,
                    f.base_price, f.category_id, c.name AS category_name
             FROM food_items f
             JOIN food_categories c ON c.id = f.category_id
             WHERE f.is_active = 1
             ORDER BY c.sort_order, c.name, f.name'
        )->fetchAll();

        return $this->attachAllergens($rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(int $menuId, ?int $categoryId = null, bool $publishedOnly = false): array
    {
        $sql = 'SELECT dmi.id AS menu_item_id, dmi.price, dmi.is_available,
                       f.id, f.name, f.description, f.image_path, f.portion_label, f.portion_grams,
                       f.calories, f.protein_g, f.carbs_g, f.fat_g, f.category_id,
                       c.name AS category_name, m.is_published, m.menu_date
                FROM daily_menu_items dmi
                JOIN daily_menus m ON m.id = dmi.menu_id
                JOIN food_items f ON f.id = dmi.food_item_id
                JOIN food_categories c ON c.id = f.category_id
                WHERE dmi.menu_id = :menu_id';
        $params = ['menu_id' => $menuId];
        if ($publishedOnly) {
            $sql .= ' AND m.is_published = 1 AND dmi.is_available = 1';
        }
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
     * @param list<array{food_id: int, price: float}> $items
     */
    public function save(string $date, array $items, bool $publish): int
    {
        $this->pdo->beginTransaction();
        try {
            $menuId = $this->ensure($date);
            $this->pdo->prepare('DELETE FROM daily_menu_items WHERE menu_id = :menu_id')
                ->execute(['menu_id' => $menuId]);
            $insert = $this->pdo->prepare(
                'INSERT INTO daily_menu_items (menu_id, food_item_id, price, is_available)
                 VALUES (:menu_id, :food_item_id, :price, 1)'
            );
            foreach ($items as $item) {
                $insert->execute([
                    'menu_id' => $menuId,
                    'food_item_id' => $item['food_id'],
                    'price' => $item['price'],
                ]);
            }
            $this->pdo->prepare('UPDATE daily_menus SET is_published = :published WHERE id = :id')
                ->execute(['published' => $publish ? 1 : 0, 'id' => $menuId]);
            $this->pdo->commit();

            return $menuId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function ensure(string $date): int
    {
        $existing = $this->findByDate($date);
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO daily_menus (menu_date, is_published) VALUES (:menu_date, 0)'
        );
        $stmt->execute(['menu_date' => $date]);

        return (int) $this->pdo->lastInsertId();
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
