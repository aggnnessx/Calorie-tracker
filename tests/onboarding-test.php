<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/onboarding';
$_SERVER['REQUEST_METHOD'] = 'GET';

require ROOT_PATH . '/app/bootstrap.php';

use App\Controllers\PageController;
use App\Core\View;

function assert_contains(string $haystack, string $needle, string $label): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "FAIL {$label}: missing {$needle}\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

$html = View::make('onboarding.php', [
    'title' => 'Onboarding',
    'currentNav' => 'onboarding',
    'allergens' => ['Gluten', 'Milk', 'Eggs', 'Fish', 'Peanuts', 'Soy', 'Sesame', 'Mustard'],
]);

assert_contains($html, 'data-step="1"', 'body step');
assert_contains($html, 'data-step="2"', 'activity step');
assert_contains($html, 'data-step="3"', 'allergy step');
assert_contains($html, 'name="gender"', 'gender field');
assert_contains($html, 'name="birth_date"', 'birth date field');
assert_contains($html, 'name="height_cm"', 'height field');
assert_contains($html, 'name="weight_kg"', 'weight field');
assert_contains($html, 'name="activity_level"', 'activity field');
assert_contains($html, 'name="fitness_goal"', 'goal field');
assert_contains($html, 'name="allergens[]"', 'allergen field');
assert_contains($html, 'name="daily_budget"', 'budget field');
assert_contains($html, 'id="onboarding-next"', 'next button');
assert_contains($html, 'id="onboarding-back"', 'back button');
assert_contains($html, 'onboarding.js', 'step script');
assert_contains($html, 'Nothing is saved yet', 'unsaved notice');

$routes = (string) file_get_contents(ROOT_PATH . '/public/index.php');
assert_contains($routes, "get('/onboarding'", 'onboarding route');
if (str_contains($routes, "post('/onboarding'")) {
    fwrite(STDERR, "FAIL onboarding must not save yet\n");
    exit(1);
}
echo "PASS onboarding has no save route\n";

$controller = new PageController();
assert_contains(get_class($controller), 'PageController', 'controller loads');

echo "All onboarding checks passed\n";
