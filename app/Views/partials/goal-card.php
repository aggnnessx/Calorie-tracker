<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $goal */
$goal = $goal ?? null;
if (!is_array($goal)) {
    return;
}

$goalNames = [
    'weight_loss' => 'Weight loss',
    'maintenance' => 'Maintenance',
    'weight_gain' => 'Weight gain',
    'muscle_gain' => 'Muscle gain',
];
$goalName = $goalNames[(string) ($goal['fitness_goal'] ?? '')] ?? 'Your plan';
?>
<aside class="macro macro--feature" id="goal-card">
    <span class="macro__label"><?= e($goalName) ?></span>
    <span class="macro__value"><?= e(number_format((int) $goal['calories'])) ?> kcal</span>
    <p class="macro__meta">
        Protein <?= e((string) $goal['protein_g']) ?> g
        · Carbs <?= e((string) $goal['carbs_g']) ?> g
        · Fat <?= e((string) $goal['fat_g']) ?> g
    </p>
    <p class="macro__meta">BMR <?= e((string) $goal['bmr']) ?> · TDEE <?= e((string) $goal['tdee']) ?></p>
</aside>
