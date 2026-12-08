<?php

declare(strict_types=1);

use App\Repositories\FoodRepository;

$old = $old ?? [];
$errors = $errors ?? [];
$categories = $categories ?? [];
$allergens = $allergens ?? [];
$foodId = $foodId ?? null;
$selected = array_map('strval', is_array($old['allergens'] ?? null) ? $old['allergens'] : []);
$action = $foodId === null ? 'Add food' : 'Edit food';
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Staff</p>
        <h1 class="page-title"><?= e($action) ?></h1>
        <p class="lead">The catalog uses one default photo. Uploading a picture is not part of this screen.</p>
    </div>
    <img class="food-default" src="<?= e(url('/' . FoodRepository::DEFAULT_IMAGE)) ?>" alt="Default food photo" width="160" height="160">
</section>

<form class="card card--feature" action="<?= e(url('/admin/foods/save')) ?>" method="post">
    <?= csrf_field() ?>
    <?php if ($foodId !== null): ?>
        <input type="hidden" name="id" value="<?= e((string) $foodId) ?>">
    <?php endif; ?>
    <div class="form">
        <div class="form__field">
            <label class="form__label" for="name">Name</label>
            <input class="form__input" id="name" name="name" maxlength="120" required value="<?= e((string) ($old['name'] ?? '')) ?>">
            <?php if (!empty($errors['name'])): ?><p class="form__error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="form__row">
            <div class="form__field">
                <label class="form__label" for="category_id">Category</label>
                <select class="form__input" id="category_id" name="category_id" required>
                    <option value="">Choose</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category['id']) ?>"<?= (string) ($old['category_id'] ?? '') === (string) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['category_id'])): ?><p class="form__error"><?= e($errors['category_id']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="portion_label">Portion</label>
                <input class="form__input" id="portion_label" name="portion_label" maxlength="60" required value="<?= e((string) ($old['portion_label'] ?? '')) ?>" placeholder="1 bowl">
                <?php if (!empty($errors['portion_label'])): ?><p class="form__error"><?= e($errors['portion_label']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="portion_grams">Grams</label>
                <input class="form__input" id="portion_grams" name="portion_grams" type="number" min="1" max="2000" step="1" value="<?= e((string) ($old['portion_grams'] ?? '')) ?>">
                <?php if (!empty($errors['portion_grams'])): ?><p class="form__error"><?= e($errors['portion_grams']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="form__field">
            <label class="form__label" for="description">Description</label>
            <textarea class="form__textarea" id="description" name="description" maxlength="2000" rows="3"><?= e((string) ($old['description'] ?? '')) ?></textarea>
        </div>
        <div class="form__row">
            <div class="form__field">
                <label class="form__label" for="calories">Calories</label>
                <input class="form__input" id="calories" name="calories" type="number" min="0" max="5000" step="1" required value="<?= e((string) ($old['calories'] ?? '')) ?>">
                <?php if (!empty($errors['calories'])): ?><p class="form__error"><?= e($errors['calories']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="protein_g">Protein (g)</label>
                <input class="form__input" id="protein_g" name="protein_g" type="number" min="0" max="500" step="0.1" required value="<?= e((string) ($old['protein_g'] ?? '')) ?>">
                <?php if (!empty($errors['protein_g'])): ?><p class="form__error"><?= e($errors['protein_g']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="carbs_g">Carbs (g)</label>
                <input class="form__input" id="carbs_g" name="carbs_g" type="number" min="0" max="500" step="0.1" required value="<?= e((string) ($old['carbs_g'] ?? '')) ?>">
                <?php if (!empty($errors['carbs_g'])): ?><p class="form__error"><?= e($errors['carbs_g']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="fat_g">Fat (g)</label>
                <input class="form__input" id="fat_g" name="fat_g" type="number" min="0" max="500" step="0.1" required value="<?= e((string) ($old['fat_g'] ?? '')) ?>">
                <?php if (!empty($errors['fat_g'])): ?><p class="form__error"><?= e($errors['fat_g']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="base_price">Price (som)</label>
                <input class="form__input" id="base_price" name="base_price" type="number" min="0" max="100000" step="1" required value="<?= e((string) ($old['base_price'] ?? '0')) ?>">
                <?php if (!empty($errors['base_price'])): ?><p class="form__error"><?= e($errors['base_price']) ?></p><?php endif; ?>
            </div>
        </div>
        <fieldset class="form__field">
            <legend class="form__label">Allergens</legend>
            <div class="choice-grid">
                <?php foreach ($allergens as $allergen): ?>
                    <label class="choice">
                        <input type="checkbox" name="allergens[]" value="<?= e((string) $allergen['id']) ?>"<?= in_array((string) $allergen['id'], $selected, true) ? ' checked' : '' ?>>
                        <?= e($allergen['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="choice">
            <input type="checkbox" name="is_active" value="1"<?= (string) ($old['is_active'] ?? '1') === '1' ? ' checked' : '' ?>>
            Show on the menu
        </label>
        <div class="btn-row">
            <button class="btn btn--primary" type="submit"><?= e($action) ?></button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/foods')) ?>">Back to list</a>
        </div>
    </div>
</form>
