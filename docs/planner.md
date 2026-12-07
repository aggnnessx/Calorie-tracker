# Meal planner

One page for the next milestone. The planner suggests a combination of dishes from the published menu that fits what the student still has left to eat.

## Inputs

- Signed-in student, with onboarding finished.
- Date. Default is today. Only a published menu is eligible.
- Latest `nutrition_goals` row: calories, protein, carbs, fat.
- Foods already logged that day. Until the diary exists, eaten is 0, so remaining equals the goal.
- Remaining = goal − eaten, never below 0.
- Profile allergens from `user_allergens`.
- Optional daily budget in som. The field is on the profile form and is not stored yet, so the first version can ignore budget or treat a blank budget as “no limit”.

## Filters

A dish is dropped before scoring when any of these are true:

- It is not on the published menu for that date, or `is_available` is 0.
- Its category was unchecked by the student.
- It contains an allergen on the student’s profile. The menu can already hide these; the planner uses the same rule and does not offer a “show anyway” path.
- Its day price is above the remaining budget, once a budget is stored.
- One portion already exceeds the remaining calories. Smaller portions can be a later option. The first version uses one cafeteria portion.

## Scoring

Score each dish, then pick a small set (up to 4) whose portions sum to at most the remaining calories and budget. The cap and the goal weights live in `config/planner.php`. The default weights are protein 0.5, calories 0.3, and price 0.2.

For one dish:

- Protein fit: `min(protein, protein remaining) / protein remaining` when protein remaining is above 0, else 0.
- Calorie fit: `1 − (dish calories / remaining calories)`. A dish that uses almost all remaining calories scores lower here so a side can still fit.
- Price fit: `1 − (day price / remaining budget)` when a budget exists, else 0.5.
- Score = `protein weight × protein fit + calorie weight × calorie fit + price weight × price fit`.

The combination is greedy: the highest-scoring dish, then the next dishes that still fit in the leftover calories and budget, stopping at 4. A later dish that no longer fits is skipped. Ties go to the higher protein, then the lower price, then the name.

The result shows each dish, the day price, the four macros, and the leftover calories and protein. It does not save a meal. Saving stays on the diary.

`POST /api/planner/generate` returns three plates when the menu can fill them: best match (the weighted score), cheapest (lowest day price first), and highest protein. Each plate has its dishes, total calories, protein, carbs, fat, price, and a short reason. A blank budget means no limit. The endpoint explains four empty cases instead of inventing a plate: no published menu, no calorie target, no calories left (remaining calories are 0 or less), and a budget that is lower than every dish that would otherwise fit.

`POST /api/planner/log` writes every dish on a chosen plate into one diary meal. It checks again that each dish is still on the published menu, and it saves the whole plate in one transaction.
