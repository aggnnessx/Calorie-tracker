<?php

declare(strict_types=1);

/**
 * Which meals a category is served at. Saving a food rewrites its slots from this map.
 *
 * @return array<string, list<string>>
 */
return [
    'Breakfast' => ['breakfast'],
    'Soup' => ['lunch', 'dinner'],
    'Main' => ['lunch', 'dinner'],
    'Salad' => ['lunch', 'dinner', 'snack'],
    'Side' => ['lunch', 'dinner'],
    'Bread' => ['breakfast', 'lunch', 'dinner', 'snack'],
    'Drink' => ['breakfast', 'lunch', 'dinner', 'snack'],
    'Dessert' => ['breakfast', 'lunch', 'dinner', 'snack'],
];
