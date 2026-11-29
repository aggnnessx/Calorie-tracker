<?php

declare(strict_types=1);

$food = $food ?? [];
$menuDate = (string) ($menuDate ?? date('Y-m-d'));
$dayPrice = $dayPrice ?? null;
$warning = $warning ?? [];
$image = (string) ($food['image_path'] ?? '');
if ($image === '') {
    $image = \App\Repositories\FoodRepository::DEFAULT_IMAGE;
}
$money = static function (mixed $price): string {
    $formatted = number_format((float) $price, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.') . ' som';
};
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow"><?= e((string) ($food['category_name'] ?? 'Food')) ?></p>
        <h1 class="page-title"><?= e((string) ($food['name'] ?? 'Food')) ?></h1>
        <p class="lead"><?= e((string) (($food['description'] ?? '') !== '' ? $food['description'] : 'A cafeteria dish.')) ?></p>
        <p class="food-card__portion">
            <?= e((string) ($food['portion_label'] ?? '')) ?>
            <?php if (($food['portion_grams'] ?? null) !== null && $food['portion_grams'] !== ''): ?>
                · <?= e((string) $food['portion_grams']) ?> g
            <?php endif; ?>
        </p>
        <div class="hero__actions">
            <a class="btn btn--ghost" href="<?= e(url('/?date=' . $menuDate)) ?>">Back to the menu</a>
        </div>
    </div>
    <img class="food-default" src="<?= e(url('/' . ltrim($image, '/'))) ?>" alt="" width="160" height="160">
</section>

<section class="macros">
    <article class="macro macro--feature">
        <span class="macro__label"><?= $dayPrice === null ? 'Catalog price' : 'Day price' ?></span>
        <span class="macro__value"><?= e($money($dayPrice ?? $food['base_price'] ?? 0)) ?></span>
        <p class="macro__meta"><?= $dayPrice === null ? 'Not on the published menu for this date.' : 'On the published menu for ' . e($menuDate) . '.' ?></p>
    </article>
    <article class="macro">
        <span class="macro__label">Energy</span>
        <span class="macro__value"><?= e((string) ($food['calories'] ?? '')) ?></span>
        <p class="macro__meta">kcal in one portion</p>
    </article>
    <article class="macro">
        <span class="macro__label">Protein</span>
        <span class="macro__value"><?= e((string) ($food['protein_g'] ?? '')) ?> g</span>
    </article>
    <article class="macro">
        <span class="macro__label">Carbs</span>
        <span class="macro__value"><?= e((string) ($food['carbs_g'] ?? '')) ?> g</span>
    </article>
    <article class="macro">
        <span class="macro__label">Fat</span>
        <span class="macro__value"><?= e((string) ($food['fat_g'] ?? '')) ?> g</span>
    </article>
</section>

<section class="card">
    <h2 class="card__title">Allergens</h2>
    <?php if (($food['allergens'] ?? []) === []): ?>
        <p class="card__text">No allergens are listed for this dish.</p>
    <?php else: ?>
        <div class="food-card__pills">
            <?php foreach ($food['allergens'] as $allergen): ?>
                <?php $hit = in_array($allergen['name'], $warning, true); ?>
                <span class="pill<?= $hit ? ' pill--warn' : '' ?>"><?= e($allergen['name']) ?></span>
            <?php endforeach; ?>
        </div>
        <?php if ($warning !== []): ?>
            <p class="card__text">This matches an allergen on your profile: <?= e(implode(', ', $warning)) ?>.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
