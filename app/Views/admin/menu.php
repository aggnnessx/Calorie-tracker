<?php

declare(strict_types=1);

$date = (string) ($date ?? date('Y-m-d'));
$published = (bool) ($published ?? false);
$foods = $foods ?? [];
$errors = $errors ?? [];

$groups = [];
foreach ($foods as $food) {
    $groups[(string) $food['category_name']][] = $food;
}
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Staff</p>
        <h1 class="page-title">Day menu</h1>
        <p class="lead">Pick the date, tick the dishes on the line, and set the price for that day. Students see the menu only after you publish it.</p>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label"><?= e($date) ?></span>
        <span class="macro__value"><?= $published ? 'Live' : 'Draft' ?></span>
        <p class="macro__meta"><?= $published ? 'Students can open this day.' : 'Hidden until you publish.' ?></p>
    </aside>
</section>

<form class="card" action="<?= e(url('/admin/menu')) ?>" method="get">
    <div class="menu-filters">
        <div class="form__field">
            <label class="form__label" for="menu-date">Date</label>
            <input class="form__input" id="menu-date" name="date" type="date" required value="<?= e($date) ?>">
        </div>
        <button class="btn btn--ghost" type="submit">Open date</button>
    </div>
</form>

<form class="card" action="<?= e(url('/admin/menu/copy')) ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <div class="btn-row">
        <button class="btn btn--ghost" type="submit">Copy yesterday</button>
        <p class="card__text">Brings over yesterday’s dishes and day prices. Publish this day yourself.</p>
    </div>
</form>

<form class="card card--feature" action="<?= e(url('/admin/menu/save')) ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <?php if (!empty($errors['date'])): ?><p class="form__error"><?= e($errors['date']) ?></p><?php endif; ?>
    <?php if (!empty($errors['foods'])): ?><p class="form__error"><?= e($errors['foods']) ?></p><?php endif; ?>
    <?php if (!empty($errors['price'])): ?><p class="form__error"><?= e($errors['price']) ?></p><?php endif; ?>

    <?php if ($groups === []): ?>
        <p class="card__text">Add foods in the catalog before building a menu.</p>
    <?php endif; ?>

    <?php foreach ($groups as $category => $rows): ?>
        <section class="menu-group">
            <h2 class="card__title"><?= e($category) ?></h2>
            <?php foreach ($rows as $food): ?>
                <?php $id = (int) $food['id']; ?>
                <div class="menu-row">
                    <input type="checkbox" name="foods[]" value="<?= e((string) $id) ?>"<?= !empty($food['checked']) ? ' checked' : '' ?> aria-label="<?= e((string) $food['name']) ?>">
                    <div>
                        <strong><?= e((string) $food['name']) ?></strong>
                        <p class="card__text"><?= e((string) $food['portion_label']) ?> · <?= e((string) $food['calories']) ?> kcal · <?= e((string) $food['protein_g']) ?> g protein</p>
                    </div>
                    <div class="form__field">
                        <label class="form__label" for="price-<?= e((string) $id) ?>">Day price</label>
                        <input class="form__input" id="price-<?= e((string) $id) ?>" name="price[<?= e((string) $id) ?>]" type="number" min="0" max="100000" step="0.01" value="<?= e((string) $food['day_price']) ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>

    <div class="btn-row">
        <button class="btn btn--ghost" name="action" value="draft" type="submit">Save draft</button>
        <button class="btn btn--primary" name="action" value="publish" type="submit">Publish</button>
    </div>
</form>
