<?php

declare(strict_types=1);

$code = (string) ($code ?? '404');
$heading = (string) ($heading ?? 'Page not found');
$message = (string) ($message ?? 'That address is not part of the tracker.');
$link = (string) ($link ?? '/');
$linkLabel = (string) ($linkLabel ?? 'Back to the menu');
?>
<section class="error-page">
    <p class="error-page__code"><?= e($code) ?></p>
    <h1 class="page-title"><?= e($heading) ?></h1>
    <p class="lead"><?= e($message) ?></p>
    <div class="hero__actions">
        <a class="btn btn--primary" href="<?= e(url($link)) ?>"><?= e($linkLabel) ?></a>
    </div>
</section>
