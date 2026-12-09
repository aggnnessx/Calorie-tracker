<?php

declare(strict_types=1);

$appName = $appName ?? ($_ENV['APP_NAME'] ?? 'UCA Calorie Tracker');
$signedIn = \App\Services\AuthService::check();
?>
<footer class="footer">
    <div class="container footer__grid">
        <div>
            <p class="footer__brand"><?= e($appName) ?></p>
            <p class="footer__note">Each menu card shows one cafeteria serving. This tracker counts the energy and macros from the dishes you log.</p>
        </div>
        <ul class="footer__links">
            <li><a href="<?= e(url('/')) ?>">Menu</a></li>
            <li><a href="<?= e(url('/diary')) ?>">Diary</a></li>
            <li><a href="<?= e(url('/goals')) ?>">Goals</a></li>
            <li><a href="<?= e(url('/weight')) ?>">Weight</a></li>
            <?php if ($signedIn): ?>
                <li><a href="<?= e(url('/dashboard')) ?>">Dashboard</a></li>
            <?php else: ?>
                <li><a href="<?= e(url('/login')) ?>">Sign in</a></li>
            <?php endif; ?>
        </ul>
    </div>
</footer>
