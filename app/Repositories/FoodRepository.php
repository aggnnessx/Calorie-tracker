<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class FoodRepository
{
    public const DEFAULT_IMAGE = 'assets/img/food-default.svg';

    /** Use the stored picture when the file is there, otherwise the shared placeholder. */
    public static function imageSrc(?string $path): string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
        if ($path !== '' && is_file(ROOT_PATH . '/public/' . $path)) {
            return $path;
        }

        return self::DEFAULT_IMAGE;
    }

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

    /** @return list<array<string, mixed>> */
    public function search(string $query): array
    {
        $sql = 'SELECT f.id, f.name, f.portion_label, f.calories, f.protein_g, f.is_active, f.image_path,
                       c.name AS category_name
                FROM food_items f
                JOIN food_categories c ON c.id = f.category_id';
        $params = [];
        if ($query !== '') {
            $sql .= " WHERE f.name LIKE :q_name ESCAPE '\\\\' OR f.description LIKE :q_desc ESCAPE '\\\\'";
            $like = '%' . self::likeLiteral($query) . '%';
            $params['q_name'] = $like;
            $params['q_desc'] = $like;
        }
        $sql .= ' ORDER BY f.name LIMIT 100';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** Treat % and _ as letters so a search for them is not "match everything". */
    public static function likeLiteral(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, category_id, name, description, image_path, portion_label, portion_grams,
                    calories, protein_g, carbs_g, fat_g, is_active
             FROM food_items
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** @return list<int> */
    public function allergenIdsFor(int $foodId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT allergen_id FROM food_allergens WHERE food_item_id = :id ORDER BY allergen_id'
        );
        $stmt->execute(['id' => $foodId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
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

    /** @return list<array{id: int, name: string}> */
    public function allergens(): array
    {
        $rows = $this->pdo->query('SELECT id, name FROM allergens ORDER BY name')->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
        ], $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $allergenIds
     */
    public function create(array $data, array $allergenIds): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO food_items
                (category_id, name, description, image_path, portion_label, portion_grams,
                 calories, protein_g, carbs_g, fat_g, is_active)
             VALUES
                (:category_id, :name, :description, :image_path, :portion_label, :portion_grams,
                 :calories, :protein_g, :carbs_g, :fat_g, :is_active)'
        );
        $data['image_path'] = self::DEFAULT_IMAGE;
        $stmt->execute($data);
        $id = (int) $this->pdo->lastInsertId();
        $this->replaceAllergens($id, $allergenIds);
        $this->replaceMealSlots($id, (int) $data['category_id']);

        return $id;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $allergenIds
     */
    public function update(int $id, array $data, array $allergenIds): void
    {
        $data['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE food_items
             SET category_id = :category_id, name = :name, description = :description,
                 portion_label = :portion_label, portion_grams = :portion_grams,
                 calories = :calories, protein_g = :protein_g, carbs_g = :carbs_g, fat_g = :fat_g,
                 is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute($data);
        $this->replaceAllergens($id, $allergenIds);
        $this->replaceMealSlots($id, (int) $data['category_id']);
    }

    /** @param list<int> $allergenIds */
    private function replaceAllergens(int $foodId, array $allergenIds): void
    {
        $this->pdo->prepare('DELETE FROM food_allergens WHERE food_item_id = :id')->execute(['id' => $foodId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO food_allergens (food_item_id, allergen_id) VALUES (:food_id, :allergen_id)'
        );
        foreach ($allergenIds as $allergenId) {
            $insert->execute(['food_id' => $foodId, 'allergen_id' => $allergenId]);
        }
    }

    /** Slots follow the category. A category change replaces the previous slots. */
    private function replaceMealSlots(int $foodId, int $categoryId): void
    {
        $stmt = $this->pdo->prepare('SELECT name FROM food_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $categoryId]);
        $name = (string) $stmt->fetchColumn();
        $map = require ROOT_PATH . '/config/meals.php';
        $meals = is_array($map[$name] ?? null) ? $map[$name] : [];

        $this->pdo->prepare('DELETE FROM food_meal_slots WHERE food_item_id = :id')->execute(['id' => $foodId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO food_meal_slots (food_item_id, meal_type) VALUES (:food_id, :meal_type)'
        );
        foreach ($meals as $meal) {
            $insert->execute(['food_id' => $foodId, 'meal_type' => $meal]);
        }
    }
}
