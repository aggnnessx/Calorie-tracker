<?php

declare(strict_types=1);

$week = is_array($week ?? null) ? $week : ['days' => [], 'target' => null];
$days = is_array($week['days'] ?? null) ? $week['days'] : [];
$target = $week['target'] ?? null;
$number = static function (float $value): string {
    $formatted = number_format($value, 1, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};
$chart = [
    'labels' => array_map(static fn (array $day): string => (string) $day['label'], $days),
    'calories' => array_map(static fn (array $day): float => (float) $day['calories'], $days),
    'target' => $target === null ? null : (int) $target,
];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">This week</p>
        <h1 class="page-title">Calories</h1>
        <p class="lead">What you logged on each of the last seven days, with your current calorie target as a line.</p>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label">Target</span>
        <span class="macro__value"><?= $target === null ? '—' : e((string) $target) ?></span>
        <p class="macro__meta"><?= $target === null ? 'Finish your plan to draw the line.' : 'kcal each day' ?></p>
    </aside>
</section>

<section class="card">
    <h2 class="card__title">Seven days</h2>
    <div class="stats-chart">
        <canvas id="calorie-chart" aria-label="Calories eaten against the daily target"></canvas>
    </div>
</section>

<section class="card">
    <h2 class="card__title">Numbers</h2>
    <div class="table-wrap">
        <table class="table table--fit">
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Eaten</th>
                    <th>Target</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $day): ?>
                    <tr>
                        <td><?= e((string) $day['label']) ?></td>
                        <td><?= e($number((float) $day['calories'])) ?> kcal</td>
                        <td><?= $target === null ? '—' : e((string) $target) . ' kcal' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
window.statsChart = <?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(url('/assets/js/chart.umd.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/stats.js')) ?>"></script>
