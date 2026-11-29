<?php

declare(strict_types=1);

$user = $user ?? null;
$goal = $goal ?? null;
$name = is_array($user) ? (string) ($user['full_name'] ?? 'there') : 'there';
$hasGoal = is_array($goal);
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Your day</p>
        <h1 class="page-title">Hello, <?= e($name) ?></h1>
        <p class="lead">Signed in. Use today’s cafeteria line to fill the remaining calories and protein — the kitchen does not charge students.</p>
        <div class="hero__actions">
            <?php if ($hasGoal): ?>
                <a class="btn btn--primary" href="<?= e(url('/profile')) ?>">Edit your plan</a>
            <?php else: ?>
                <a class="btn btn--primary" href="<?= e(url('/onboarding')) ?>">Set up your plan</a>
            <?php endif; ?>
            <a class="btn btn--ghost" href="<?= e(url('/')) ?>">Open today’s menu</a>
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

<section class="card">
    <h2 class="card__title">Nothing saved for this screen yet</h2>
    <p class="card__text">When meals are logged, this dashboard will show eaten / goal / remaining for the day.</p>
</section>
