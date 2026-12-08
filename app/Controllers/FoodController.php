<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\FoodRepository;

final class FoodController
{
    public function index(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $foods = FoodRepository::make();
        View::render('admin/foods.php', [
            'title' => 'Foods',
            'currentNav' => 'admin',
            'query' => $query,
            'foods' => $foods->search($query),
        ]);
    }

    public function create(): void
    {
        $this->renderForm($this->blank(), [], null);
    }

    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $foods = FoodRepository::make();
        $food = $foods->find($id);
        if ($food === null) {
            Session::flash('error', 'That food was not found.');
            redirect('/admin/foods');
        }

        $this->renderForm($this->fromRow($food, $foods->allergenIdsFor($id)), [], $id);
    }

    public function save(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $foods = FoodRepository::make();
        $knownCategories = array_map(static fn (array $row): int => $row['id'], $foods->categories());
        $knownAllergens = array_map(static fn (array $row): int => $row['id'], $foods->allergens());

        $validator = new Validator($_POST);
        $validator
            ->required('name', 'Name')
            ->maxLength('name', 120)
            ->maxLength('description', 2000)
            ->required('category_id', 'Category')
            ->enum('category_id', array_map('strval', $knownCategories))
            ->required('portion_label', 'Portion')
            ->maxLength('portion_label', 60)
            ->required('calories', 'Calories')
            ->range('calories', 0, 5000)
            ->required('protein_g', 'Protein')
            ->range('protein_g', 0, 500)
            ->required('carbs_g', 'Carbs')
            ->range('carbs_g', 0, 500)
            ->required('fat_g', 'Fat')
            ->range('fat_g', 0, 500)
            ->required('base_price', 'Price')
            ->range('base_price', 0, 100000);

        $grams = $validator->value('portion_grams');
        if ($grams !== '') {
            $validator->range('portion_grams', 1, 2000);
        }

        $allergenIds = [];
        $raw = $_POST['allergens'] ?? [];
        if (is_array($raw)) {
            foreach ($raw as $value) {
                $allergenId = (int) $value;
                if (in_array($allergenId, $knownAllergens, true)) {
                    $allergenIds[] = $allergenId;
                }
            }
        }
        $allergenIds = array_values(array_unique($allergenIds));

        $old = [
            'name' => $validator->value('name'),
            'category_id' => $validator->value('category_id'),
            'description' => $validator->value('description'),
            'portion_label' => $validator->value('portion_label'),
            'portion_grams' => $grams,
            'calories' => $validator->value('calories'),
            'protein_g' => $validator->value('protein_g'),
            'carbs_g' => $validator->value('carbs_g'),
            'fat_g' => $validator->value('fat_g'),
            'base_price' => $validator->value('base_price'),
            'is_active' => isset($_POST['is_active']) ? '1' : '0',
            'allergens' => array_map('strval', $allergenIds),
        ];

        if ($validator->fails()) {
            $this->renderForm($old, $validator->errors(), $id > 0 ? $id : null);
            return;
        }

        $data = [
            'category_id' => (int) $old['category_id'],
            'name' => $old['name'],
            'description' => $old['description'] === '' ? null : $old['description'],
            'portion_label' => $old['portion_label'],
            'portion_grams' => $grams === '' ? null : (int) $grams,
            'calories' => (int) $old['calories'],
            'protein_g' => $old['protein_g'],
            'carbs_g' => $old['carbs_g'],
            'fat_g' => $old['fat_g'],
            'base_price' => $old['base_price'],
            'is_active' => $old['is_active'] === '1' ? 1 : 0,
        ];

        if ($id > 0) {
            if ($foods->find($id) === null) {
                Session::flash('error', 'That food was not found.');
                redirect('/admin/foods');
            }
            $foods->update($id, $data, $allergenIds);
            Session::flash('success', 'Food updated.');
        } else {
            $foods->create($data, $allergenIds);
            Session::flash('success', 'Food added.');
        }

        redirect('/admin/foods');
    }

    /** @return array<string, mixed> */
    private function blank(): array
    {
        return [
            'name' => '',
            'category_id' => '',
            'description' => '',
            'portion_label' => '',
            'portion_grams' => '',
            'calories' => '',
            'protein_g' => '',
            'carbs_g' => '',
            'fat_g' => '',
            'base_price' => '0',
            'is_active' => '1',
            'allergens' => [],
        ];
    }

    /**
     * @param array<string, mixed> $food
     * @param list<int> $allergenIds
     * @return array<string, mixed>
     */
    private function fromRow(array $food, array $allergenIds): array
    {
        return [
            'name' => (string) $food['name'],
            'category_id' => (string) $food['category_id'],
            'description' => (string) ($food['description'] ?? ''),
            'portion_label' => (string) $food['portion_label'],
            'portion_grams' => $food['portion_grams'] === null ? '' : (string) $food['portion_grams'],
            'calories' => (string) $food['calories'],
            'protein_g' => (string) $food['protein_g'],
            'carbs_g' => (string) $food['carbs_g'],
            'fat_g' => (string) $food['fat_g'],
            'base_price' => (string) $food['base_price'],
            'is_active' => (string) $food['is_active'],
            'allergens' => array_map('strval', $allergenIds),
        ];
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function renderForm(array $old, array $errors, ?int $id): void
    {
        $foods = FoodRepository::make();
        View::render('admin/food-form.php', [
            'title' => $id === null ? 'Add food' : 'Edit food',
            'currentNav' => 'admin',
            'old' => $old,
            'errors' => $errors,
            'foodId' => $id,
            'categories' => $foods->categories(),
            'allergens' => $foods->allergens(),
        ]);
    }
}
