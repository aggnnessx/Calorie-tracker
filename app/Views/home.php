<?php

declare(strict_types=1);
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
        <span class="macro__value">700 kcal</span>
        <p class="macro__meta">50 g protein left · maintenance day</p>
    </aside>
</section>

<section class="stack" aria-labelledby="summary-heading">
    <h2 id="summary-heading" class="card__title">Eaten / goal / remaining</h2>
    <div class="macros">
        <article class="macro">
            <span class="macro__label">Energy</span>
            <span class="macro__value">1,400</span>
            <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="2100" aria-valuenow="1400" aria-label="Calories eaten">
                <span class="macro__fill macro__fill--kcal"></span>
            </div>
            <p class="macro__meta">1,400 / 2,100 kcal · 700 left</p>
        </article>
        <article class="macro">
            <span class="macro__label">Protein</span>
            <span class="macro__value">80 g</span>
            <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="130" aria-valuenow="80" aria-label="Protein eaten">
                <span class="macro__fill macro__fill--protein"></span>
            </div>
            <p class="macro__meta">80 / 130 g · 50 left</p>
        </article>
        <article class="macro">
            <span class="macro__label">Carbs</span>
            <span class="macro__value">180 g</span>
            <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="230" aria-valuenow="180" aria-label="Carbs eaten">
                <span class="macro__fill macro__fill--carbs"></span>
            </div>
            <p class="macro__meta">180 / 230 g · 50 left</p>
        </article>
        <article class="macro">
            <span class="macro__label">Fat</span>
            <span class="macro__value">50 g</span>
            <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="70" aria-valuenow="50" aria-label="Fat eaten">
                <span class="macro__fill macro__fill--fat"></span>
            </div>
            <p class="macro__meta">50 / 70 g · 20 left</p>
        </article>
    </div>
</section>

<div class="grid-2">
    <section class="card card--feature" id="log-meal">
        <h2 class="card__title">Log a meal</h2>
        <p class="card__text">Pick a meal and how many portions you ate.</p>
        <form class="form" action="<?= e(url('/')) ?>" method="get">
            <div class="form__row">
                <div class="form__field">
                    <label class="form__label" for="meal">Meal</label>
                    <select class="form__select" id="meal" name="meal">
                        <option>Breakfast</option>
                        <option>Lunch</option>
                        <option selected>Dinner</option>
                        <option>Snack</option>
                    </select>
                </div>
                <div class="form__field">
                    <label class="form__label" for="servings">Servings</label>
                    <input class="form__input" id="servings" name="servings" type="number" min="0.25" step="0.25" value="1">
                    <p class="form__hint">One serving matches the portion on the menu card.</p>
                </div>
            </div>
            <div class="form__field">
                <label class="form__label" for="note">Note</label>
                <textarea class="form__textarea" id="note" name="note" placeholder="Optional, for example “half portion”"></textarea>
            </div>
            <div class="btn-row">
                <button class="btn btn--primary" type="submit">Save meal</button>
                <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Cancel</a>
            </div>
        </form>
    </section>

    <section class="combo combo--fit" aria-labelledby="combo-heading">
        <p class="eyebrow">Fits what is left</p>
        <h2 class="card__title" id="combo-heading">Lagman and cabbage salad</h2>
        <p class="card__text">One bowl of lagman plus a side salad uses most of the remaining energy without going over protein.</p>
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
