<?php

declare(strict_types=1);

$user = $user ?? null;
$goal = is_array($goal ?? null) ? $goal : null;
$name = is_array($user) ? (string) ($user['full_name'] ?? 'there') : 'there';
$eaten = is_array($eaten ?? null) ? $eaten : ['calories' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0, 'price_paid' => 0];
$remaining = is_array($remaining ?? null) ? $remaining : null;
$spent = (float) ($spent ?? $eaten['price_paid'] ?? 0);
$meals = is_array($meals ?? null) ? $meals : ['breakfast' => [], 'lunch' => [], 'dinner' => [], 'snack' => []];
$today = (string) ($today ?? date('Y-m-d'));

$amount = static function (float $value): string {
    $formatted = number_format($value, 1, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
$money = static function (float $value): string {
    $formatted = number_format($value, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.') . ' som';
};
$portionLabel = static function (float $value): string {
    $formatted = number_format($value, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};

$targetCalories = $goal === null ? null : (float) $goal['calories'];
$leftCalories = $remaining === null ? null : (float) $remaining['calories'];
$radius = 52;
$circumference = 2 * M_PI * $radius;
$ratio = ($targetCalories === null || $targetCalories <= 0) ? 0 : min(1, (float) $eaten['calories'] / $targetCalories);
$dashOffset = $circumference * (1 - $ratio);
$percent = (int) round($ratio * 100);
$mealLabels = [
    'breakfast' => 'Breakfast',
    'lunch' => 'Lunch',
    'dinner' => 'Dinner',
    'snack' => 'Snack',
];
$loggedCount = 0;
foreach ($mealLabels as $mealKey => $mealLabel) {
    $loggedCount += count($meals[$mealKey] ?? []);
}
$macros = [
    'Protein' => [
        (float) $eaten['protein_g'],
        $goal === null ? null : (float) $goal['protein_g'],
        $remaining === null ? null : (float) $remaining['protein_g'],
    ],
    'Carbs' => [
        (float) $eaten['carbs_g'],
        $goal === null ? null : (float) $goal['carbs_g'],
        $remaining === null ? null : (float) $remaining['carbs_g'],
    ],
    'Fat' => [
        (float) $eaten['fat_g'],
        $goal === null ? null : (float) $goal['fat_g'],
        $remaining === null ? null : (float) $remaining['fat_g'],
    ],
];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Your day</p>
        <h1 class="page-title">Hello, <?= e($name) ?></h1>
        <p class="lead">Today’s eaten calories, macros, and som match the diary. Plan a plate from what is still open.</p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="<?= e(url('/diary')) ?>">Log a meal</a>
            <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Today’s menu</a>
            <a class="btn btn--ghost" href="#planner">Plan a plate</a>
        </div>
        <div class="quick-meals">
            <?php foreach ($mealLabels as $mealKey => $mealLabel): ?>
                <a class="btn btn--ghost btn--small" href="<?= e(url('/diary#meal-' . $mealKey)) ?>"><?= e($mealLabel) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section
    class="dashboard-grid"
    id="dashboard-numbers"
    data-eaten="<?= e($amount((float) $eaten['calories'])) ?>"
    data-target="<?= e($targetCalories === null ? '' : $amount($targetCalories)) ?>"
    data-remaining="<?= e($leftCalories === null ? '' : $amount($leftCalories)) ?>"
    data-spent="<?= e($amount($spent)) ?>"
    data-protein="<?= e($amount((float) $eaten['protein_g'])) ?>"
    data-carbs="<?= e($amount((float) $eaten['carbs_g'])) ?>"
    data-fat="<?= e($amount((float) $eaten['fat_g'])) ?>"
>
    <article class="ring-card">
        <div class="ring-wrap" aria-hidden="true">
            <svg class="ring" viewBox="0 0 120 120">
                <circle class="ring__track" cx="60" cy="60" r="<?= e((string) $radius) ?>"></circle>
                <circle
                    class="ring__value"
                    cx="60"
                    cy="60"
                    r="<?= e((string) $radius) ?>"
                    stroke-dasharray="<?= e(number_format($circumference, 2, '.', '')) ?>"
                    stroke-dashoffset="<?= e(number_format($dashOffset, 2, '.', '')) ?>"
                ></circle>
            </svg>
            <p class="ring__label"><?= $targetCalories === null ? '—' : e((string) $percent) . '%' ?></p>
        </div>
        <div>
            <p class="eyebrow">Eaten today</p>
            <p class="ring-card__value" id="dashboard-eaten"><?= e($amount((float) $eaten['calories'])) ?> kcal</p>
            <?php if ($targetCalories === null): ?>
                <p class="card__text" id="dashboard-target">No calorie target yet. Finish your plan to see what is left.</p>
            <?php else: ?>
                <p class="card__text" id="dashboard-target">Target <?= e($amount($targetCalories)) ?> kcal · <?= e($amount((float) $leftCalories)) ?> left</p>
            <?php endif; ?>
            <p class="card__text" id="dashboard-spent">Spent today: <?= e($money($spent)) ?></p>
        </div>
    </article>

    <div class="macros" aria-label="Macros eaten today">
        <?php foreach ($macros as $label => [$had, $target, $left]): ?>
            <?php
            $width = ($target === null || $target <= 0) ? 0 : (int) min(100, round($had / $target * 100));
            $over = $target !== null && $had > $target;
            ?>
            <article class="macro<?= $over ? ' is-over' : '' ?>">
                <span class="macro__label"><?= e($label) ?></span>
                <span class="macro__value"><?= e($amount($had)) ?> g</span>
                <div class="macro__bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= e((string) ($target ?? 0)) ?>" aria-valuenow="<?= e($amount($had)) ?>" aria-label="<?= e($label) ?> eaten">
                    <span class="macro__fill" style="width: <?= e((string) $width) ?>%"></span>
                </div>
                <?php if ($target === null): ?>
                    <p class="macro__meta">No target yet</p>
                <?php else: ?>
                    <p class="macro__meta"><?= e($amount($had)) ?> / <?= e($amount($target)) ?> g · <?= e($amount((float) $left)) ?> left</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="stack" id="today-meals" aria-labelledby="meals-heading">
    <div>
        <p class="eyebrow">From the diary</p>
        <h2 id="meals-heading" class="card__title">Today’s meals</h2>
    </div>
    <?php if ($loggedCount === 0): ?>
        <article class="card" id="meals-empty">
            <h3 class="card__title">Nothing logged today</h3>
            <p class="card__text">Add a published dish in the diary. The ring, the bars, and the som spent on this page use those same lines.</p>
            <a class="btn btn--primary" href="<?= e(url('/diary')) ?>">Open the diary</a>
        </article>
    <?php else: ?>
        <?php foreach ($mealLabels as $mealKey => $mealLabel): ?>
            <?php if (($meals[$mealKey] ?? []) === []) { continue; } ?>
            <article class="card day-meal">
                <h3 class="card__title"><?= e($mealLabel) ?></h3>
                <ul class="day-meal__list">
                    <?php foreach ($meals[$mealKey] as $item): ?>
                        <?php $count = (float) $item['servings']; ?>
                        <li
                            data-meal="<?= e($mealKey) ?>"
                            data-name="<?= e((string) $item['food_name']) ?>"
                            data-calories="<?= e($amount((float) $item['calories'])) ?>"
                            data-price="<?= e($amount((float) $item['price_paid'])) ?>"
                        >
                            <span class="day-meal__name"><?= e((string) $item['food_name']) ?></span>
                            <span class="card__text"><?= e($portionLabel($count)) ?> <?= $count === 1.0 ? 'portion' : 'portions' ?> · <?= e($amount((float) $item['calories'])) ?> kcal · <?= e($money((float) $item['price_paid'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<section class="card" id="planner">
    <p class="eyebrow">Planner</p>
    <h2 class="card__title">A plate for what’s left</h2>
    <p class="card__text">Up to three combinations from today’s published menu. A blank budget means no limit.</p>
    <form class="plan-form" id="plan-form" action="<?= e(url('/api/planner/generate')) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="date" value="<?= e($today) ?>">
        <div class="form__field">
            <label class="form__label" for="plan-budget">Budget left (som)</label>
            <input class="form__input" id="plan-budget" name="budget" type="number" min="0" step="1" placeholder="No limit">
        </div>
        <button class="btn btn--primary" type="submit">Plan a plate</button>
    </form>
    <div id="plan-results" class="plan-results">
        <p class="card__text" id="plan-empty">Plan a plate when you want ideas. If the menu is missing, the budget is too low, or no calories are left, the reason shows here.</p>
    </div>
</section>
<script>
window.dashboardApi = <?= json_encode([
    'csrf' => \App\Core\Csrf::token(),
    'url' => url('/api/planner/generate'),
    'date' => $today,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(url('/assets/js/dashboard.js')) ?>"></script>
