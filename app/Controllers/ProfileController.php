<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\FoodRepository;
use App\Repositories\GoalRepository;
use App\Repositories\ProfileRepository;
use App\Services\AuthService;
use App\Services\NutritionCalculator;
use InvalidArgumentException;
use Throwable;

final class ProfileController
{
    /** @var list<string> */
    private const ACTIVITIES = ['sedentary', 'light', 'moderate', 'active', 'very_active'];

    /** @var list<string> */
    private const GOALS = ['weight_loss', 'maintenance', 'weight_gain', 'muscle_gain'];

    public function showOnboarding(): void
    {
        if (!AuthService::needsOnboarding()) {
            redirect('/profile');
        }

        $this->renderOnboarding();
    }

    public function saveOnboarding(): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $result = $this->saveForUser($userId, $_POST);
        if (!$result['ok']) {
            $this->renderOnboarding($result['errors'], $result['old']);
            return;
        }

        Session::flash('success', 'Your plan is saved.');
        redirect('/onboarding/done');
    }

    public function done(): void
    {
        $user = AuthService::user();
        $goal = GoalRepository::make()->latest((int) ($user['id'] ?? 0));
        if ($goal === null) {
            redirect('/onboarding');
        }

        View::render('onboarding-done.php', [
            'title' => 'Your targets',
            'currentNav' => 'onboarding',
            'goal' => $goal,
        ]);
    }

    public function showProfile(): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $profiles = ProfileRepository::make();
        $profile = $profiles->find($userId);
        $weight = $profiles->latestWeight($userId);

        $this->renderProfile([
            'gender' => (string) ($profile['gender'] ?? ''),
            'birth_date' => (string) ($profile['birth_date'] ?? ''),
            'height_cm' => (string) ($profile['height_cm'] ?? ''),
            'weight_kg' => $weight === null ? '' : (string) $weight,
            'activity_level' => (string) ($profile['activity_level'] ?? ''),
            'fitness_goal' => (string) ($profile['fitness_goal'] ?? ''),
            'allergens' => array_map('strval', $profiles->allergenIds($userId)),
            'daily_budget' => '0',
        ], [], GoalRepository::make()->latest($userId));
    }

    public function saveProfile(): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $result = $this->saveForUser($userId, $_POST);
        if (!$result['ok']) {
            $this->renderProfile($result['old'], $result['errors'], GoalRepository::make()->latest($userId));
            return;
        }

        Session::flash('success', 'Your targets were recalculated.');
        redirect('/profile');
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>, old: array<string, mixed>, plan: array<string, int>}
     */
    public function saveForUser(int $userId, array $input): array
    {
        $validator = new Validator($input);
        $validator
            ->required('gender', 'Gender')
            ->enum('gender', ['male', 'female'])
            ->required('birth_date', 'Birth date')
            ->required('height_cm', 'Height')
            ->range('height_cm', 100, 250)
            ->required('weight_kg', 'Weight')
            ->range('weight_kg', 25, 300)
            ->required('activity_level', 'Activity')
            ->enum('activity_level', self::ACTIVITIES)
            ->required('fitness_goal', 'Goal')
            ->enum('fitness_goal', self::GOALS)
            ->range('daily_budget', 0, 5000);

        $today = date('Y-m-d');
        $age = null;
        if ($validator->value('birth_date') !== '') {
            try {
                $age = NutritionCalculator::ageFromBirthDate($validator->value('birth_date'), $today);
                if ($age < 14 || $age > 80) {
                    $validator->addError('birth_date', 'Age must be between 14 and 80.');
                }
            } catch (InvalidArgumentException) {
                $validator->addError('birth_date', 'Enter a real birth date.');
            }
        }

        $foods = FoodRepository::make();
        $knownIds = array_map(static fn (array $row): int => $row['id'], $foods->allergens());
        $picked = $this->allergenIds($input, $knownIds);
        $old = $this->oldInput($input, $picked);

        if ($validator->fails() || $age === null) {
            return ['ok' => false, 'errors' => $validator->errors(), 'old' => $old, 'plan' => []];
        }

        $plan = NutritionCalculator::plan(
            $validator->value('gender'),
            (float) $validator->value('weight_kg'),
            (float) $validator->value('height_cm'),
            $age,
            $validator->value('activity_level'),
            $validator->value('fitness_goal')
        );

        $profiles = ProfileRepository::make();
        $pdo = $profiles->pdo();
        $pdo->beginTransaction();
        try {
            $profiles->saveProfile(
                $userId,
                $validator->value('birth_date'),
                $validator->value('gender'),
                (int) $validator->value('height_cm'),
                $validator->value('activity_level'),
                $validator->value('fitness_goal')
            );
            $profiles->replaceAllergens($userId, $picked);
            $profiles->saveWeight($userId, $today, (float) $validator->value('weight_kg'));
            GoalRepository::make()->save($userId, $validator->value('fitness_goal'), $plan, $today);
            $profiles->markOnboardingDone($userId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'errors' => [], 'old' => $old, 'plan' => $plan];
    }

    /** @param array<string, string> $errors @param array<string, mixed> $old */
    private function renderOnboarding(array $errors = [], array $old = []): void
    {
        View::render('onboarding.php', [
            'title' => 'Onboarding',
            'currentNav' => 'onboarding',
            'allergens' => FoodRepository::make()->allergens(),
            'errors' => $errors,
            'old' => $old,
            'startStep' => $this->startStep($errors),
        ]);
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $goal
     */
    private function renderProfile(array $old, array $errors, ?array $goal): void
    {
        View::render('profile.php', [
            'title' => 'Profile',
            'currentNav' => 'profile',
            'allergens' => FoodRepository::make()->allergens(),
            'errors' => $errors,
            'old' => $old,
            'goal' => $goal,
        ]);
    }

    /** @param array<string, string> $errors */
    private function startStep(array $errors): int
    {
        foreach (['activity_level', 'fitness_goal'] as $field) {
            if (isset($errors[$field])) {
                return 2;
            }
        }
        foreach (['gender', 'birth_date', 'height_cm', 'weight_kg'] as $field) {
            if (isset($errors[$field])) {
                return 1;
            }
        }

        return 1;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<int> $knownIds
     * @return list<int>
     */
    private function allergenIds(array $input, array $knownIds): array
    {
        $raw = $input['allergens'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if (in_array($id, $knownIds, true)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array<string, mixed> $input
     * @param list<int> $allergenIds
     * @return array<string, mixed>
     */
    private function oldInput(array $input, array $allergenIds): array
    {
        $validator = new Validator($input);

        return [
            'gender' => $validator->value('gender'),
            'birth_date' => $validator->value('birth_date'),
            'height_cm' => $validator->value('height_cm'),
            'weight_kg' => $validator->value('weight_kg'),
            'activity_level' => $validator->value('activity_level'),
            'fitness_goal' => $validator->value('fitness_goal'),
            'daily_budget' => $validator->value('daily_budget') === '' ? '0' : $validator->value('daily_budget'),
            'allergens' => array_map('strval', $allergenIds),
        ];
    }
}
