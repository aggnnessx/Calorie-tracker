# Planner algorithm

The planner builds a plate from the published cafeteria menu. It does not invent foods, and it does not save anything until the student presses **Log this meal**.

## What it reads

- The signed-in student. Every query uses that session id.
- A date. The page uses today.
- The latest `nutrition_goals` row. Without one, the planner asks the student to finish the plan.
- What the diary already stored that day. Remaining calories and protein are the goal minus what was eaten, and never below zero.
- Allergens on `user_allergens`.
- Optional calories and budget from the form. A blank calorie field uses the diary remaining. A blank budget means no price limit.

## What it drops

A dish is ignored when any of these are true:

- The day’s menu is not published, or `is_available` is 0.
- One of its allergens is on the student’s profile.
- One cafeteria portion has more calories than the calories still left.
- A budget was given and the day price is above that budget.

Ties at the boundary stay. A dish that costs exactly the budget, or uses exactly the calories left, is kept.

## How a plate is scored

The weights live in `config/planner.php`. The defaults are protein 0.5, calories 0.3, and price 0.2. A plate holds at most four dishes.

For one dish:

- Protein fit is `min(dish protein, protein left) / protein left` when protein is still left, otherwise 0.
- Calorie fit is `1 - (dish calories / calories left)`. A dish that uses almost every calorie scores lower here, so a side can still fit.
- Price fit is `1 - (day price / budget)` when a budget exists, otherwise 0.5.
- Score is `0.5 × protein fit + 0.3 × calorie fit + 0.2 × price fit`, using the configured weights.

The best-match plate is greedy. Sort by score, then take the first dish that still fits the calories and budget left, and repeat until four dishes are chosen or nothing else fits. If two dishes score the same, the one with more protein wins, then the cheaper one, then the name.

## The three results

`POST /api/planner/generate` returns three plates when the menu can fill them:

| Kind | How it is built |
|---|---|
| Best match | The weighted score above |
| Cheapest | Sort by day price ascending, then the same greedy fill |
| Highest protein | Sort by protein descending, then the same greedy fill |

Each plate includes the dishes, the total calories, protein, carbs, fat, and price, and a one-line reason.

When nothing can be planned, `results` is empty and `message` is one of:

- The cafeteria has not published a menu for this day.
- Set a calorie target before planning a plate.
- You have no calories left today.
- Nothing on today’s menu fits the calories you have left.
- Nothing on today’s menu fits the budget you have left.

## Logging a plate

`POST /api/planner/log` writes the chosen dish ids into one meal at one portion each. It opens a transaction, checks again that every dish is still published and available, and rolls the whole plate back if any dish fails. The diary line copies the name, calories, macros, and day price at that moment.
