<?php

declare(strict_types=1);

$history = is_array($history ?? null) ? $history : [];
$latest = $latest ?? null;
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$today = (string) ($today ?? date('Y-m-d'));
$kg = static function (float $value): string {
    $formatted = number_format($value, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
};

$chart = '';
if (count($history) >= 1) {
    $weights = array_map(static fn (array $row): float => (float) $row['weight_kg'], $history);
    $min = min($weights);
    $max = max($weights);
    if ($max - $min < 0.4) {
        $min -= 0.2;
        $max += 0.2;
    }
    $span = $max - $min;
    $width = 320;
    $height = 140;
    $pad = 12;
    $last = count($history) - 1;
    $coords = [];
    foreach ($history as $index => $row) {
        $x = $last === 0 ? $width / 2 : $pad + ($index / $last) * ($width - 2 * $pad);
        $y = $pad + (1 - (((float) $row['weight_kg'] - $min) / $span)) * ($height - 2 * $pad);
        $coords[] = round($x, 1) . ',' . round($y, 1);
    }
    $dots = '';
    foreach ($coords as $pair) {
        [$x, $y] = explode(',', $pair);
        $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="3.5" fill="#f97316"></circle>';
    }
    $chart = '<svg class="weight-chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Weight over time">'
        . '<polyline points="' . implode(' ', $coords) . '" fill="none" stroke="#f97316" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"></polyline>'
        . $dots
        . '</svg>';
}
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Body</p>
        <h1 class="page-title">Weight log</h1>
        <p class="lead">Add a weigh-in. When it is your latest one, today’s calorie target is recalculated from that weight.</p>
    </div>
    <aside class="macro macro--feature">
        <span class="macro__label">Latest weight</span>
        <span class="macro__value"><?= $latest === null ? '—' : e($kg((float) $latest)) . ' kg' ?></span>
        <p class="macro__meta"><?= $latest === null ? 'Nothing saved yet.' : 'Used for today’s target.' ?></p>
    </aside>
</section>

<section class="card">
    <h2 class="card__title">Add a weigh-in</h2>
    <form class="form" action="<?= e(url('/weight')) ?>" method="post">
        <?= csrf_field() ?>
        <div class="form__row">
            <div class="form__field">
                <label class="form__label" for="log_date">Date</label>
                <input class="form__input<?= isset($errors['log_date']) ? ' is-invalid' : '' ?>" id="log_date" name="log_date" type="date" max="<?= e($today) ?>" required value="<?= e((string) ($old['log_date'] ?? $today)) ?>">
                <?php if (isset($errors['log_date'])): ?><p class="form__error"><?= e($errors['log_date']) ?></p><?php endif; ?>
            </div>
            <div class="form__field">
                <label class="form__label" for="weight_kg">Weight (kg)</label>
                <input class="form__input<?= isset($errors['weight_kg']) ? ' is-invalid' : '' ?>" id="weight_kg" name="weight_kg" type="number" min="25" max="300" step="0.1" required value="<?= e((string) ($old['weight_kg'] ?? '')) ?>">
                <?php if (isset($errors['weight_kg'])): ?><p class="form__error"><?= e($errors['weight_kg']) ?></p><?php endif; ?>
            </div>
        </div>
        <button class="btn btn--primary" type="submit">Save weigh-in</button>
    </form>
</section>

<?php if ($chart !== ''): ?>
<section class="card">
    <h2 class="card__title">Trend</h2>
    <?= $chart ?>
</section>
<?php endif; ?>

<section class="card">
    <h2 class="card__title">History</h2>
    <?php if ($history === []): ?>
        <p class="card__text">No weigh-ins yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--fit">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Weight</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($history) as $row): ?>
                        <tr>
                            <td><?= e((string) $row['log_date']) ?></td>
                            <td><?= e($kg((float) $row['weight_kg'])) ?> kg</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
