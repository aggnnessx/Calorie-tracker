<?php

declare(strict_types=1);

$query = (string) ($query ?? '');
$foods = $foods ?? [];
?>
<section class="hero">
    <div class="hero__copy">
        <p class="eyebrow">Staff</p>
        <h1 class="page-title">Foods</h1>
        <p class="lead">Search the catalog, then add a dish or change its numbers. Photos stay on the default plate for now.</p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="<?= e(url('/admin/foods/new')) ?>">Add food</a>
        </div>
    </div>
</section>

<form class="card" action="<?= e(url('/admin/foods')) ?>" method="get">
    <div class="form__row">
        <div class="form__field">
            <label class="form__label" for="q">Search</label>
            <input class="form__input" id="q" name="q" type="search" value="<?= e($query) ?>" placeholder="Name or description">
        </div>
        <div class="form__field form__field--action">
            <button class="btn btn--primary" type="submit">Search</button>
        </div>
    </div>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Portion</th>
                <th>kcal</th>
                <th>Protein</th>
                <th>Price</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($foods === []): ?>
                <tr>
                    <td colspan="7">No foods match that search.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($foods as $food): ?>
                <tr>
                    <td><?= e((string) $food['name']) ?></td>
                    <td><?= e((string) $food['category_name']) ?></td>
                    <td><?= e((string) $food['portion_label']) ?></td>
                    <td><?= e((string) $food['calories']) ?></td>
                    <td><?= e((string) $food['protein_g']) ?> g</td>
                    <td><?= e((string) $food['base_price']) ?></td>
                    <td><a href="<?= e(url('/admin/foods/edit?id=' . (int) $food['id'])) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
