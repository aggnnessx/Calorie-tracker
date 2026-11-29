<?php

declare(strict_types=1);

$items = $items ?? [];
$menuDate = (string) ($menuDate ?? date('Y-m-d'));

$money = static function (mixed $price): string {
    $formatted = number_format((float) $price, 2, '.', '');
    $formatted = rtrim(rtrim($formatted, '0'), '.');

    return $formatted . ' som';
};
?>
<div class="food-grid" id="today-menu">
    <?php if ($items === []): ?>
        <article class="food-card">
            <h3 class="food-card__name">Nothing on the line</h3>
            <p class="food-card__portion"><?= e((string) ($emptyMessage ?? 'No published dishes match this date and filter.')) ?></p>
        </article>
    <?php endif; ?>
    <?php foreach ($items as $index => $item): ?>
        <article class="food-card<?= $index === 0 ? ' food-card--wide' : '' ?>">
            <div>
                <h3 class="food-card__name"><a href="<?= e(url('/food?id=' . (int) $item['id'] . '&date=' . $menuDate)) ?>"><?= e((string) $item['name']) ?></a></h3>
                <p class="food-card__portion">
                    <?= e((string) $item['portion_label']) ?>
                    <?php if ($item['portion_grams'] !== null && $item['portion_grams'] !== ''): ?>
                        · <?= e((string) $item['portion_grams']) ?> g
                    <?php endif; ?>
                </p>
            </div>
            <div class="food-card__pills">
                <span class="pill"><?= e((string) $item['calories']) ?> kcal</span>
                <span class="pill pill--green"><?= e((string) $item['protein_g']) ?> g protein</span>
                <span class="pill pill--muted"><?= e((string) $item['carbs_g']) ?> g carbs</span>
                <span class="pill pill--muted"><?= e((string) $item['fat_g']) ?> g fat</span>
                <?php foreach ($item['warning'] ?? [] as $allergen): ?>
                    <span class="pill pill--warn">Contains <?= e((string) $allergen) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="food-card__actions">
                <span class="food-card__price"><?= e($money($item['price'])) ?></span>
                <span class="card__text"><?= e((string) $item['category_name']) ?></span>
            </div>
        </article>
    <?php endforeach; ?>
</div>
