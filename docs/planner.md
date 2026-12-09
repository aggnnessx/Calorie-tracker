# Planner algorithm

The planner builds a plate from the cafeteria catalog. Every active dish is available. It does not invent foods, and it does not save anything until the student presses **Log this meal**.

## What it reads

- The signed-in student. Every query uses that session id.
- A date. The page uses today. The date chooses the diary day, not which dishes exist.
- The latest `nutrition_goals` row. Without one, the planner asks the student to finish the plan.
- What the diary already stored that day. Remaining calories and protein are the goal minus what was eaten, and never below zero.
- Allergens on `user_allergens`.
- Optional calories from the form. A blank calorie field uses the diary remaining.

## What it drops

A dish is ignored when any of these are true:

- It is not active in the catalog.
- It is not served at the meal selected on the form.
- One of its allergens is on the student’s profile.
- One cafeteria portion has more calories than the calories still left.

A dish that uses exactly the calories left is kept.

## How a plate is scored

The weights live in `config/planner.php`. The defaults are protein 0.6 and calories 0.4. A plate holds at most four dishes.

For one dish:

- Protein fit is `min(dish protein, protein left) / protein left` when protein is still left, otherwise 0.
- Calorie fit is `1 - (dish calories / calories left)`. A dish that uses almost every calorie scores lower here, so a side can still fit.
- Score is `0.6 × protein fit + 0.4 × calorie fit`, using the configured weights.

The best-match plate is greedy. Sort by score, then take the first dish that still fits the calories left, and repeat until four dishes are chosen or nothing else fits. If two dishes score the same, the one with more protein wins, then the one with fewer calories, then the name.

## The two results

`POST /api/planner/generate` returns two plates when the catalog can fill them:

| Kind | How it is built |
|---|---|
| Best match | The weighted score above |
| Highest protein | Sort by protein descending, then calories ascending, then the same greedy fill |

Each plate includes the dishes, the total calories, protein, carbs, and fat, and a one-line reason.

When nothing can be planned, `results` is empty and `message` is one of:

- The cafeteria catalog has no dishes.
- Set a calorie target before planning a plate.
- You have no calories left today.
- Nothing in the cafeteria catalog fits the calories you have left.

A `budget` field is rejected. The planner does not take one.

## Logging a plate

`POST /api/planner/log` writes the chosen dish ids into one meal at one portion each. It opens a transaction, checks again that every dish is still active and served at that meal, and rolls the whole plate back if any dish fails. The diary line copies the name, calories, and macros at that moment.
