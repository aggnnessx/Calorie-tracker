<?php

declare(strict_types=1);

$allergens = $allergens ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$startStep = (int) ($startStep ?? 1);
$selected = array_map('strval', is_array($old['allergens'] ?? null) ? $old['allergens'] : []);

$checked = static function (string $name, string $value) use ($old): string {
    return (string) ($old[$name] ?? '') === $value ? ' checked' : '';
};
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">First visit</p>
        <h1 class="page-title">Set up your plan</h1>
        <p class="lead">Three short steps. Finish saves your targets for the cafeteria menu.</p>
    </div>
    <p class="macro macro--feature" id="onboarding-step-label">1 / 3</p>
</section>

<form class="card card--feature" id="onboarding-form" action="<?= e(url('/onboarding')) ?>" method="post" data-start-step="<?= e((string) $startStep) ?>">
    <?= csrf_field() ?>
    <section class="step" data-step="1">
        <h2 class="card__title">Body</h2>
        <p class="card__text">Used for BMR and a safe calorie floor.</p>
        <div class="form">
            <fieldset class="form__field">
                <legend class="form__label">Gender</legend>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="gender" value="female" required<?= $checked('gender', 'female') ?>>
                        Female
                    </label>
                    <label class="choice">
                        <input type="radio" name="gender" value="male" required<?= $checked('gender', 'male') ?>>
                        Male
                    </label>
                </div>
                <?php if (!empty($errors['gender'])): ?><p class="form__error"><?= e($errors['gender']) ?></p><?php endif; ?>
            </fieldset>
            <div class="form__row">
                <div class="form__field">
                    <label class="form__label" for="birth_date">Birth date</label>
                    <input class="form__input" id="birth_date" name="birth_date" type="date" required value="<?= e((string) ($old['birth_date'] ?? '')) ?>">
                    <?php if (!empty($errors['birth_date'])): ?><p class="form__error"><?= e($errors['birth_date']) ?></p><?php endif; ?>
                </div>
                <div class="form__field">
                    <label class="form__label" for="height_cm">Height (cm)</label>
                    <input class="form__input" id="height_cm" name="height_cm" type="number" min="100" max="250" step="1" required value="<?= e((string) ($old['height_cm'] ?? '')) ?>">
                    <?php if (!empty($errors['height_cm'])): ?><p class="form__error"><?= e($errors['height_cm']) ?></p><?php endif; ?>
                </div>
                <div class="form__field">
                    <label class="form__label" for="weight_kg">Weight (kg)</label>
                    <input class="form__input" id="weight_kg" name="weight_kg" type="number" min="25" max="300" step="0.1" required value="<?= e((string) ($old['weight_kg'] ?? '')) ?>">
                    <?php if (!empty($errors['weight_kg'])): ?><p class="form__error"><?= e($errors['weight_kg']) ?></p><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="step" data-step="2" hidden>
        <h2 class="card__title">Activity and goal</h2>
        <p class="card__text">This sets the calorie change from your TDEE.</p>
        <div class="form">
            <fieldset class="form__field">
                <legend class="form__label">Activity</legend>
                <div class="choice-grid">
                    <label class="choice"><input type="radio" name="activity_level" value="sedentary" required<?= $checked('activity_level', 'sedentary') ?>> Sedentary</label>
                    <label class="choice"><input type="radio" name="activity_level" value="light" required<?= $checked('activity_level', 'light') ?>> Light</label>
                    <label class="choice"><input type="radio" name="activity_level" value="moderate" required<?= $checked('activity_level', 'moderate') ?>> Moderate</label>
                    <label class="choice"><input type="radio" name="activity_level" value="active" required<?= $checked('activity_level', 'active') ?>> Active</label>
                    <label class="choice"><input type="radio" name="activity_level" value="very_active" required<?= $checked('activity_level', 'very_active') ?>> Very active</label>
                </div>
                <?php if (!empty($errors['activity_level'])): ?><p class="form__error"><?= e($errors['activity_level']) ?></p><?php endif; ?>
            </fieldset>
            <fieldset class="form__field">
                <legend class="form__label">Goal</legend>
                <div class="choice-grid">
                    <label class="choice"><input type="radio" name="fitness_goal" value="weight_loss" required<?= $checked('fitness_goal', 'weight_loss') ?>> Weight loss</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="maintenance" required<?= $checked('fitness_goal', 'maintenance') ?>> Maintenance</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="weight_gain" required<?= $checked('fitness_goal', 'weight_gain') ?>> Weight gain</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="muscle_gain" required<?= $checked('fitness_goal', 'muscle_gain') ?>> Muscle gain</label>
                </div>
                <?php if (!empty($errors['fitness_goal'])): ?><p class="form__error"><?= e($errors['fitness_goal']) ?></p><?php endif; ?>
            </fieldset>
        </div>
    </section>

    <section class="step" data-step="3" hidden>
        <h2 class="card__title">Allergies and budget</h2>
        <p class="card__text">Skip any allergen you can eat. Budget is a daily limit in som.</p>
        <div class="form">
            <fieldset class="form__field">
                <legend class="form__label">Allergens</legend>
                <div class="choice-grid">
                    <?php foreach ($allergens as $allergen): ?>
                        <?php
                        $allergenId = is_array($allergen) ? (string) $allergen['id'] : (string) $allergen;
                        $allergenName = is_array($allergen) ? (string) $allergen['name'] : (string) $allergen;
                        ?>
                        <label class="choice">
                            <input type="checkbox" name="allergens[]" value="<?= e($allergenId) ?>"<?= in_array($allergenId, $selected, true) ? ' checked' : '' ?>>
                            <?= e($allergenName) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="form__field">
                <label class="form__label" for="daily_budget">Daily food budget (som)</label>
                <input class="form__input" id="daily_budget" name="daily_budget" type="number" min="0" max="5000" step="10" value="<?= e((string) ($old['daily_budget'] ?? '0')) ?>" required>
                <p class="form__hint">Use 0 if you only eat the free cafeteria line.</p>
            </div>
        </div>
    </section>

    <div class="btn-row onboarding-nav">
        <button class="btn btn--ghost" id="onboarding-back" type="button" hidden>Back</button>
        <button class="btn btn--primary" id="onboarding-next" type="button">Next</button>
        <button class="btn btn--primary" id="onboarding-finish" type="submit" hidden>Finish</button>
    </div>
</form>
<script src="<?= e(url('/assets/js/onboarding.js')) ?>"></script>
