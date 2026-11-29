<?php

declare(strict_types=1);

$goal = is_array($goal ?? null) ? $goal : null;
$targets = [
    'Energy' => $goal === null ? null : (int) $goal['calories'],
    'Protein' => $goal === null ? null : (int) $goal['protein_g'],
    'Carbs' => $goal === null ? null : (int) $goal['carbs_g'],
    'Fat' => $goal === null ? null : (int) $goal['fat_g'],
];
$units = ['Energy' => 'kcal', 'Protein' => 'g', 'Carbs' => 'g', 'Fat' => 'g'];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Campus cafeteria</p>
        <h1 class="page-title">Plan today’s meals</h1>
        <p class="lead">Pick dishes from the published cafeteria line. Each card shows that day’s price plus the calories and macros.</p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="#today-menu">See today’s menu</a>
            <a class="btn btn--ghost" href="#log-meal">Log what you ate</a>
        </div>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label">Still to eat today</span>
        <?php if ($goal === null): ?>
            <span class="macro__value">—</span>
            <p class="macro__meta">Finish your plan to see a target.</p>
        <?php else: ?>
            <span class="macro__value"><?= e(number_format((int) $goal['calories'])) ?> kcal</span>
            <p class="macro__meta"><?= e((string) $goal['protein_g']) ?> g protein left · nothing logged yet</p>
        <?php endif; ?>
    </aside>
</section>

<section class="stack" aria-labelledby="summary-heading">
    <h2 id="summary-heading" class="card__title">Eaten / goal / remaining</h2>
    <div class="macros">
        <?php foreach ($targets as $label => $target): ?>
            <article class="macro">
                <span class="macro__label"><?= e($label) ?></span>
                <span class="macro__value"><?= $target === null ? '—' : '0' . ($units[$label] === 'g' ? ' g' : '') ?></span>
                <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= e((string) ($target ?? 0)) ?>" aria-valuenow="0" aria-label="<?= e($label) ?> eaten">
                    <span class="macro__fill" style="width: 0%"></span>
                </div>
                <?php if ($target === null): ?>
                    <p class="macro__meta">No target yet</p>
                <?php else: ?>
                    <p class="macro__meta">0 / <?= e(number_format($target)) ?> <?= e($units[$label]) ?> · <?= e(number_format($target)) ?> left</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<div class="grid-2">
    <section class="card card--feature" id="log-meal">
        <h2 class="card__title">Log a meal</h2>
        <p class="card__text">Meal logging is the next milestone. Open a dish for its price and nutrition, then come back here when saving meals is switched on.</p>
        <a class="btn btn--primary" href="#today-menu">Browse the menu</a>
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
    $menuDate = (string) ($menuDate ?? date('Y-m-d'));
    $categoryId = (int) ($categoryId ?? 0);
    $hideUnsafe = (bool) ($hideUnsafe ?? false);
    $menu = $menu ?? ['published' => false, 'items' => []];
    $categories = $categories ?? [];
    $signedIn = (bool) ($signedIn ?? false);
    $items = $menu['items'] ?? [];
    $emptyMessage = empty($menu['published'])
        ? 'The cafeteria has not published a menu for this date.'
        : 'No dishes match that filter.';
    ?>
    <div>
        <p class="eyebrow">On the line</p>
        <h2 id="menu-heading">Today’s menu</h2>
        <p class="lead">Published dishes for the date you pick. Portions match the cafeteria serving.</p>
    </div>
    <form class="menu-filters" action="<?= e(url('/')) ?>" method="get">
        <div class="form__field">
            <label class="form__label" for="menu-day">Date</label>
            <input class="form__input" id="menu-day" name="date" type="date" value="<?= e($menuDate) ?>">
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
