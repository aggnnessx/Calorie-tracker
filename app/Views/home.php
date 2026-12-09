<?php

declare(strict_types=1);

$goal = is_array($goal ?? null) ? $goal : null;
$eaten = is_array($eaten ?? null) ? $eaten : ['calories' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0];
$targets = [
    'Energy' => $goal === null ? null : (float) $goal['calories'],
    'Protein' => $goal === null ? null : (float) $goal['protein_g'],
    'Carbs' => $goal === null ? null : (float) $goal['carbs_g'],
    'Fat' => $goal === null ? null : (float) $goal['fat_g'],
];
$eatenByLabel = [
    'Energy' => (float) $eaten['calories'],
    'Protein' => (float) $eaten['protein_g'],
    'Carbs' => (float) $eaten['carbs_g'],
    'Fat' => (float) $eaten['fat_g'],
];
$units = ['Energy' => 'kcal', 'Protein' => 'g', 'Carbs' => 'g', 'Fat' => 'g'];
$amount = static function (float $value): string {
    $formatted = number_format($value, 1, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
$remaining = is_array($remaining ?? null) ? $remaining : null;
$leftByLabel = [
    'Energy' => $remaining === null ? null : (float) $remaining['calories'],
    'Protein' => $remaining === null ? null : (float) $remaining['protein_g'],
    'Carbs' => $remaining === null ? null : (float) $remaining['carbs_g'],
    'Fat' => $remaining === null ? null : (float) $remaining['fat_g'],
];
$kcalLeft = $leftByLabel['Energy'];
$proteinLeft = $leftByLabel['Protein'];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Campus cafeteria</p>
        <h1 class="page-title">Plan today’s meals</h1>
        <p class="lead">Pick any dish from the cafeteria catalog. Each card shows the calories and macros for one serving.</p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="#today-menu">See the menu</a>
            <a class="btn btn--ghost" href="#log-meal">Log what you ate</a>
        </div>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label">Still to eat today</span>
        <?php if ($goal === null): ?>
            <span class="macro__value">—</span>
            <p class="macro__meta">Finish your plan to see a target.</p>
        <?php else: ?>
            <span class="macro__value"><?= e($amount($kcalLeft)) ?> kcal</span>
            <p class="macro__meta"><?= e($amount($proteinLeft)) ?> g protein left<?php if ((float) $eaten['calories'] === 0.0): ?> · nothing logged yet<?php endif; ?></p>
        <?php endif; ?>
    </aside>
</section>

<section class="stack" aria-labelledby="summary-heading">
    <h2 id="summary-heading" class="card__title">Eaten / goal / remaining</h2>
    <div class="macros">
        <?php foreach ($targets as $label => $target): ?>
            <?php
            $had = $eatenByLabel[$label];
            $left = $leftByLabel[$label];
            $width = $target === null || $target <= 0 ? 0 : (int) min(100, round($had / $target * 100));
            ?>
            <article class="macro">
                <span class="macro__label"><?= e($label) ?></span>
                <span class="macro__value"><?= $target === null ? '—' : e($amount($had)) . ($units[$label] === 'g' ? ' g' : '') ?></span>
                <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= e((string) ($target ?? 0)) ?>" aria-valuenow="<?= e($amount($had)) ?>" aria-label="<?= e($label) ?> eaten">
                    <span class="macro__fill" style="width: <?= e((string) $width) ?>%"></span>
                </div>
                <?php if ($target === null): ?>
                    <p class="macro__meta">No target yet</p>
                <?php else: ?>
                    <p class="macro__meta"><?= e($amount($had)) ?> / <?= e($amount($target)) ?> <?= e($units[$label]) ?> · <?= e($amount($left)) ?> left</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<div class="grid-2">
    <section class="card card--feature" id="log-meal">
        <h2 class="card__title">Log a meal</h2>
        <p class="card__text">Add a catalog dish to breakfast, lunch, dinner, or a snack. The diary keeps that moment’s calories and macros, and the totals above follow the portions you save.</p>
        <a class="btn btn--primary" href="<?= e(url('/diary')) ?>">Open the diary</a>
    </section>

    <section class="combo combo--fit" aria-labelledby="combo-heading">
        <p class="eyebrow">Example only</p>
        <h2 class="card__title" id="combo-heading">Lagman and cabbage salad</h2>
        <p class="card__text">A sample of the planner from the design notes. It is not calculated from your goal yet.</p>
        <div class="combo__totals">
            <div>
                <span class="macro__label">Combo energy</span>
                <p class="combo__number">680 kcal</p>
            </div>
            <div>
                <span class="macro__label">Combo protein</span>
                <p class="combo__number">48 g</p>
            </div>
        </div>
        <p class="combo__fit">Leaves 20 kcal and 2 g protein.</p>
    </section>
</div>

<section class="stack" id="today-menu" aria-labelledby="menu-heading">
    <?php
    $categoryId = (int) ($categoryId ?? 0);
    $meal = (string) ($meal ?? '');
    $hideUnsafe = (bool) ($hideUnsafe ?? false);
    $menu = $menu ?? ['items' => []];
    $categories = $categories ?? [];
    $signedIn = (bool) ($signedIn ?? false);
    $items = $menu['items'] ?? [];
    $mealLabels = [
        'breakfast' => 'Breakfast',
        'lunch' => 'Lunch',
        'dinner' => 'Dinner',
        'snack' => 'Snack',
    ];
    if ($categoryId > 0 || $hideUnsafe) {
        $emptyMessage = 'No dishes match that filter.';
    } elseif ($meal !== '') {
        $emptyMessage = 'No dishes for this meal';
    } else {
        $emptyMessage = 'No dishes in the cafeteria catalog';
    }
    ?>
    <div>
        <p class="eyebrow">Cafeteria</p>
        <h2 id="menu-heading">The menu</h2>
        <p class="lead">Every active dish in the cafeteria. Portions match one serving.</p>
    </div>
    <form class="menu-filters" action="<?= e(url('/')) ?>" method="get">
        <div class="form__field">
            <label class="form__label" for="menu-meal">Meal</label>
            <select class="form__select" id="menu-meal" name="meal">
                <option value="">All</option>
                <?php foreach ($mealLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $meal === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form__field">
            <label class="form__label" for="menu-category">Category</label>
            <select class="form__select" id="menu-category" name="category">
                <option value="">All</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e((string) $category['id']) ?>"<?= $categoryId === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($signedIn): ?>
            <label class="choice">
                <input type="checkbox" name="hide" value="1"<?= $hideUnsafe ? ' checked' : '' ?>>
                Hide foods with my allergens
            </label>
        <?php endif; ?>
        <button class="btn btn--primary" type="submit">Show menu</button>
    </form>
    <?php require __DIR__ . '/partials/menu-cards.php'; ?>
</section>
