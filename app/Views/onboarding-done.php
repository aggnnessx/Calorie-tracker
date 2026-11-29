<?php

declare(strict_types=1);

$goal = $goal ?? null;
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Saved</p>
        <h1 class="page-title">Your targets</h1>
        <p class="lead">These calories and macros come from the answers you just saved. Change them any time from Profile.</p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="<?= e(url('/dashboard')) ?>">Go to dashboard</a>
            <a class="btn btn--ghost" href="<?= e(url('/profile')) ?>">Edit profile</a>
        </div>
    </div>
    <?php require __DIR__ . '/partials/goal-card.php'; ?>
</section>
