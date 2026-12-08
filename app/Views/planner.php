<?php

declare(strict_types=1);

$today = (string) ($today ?? date('Y-m-d'));
$calories = (string) ($calories ?? '');
$hasGoal = (bool) ($hasGoal ?? false);
$meals = [
    'breakfast' => 'Breakfast',
    'lunch' => 'Lunch',
    'dinner' => 'Dinner',
    'snack' => 'Snack',
];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Planner</p>
        <h1 class="page-title">Plan a meal</h1>
        <p class="lead">Get a best match, a cheaper plate, and the highest protein from today’s menu. Log the one you want in one click.</p>
    </div>
</section>

<section class="card" id="planner-form-card">
    <h2 class="card__title">What you have left</h2>
    <?php if (!$hasGoal): ?>
        <p class="card__text">Set a calorie target before planning a plate.</p>
        <a class="btn btn--primary" href="<?= e(url('/onboarding')) ?>">Set up your plan</a>
    <?php else: ?>
        <form class="plan-form" id="plan-form" action="<?= e(url('/api/planner/generate')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="date" value="<?= e($today) ?>">
            <div class="form__field">
                <label class="form__label" for="plan-calories">Calories left</label>
                <input class="form__input" id="plan-calories" name="calories" type="number" min="0" max="20000" step="1" required value="<?= e($calories) ?>">
            </div>
            <div class="form__field">
                <label class="form__label" for="plan-budget">Budget left (som)</label>
                <input class="form__input" id="plan-budget" name="budget" type="number" min="0" max="100000" step="1" placeholder="No limit">
            </div>
            <div class="form__field">
                <label class="form__label" for="plan-meal">Meal</label>
                <select class="form__select" id="plan-meal" name="meal_type">
                    <?php foreach ($meals as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $value === 'lunch' ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn--primary" id="plan-submit" type="submit">Plan a meal</button>
        </form>
        <p class="card__text planner-status" id="plan-status" role="status" hidden></p>
    <?php endif; ?>
</section>

<div id="plan-results" class="plan-results" aria-live="polite"></div>

<?php if ($hasGoal): ?>
<script>
window.plannerApi = <?= json_encode([
    'csrf' => \App\Core\Csrf::token(),
    'generateUrl' => url('/api/planner/generate'),
    'logUrl' => url('/api/planner/log'),
    'diaryUrl' => url('/diary'),
    'date' => $today,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(url('/assets/js/planner.js')) ?>"></script>
<?php endif; ?>
