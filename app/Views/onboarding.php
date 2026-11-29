<?php

declare(strict_types=1);

$allergens = $allergens ?? [];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">First visit</p>
        <h1 class="page-title">Set up your plan</h1>
        <p class="lead">Three short steps. Nothing is stored until a later update.</p>
    </div>
    <p class="macro macro--feature" id="onboarding-step-label">1 / 3</p>
</section>

<form class="card card--feature" id="onboarding-form" action="<?= e(url('/onboarding')) ?>" method="get">
    <section class="step" data-step="1">
        <h2 class="card__title">Body</h2>
        <p class="card__text">Used later for BMR and a safe calorie floor.</p>
        <div class="form">
            <fieldset class="form__field">
                <legend class="form__label">Gender</legend>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="gender" value="female" required>
                        Female
                    </label>
                    <label class="choice">
                        <input type="radio" name="gender" value="male" required>
                        Male
                    </label>
                </div>
            </fieldset>
            <div class="form__row">
                <div class="form__field">
                    <label class="form__label" for="birth_date">Birth date</label>
                    <input class="form__input" id="birth_date" name="birth_date" type="date" required>
                </div>
                <div class="form__field">
                    <label class="form__label" for="height_cm">Height (cm)</label>
                    <input class="form__input" id="height_cm" name="height_cm" type="number" min="100" max="250" step="1" required>
                </div>
                <div class="form__field">
                    <label class="form__label" for="weight_kg">Weight (kg)</label>
                    <input class="form__input" id="weight_kg" name="weight_kg" type="number" min="25" max="300" step="0.1" required>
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
                    <label class="choice"><input type="radio" name="activity_level" value="sedentary" required> Sedentary</label>
                    <label class="choice"><input type="radio" name="activity_level" value="light" required> Light</label>
                    <label class="choice"><input type="radio" name="activity_level" value="moderate" required> Moderate</label>
                    <label class="choice"><input type="radio" name="activity_level" value="active" required> Active</label>
                    <label class="choice"><input type="radio" name="activity_level" value="very_active" required> Very active</label>
                </div>
            </fieldset>
            <fieldset class="form__field">
                <legend class="form__label">Goal</legend>
                <div class="choice-grid">
                    <label class="choice"><input type="radio" name="fitness_goal" value="weight_loss" required> Weight loss</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="maintenance" required> Maintenance</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="weight_gain" required> Weight gain</label>
                    <label class="choice"><input type="radio" name="fitness_goal" value="muscle_gain" required> Muscle gain</label>
                </div>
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
                        <label class="choice">
                            <input type="checkbox" name="allergens[]" value="<?= e($allergen) ?>">
                            <?= e($allergen) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="form__field">
                <label class="form__label" for="daily_budget">Daily food budget (som)</label>
                <input class="form__input" id="daily_budget" name="daily_budget" type="number" min="0" max="5000" step="10" value="0" required>
                <p class="form__hint">Use 0 if you only eat the free cafeteria line.</p>
            </div>
            <p class="form__hint" id="onboarding-note" hidden>Nothing is saved yet. These answers stay in the form until saving is added.</p>
        </div>
    </section>

    <div class="btn-row onboarding-nav">
        <button class="btn btn--ghost" id="onboarding-back" type="button" hidden>Back</button>
        <button class="btn btn--primary" id="onboarding-next" type="button">Next</button>
        <button class="btn btn--primary" id="onboarding-finish" type="button" hidden>Finish</button>
    </div>
</form>
<script src="<?= e(url('/assets/js/onboarding.js')) ?>"></script>
