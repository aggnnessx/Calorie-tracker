<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;

final class OnboardingMiddleware
{
    public static function handle(): void
    {
        if (AuthService::needsOnboarding()) {
            redirect('/onboarding');
        }
    }

    public static function wrap(callable $handler): callable
    {
        return static function () use ($handler): void {
            AuthMiddleware::handle();
            self::handle();
            $handler();
        };
    }
}
