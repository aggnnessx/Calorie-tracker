<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\WeightService;

final class WeightController
{
    public function show(): void
    {
        $this->render();
    }

    public function save(): void
    {
        $user = AuthService::user();
        $result = WeightService::make()->add(
            (int) ($user['id'] ?? 0),
            (string) ($_POST['log_date'] ?? ''),
            (string) ($_POST['weight_kg'] ?? '')
        );
        if (!$result['ok']) {
            $this->render($result['errors'], [
                'log_date' => (string) ($_POST['log_date'] ?? ''),
                'weight_kg' => (string) ($_POST['weight_kg'] ?? ''),
            ]);
            return;
        }

        $message = $result['calories'] === null
            ? 'Weigh-in saved.'
            : 'Weigh-in saved. Today’s target is now ' . $result['calories'] . ' kcal.';
        Session::flash('success', $message);
        redirect('/weight');
    }

    /** @param array<string, string> $errors @param array<string, string> $old */
    private function render(array $errors = [], array $old = []): void
    {
        $user = AuthService::user();
        $userId = (int) ($user['id'] ?? 0);
        $history = WeightService::make()->history($userId);
        $latest = $history === [] ? null : $history[array_key_last($history)]['weight_kg'];

        View::render('weight.php', [
            'title' => 'Weight',
            'currentNav' => 'weight',
            'history' => $history,
            'latest' => $latest,
            'errors' => $errors,
            'old' => $old,
            'today' => date('Y-m-d'),
        ]);
    }
}
