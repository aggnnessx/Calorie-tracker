<?php

declare(strict_types=1);

$goal = $goal ?? null;
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Targets</p>
        <h1 class="page-title">Nutrition goals</h1>
        <p class="lead">These are the calories and macros saved from your plan. Change them on your profile.</p>
        <a class="btn btn--primary" href="<?= e(url('/profile')) ?>">Edit profile</a>
    </div>
    <?php require __DIR__ . '/partials/goal-card.php'; ?>
</section>
<?php if (!is_array($goal)): ?>
    <section class="card">
        <h2 class="card__title">No target yet</h2>
        <p class="card__text">Finish onboarding to calculate a goal.</p>
    </section>
<?php endif; ?>
