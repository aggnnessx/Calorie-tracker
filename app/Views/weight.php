<?php

declare(strict_types=1);

$weight = $weight ?? null;
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Body</p>
        <h1 class="page-title">Weight log</h1>
        <p class="lead">The latest weigh-in saved with your plan. A full day-by-day log comes later.</p>
        <a class="btn btn--ghost" href="<?= e(url('/profile')) ?>">Update on your profile</a>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label">Latest weight</span>
        <span class="macro__value"><?= $weight === null ? '—' : e(rtrim(rtrim(number_format((float) $weight, 2, '.', ''), '0'), '.')) . ' kg' ?></span>
        <p class="macro__meta"><?= $weight === null ? 'Nothing saved yet.' : 'From your profile.' ?></p>
    </aside>
</section>
