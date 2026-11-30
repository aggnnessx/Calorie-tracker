<?php

declare(strict_types=1);

$user = $user ?? null;
$goal = $goal ?? null;
$name = is_array($user) ? (string) ($user['full_name'] ?? 'there') : 'there';
$hasGoal = is_array($goal);
$eaten = is_array($eaten ?? null) ? $eaten : ['calories' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0, 'price_paid' => 0];
$amount = static function (float $value): string {
    $formatted = number_format($value, 1, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
$remaining = is_array($remaining ?? null) ? $remaining : null;
$rows = [
    'Energy' => [(float) $eaten['calories'], $hasGoal ? (float) $goal['calories'] : null, 'kcal', $remaining === null ? null : (float) $remaining['calories']],
    'Protein' => [(float) $eaten['protein_g'], $hasGoal ? (float) $goal['protein_g'] : null, 'g', $remaining === null ? null : (float) $remaining['protein_g']],
    'Carbs' => [(float) $eaten['carbs_g'], $hasGoal ? (float) $goal['carbs_g'] : null, 'g', $remaining === null ? null : (float) $remaining['carbs_g']],
    'Fat' => [(float) $eaten['fat_g'], $hasGoal ? (float) $goal['fat_g'] : null, 'g', $remaining === null ? null : (float) $remaining['fat_g']],
];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Your day</p>
        <h1 class="page-title">Hello, <?= e($name) ?></h1>
        <p class="lead">Signed in. Use today’s cafeteria line to fill the remaining calories and protein. Each dish shows that day’s price.</p>
        <div class="hero__actions">
            <?php if ($hasGoal): ?>
                <a class="btn btn--primary" href="<?= e(url('/profile')) ?>">Edit your plan</a>
            <?php else: ?>
                <a class="btn btn--primary" href="<?= e(url('/onboarding')) ?>">Set up your plan</a>
            <?php endif; ?>
            <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Open today’s menu</a>
            <a class="btn btn--ghost" href="<?= e(url('/diary')) ?>">Open the diary</a>
            <a class="btn btn--ghost" href="<?= e(url('/goals')) ?>">Review goals</a>
        </div>
    </div>
    <?php if ($hasGoal): ?>
        <?php require __DIR__ . '/partials/goal-card.php'; ?>
    <?php else: ?>
        <aside class="macro macro--feature">
            <span class="macro__label">Today’s target</span>
            <span class="macro__value">—</span>
            <p class="macro__meta">Finish onboarding to see calories and macros.</p>
        </aside>
    <?php endif; ?>
</section>

<section class="stack" aria-labelledby="today-eaten">
    <h2 id="today-eaten" class="card__title">Eaten / goal / remaining</h2>
    <div class="macros">
        <?php foreach ($rows as $label => [$had, $target, $unit, $left]): ?>
            <article class="macro">
                <span class="macro__label"><?= e($label) ?></span>
                <span class="macro__value"><?= e($amount($had)) ?><?= $unit === 'g' ? ' g' : '' ?></span>
                <p class="macro__meta">
                    <?php if ($target === null): ?>
                        No target yet
                    <?php else: ?>
                        <?= e($amount($had)) ?> / <?= e($amount($target)) ?> <?= e($unit) ?> · <?= e($amount($left)) ?> left
                    <?php endif; ?>
                </p>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="card__text">Spent today: <?= e($amount((float) $eaten['price_paid'])) ?> som. <a href="<?= e(url('/diary')) ?>">Add or edit meals in the diary.</a></p>
</section>
