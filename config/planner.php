<?php

declare(strict_types=1);

// Goal weights for planner step 2. They must add up to 1.
return [
    'max_items' => 4,
    'weights' => [
        'protein' => 0.5,
        'calories' => 0.3,
        'price' => 0.2,
    ],
];
