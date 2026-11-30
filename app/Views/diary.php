<?php

declare(strict_types=1);

$date = (string) ($date ?? date('Y-m-d'));
$prevDate = (string) ($prevDate ?? $date);
$nextDate = (string) ($nextDate ?? $date);
$meals = $meals ?? [];
$totals = $totals ?? ['calories' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0, 'price_paid' => 0];
$menuItems = $menuItems ?? [];
$menuPublished = (bool) ($menuPublished ?? false);
$goal = is_array($goal ?? null) ? $goal : null;
$remaining = is_array($remaining ?? null) ? $remaining : null;
$servings = $servings ?? ['1.00'];

$labels = [
    'breakfast' => 'Breakfast',
    'lunch' => 'Lunch',
    'dinner' => 'Dinner',
    'snack' => 'Snack',
];
$money = static function (mixed $price): string {
    $formatted = number_format((float) $price, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.') . ' som';
};
$number = static function (mixed $value): string {
    $formatted = number_format((float) $value, 1, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
$portionLabel = static function (mixed $value): string {
    $formatted = number_format((float) $value, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Diary</p>
        <h1 class="page-title"><?= e((new DateTimeImmutable($date))->format('D, j M')) ?></h1>
        <p class="lead">Add a dish from the published menu. The line keeps the name, calories, macros, and price from the moment you add it.</p>
        <div class="date-nav">
            <a class="btn btn--ghost" href="<?= e(url('/diary?date=' . $prevDate)) ?>">Previous</a>
            <form class="date-nav__form" action="<?= e(url('/diary')) ?>" method="get">
                <label class="form__label" for="diary-date">Date</label>
                <input class="form__input" id="diary-date" name="date" type="date" value="<?= e($date) ?>">
                <button class="btn btn--primary" type="submit">Open</button>
            </form>
            <a class="btn btn--ghost" href="<?= e(url('/diary?date=' . $nextDate)) ?>">Next</a>
        </div>
    </div>
</section>

<section class="totals-bar" id="diary-totals" aria-label="Daily totals">
    <article class="macro macro--feature">
        <span class="macro__label">Eaten</span>
        <span class="macro__value" id="diary-eaten"><?= e($number($totals['calories'])) ?> kcal</span>
        <p class="macro__meta" id="diary-eaten-meta"><?= $remaining === null ? 'No calorie target yet.' : e($number($remaining['calories'])) . ' kcal still open' ?></p>
    </article>
    <article class="macro">
        <span class="macro__label">Protein</span>
        <span class="macro__value" id="diary-protein"><?= e($number($totals['protein_g'])) ?> g</span>
        <p class="macro__meta" id="diary-protein-meta"><?= $remaining === null ? '' : e($number($remaining['protein_g'])) . ' g still open' ?></p>
    </article>
    <article class="macro">
        <span class="macro__label">Carbs</span>
        <span class="macro__value" id="diary-carbs"><?= e($number($totals['carbs_g'])) ?> g</span>
        <p class="macro__meta" id="diary-carbs-meta"><?= $remaining === null ? '' : e($number($remaining['carbs_g'])) . ' g still open' ?></p>
    </article>
    <article class="macro">
        <span class="macro__label">Fat</span>
        <span class="macro__value" id="diary-fat"><?= e($number($totals['fat_g'])) ?> g</span>
        <p class="macro__meta" id="diary-fat-meta"><?= $remaining === null ? '' : e($number($remaining['fat_g'])) . ' g still open' ?></p>
    </article>
    <article class="macro">
        <span class="macro__label">Spent</span>
        <span class="macro__value" id="diary-spent"><?= e($money($totals['price_paid'])) ?></span>
    </article>
</section>

<?php foreach ($labels as $meal => $label): ?>
    <section class="card meal-block" id="meal-<?= e($meal) ?>" data-meal="<?= e($meal) ?>" data-meal-label="<?= e($label) ?>">
        <div class="meal-block__head">
            <h2 class="card__title"><?= e($label) ?></h2>
            <button class="btn btn--primary btn--small" type="button" data-add-meal="<?= e($meal) ?>" data-meal-label="<?= e($label) ?>">Add food</button>
        </div>
        <p class="card__text meal-empty"<?= ($meals[$meal] ?? []) === [] ? '' : ' hidden' ?>>Nothing logged for <?= e(strtolower($label)) ?>.</p>
        <div class="meal-lines">
        <?php foreach ($meals[$meal] ?? [] as $item): ?>
            <article class="diary-line">
                <div>
                    <h3 class="diary-line__name"><?= e((string) $item['food_name']) ?></h3>
                    <?php $portionCount = (float) $item['servings']; ?>
                    <p class="card__text"><?= e($portionLabel($item['servings'])) ?> <?= $portionCount === 1.0 ? 'portion' : 'portions' ?> · <?= e($number($item['calories'])) ?> kcal · <?= e($money($item['price_paid'])) ?></p>
                </div>
                <div class="diary-line__actions">
                <form class="diary-line__edit" action="<?= e(url('/diary/update')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="date" value="<?= e($date) ?>">
                    <input type="hidden" name="item_id" value="<?= e((string) $item['id']) ?>">
                    <label class="form__label" for="servings-<?= e((string) $item['id']) ?>">Portion</label>
                    <select class="form__select" id="servings-<?= e((string) $item['id']) ?>" name="servings">
                        <?php
                        $current = number_format((float) $item['servings'], 2, '.', '');
                        $options = in_array($current, $servings, true) ? $servings : array_merge($servings, [$current]);
                        ?>
                        <?php foreach ($options as $option): ?>
                            <option value="<?= e($option) ?>"<?= $option === $current ? ' selected' : '' ?>><?= e(rtrim(rtrim($option, '0'), '.')) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn--ghost btn--small" type="submit">Update</button>
                </form>
                <form class="diary-line__delete" action="<?= e(url('/diary/delete')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="date" value="<?= e($date) ?>">
                    <input type="hidden" name="item_id" value="<?= e((string) $item['id']) ?>">
                    <button class="btn btn--ghost btn--small" type="submit">Delete</button>
                </form>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<dialog class="add-dialog" id="add-food">
    <form action="<?= e(url('/diary/add')) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <input type="hidden" name="meal_type" value="breakfast">
        <h2 class="card__title" id="add-food-title">Add food</h2>
        <p class="form__error add-dialog__error" hidden></p>
        <?php if (!$menuPublished || $menuItems === []): ?>
            <p class="card__text">Nothing is published for this date, so there is no dish to add.</p>
        <?php else: ?>
            <div class="form__field">
                <label class="form__label" for="food_id">Dish</label>
                <select class="form__select" id="food_id" name="food_id" required>
                    <?php foreach ($menuItems as $item): ?>
                        <?php $warning = $item['warning'] ?? []; ?>
                        <option value="<?= e((string) $item['id']) ?>">
                            <?= e((string) $item['name']) ?> · <?= e((string) $item['calories']) ?> kcal<?= $warning !== [] ? ' · Contains ' . e(implode(', ', $warning)) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__field">
                <label class="form__label" for="add-servings">Portion</label>
                <select class="form__select" id="add-servings" name="servings">
                    <?php foreach ($servings as $option): ?>
                        <option value="<?= e($option) ?>"<?= $option === '1.00' ? ' selected' : '' ?>><?= e(rtrim(rtrim($option, '0'), '.')) ?> × menu portion</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="btn-row">
                <button class="btn btn--primary" type="submit">Add to meal</button>
                <button class="btn btn--ghost" type="button" data-close-dialog>Cancel</button>
            </div>
        <?php endif; ?>
        <?php if (!$menuPublished || $menuItems === []): ?>
            <button class="btn btn--ghost" type="button" data-close-dialog>Close</button>
        <?php endif; ?>
    </form>
</dialog>
<script>
window.diaryApi = <?= json_encode([
    'csrf' => \App\Core\Csrf::token(),
    'createUrl' => url('/api/diary/items'),
    'updateUrl' => url('/api/diary/items/update'),
    'deleteUrl' => url('/api/diary/items/delete'),
    'date' => $date,
    'servings' => array_values($servings),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(url('/assets/js/diary.js')) ?>"></script>
