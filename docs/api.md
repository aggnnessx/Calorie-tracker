# HTTP API

The browser pages are normal form posts. The diary and the planner also accept JSON. Every POST, including JSON, needs the CSRF token from the session: a `_csrf` field, or the `X-CSRF-Token` header. A missing token on `/api/...` returns JSON with status 419. Other posts show the 419 page.

The signed-in user comes from the session. A request cannot name another student’s id.

## Pages

| Method | Path | Who | What it does |
|---|---|---|---|
| GET | `/?meal=&category=` | anyone | The active cafeteria catalog, optionally one meal |
| GET | `/food?id=` | anyone | One dish, with its calories and macros |
| GET, POST | `/login` | guest | Sign in |
| GET, POST | `/register` | guest | Create a student account |
| POST | `/logout` | signed in | End the session |
| GET, POST | `/onboarding` | signed in, not finished | Save body data and the first targets |
| GET, POST | `/profile` | student, finished | Edit the plan and recalculate targets |
| GET | `/dashboard` | student, finished | Eaten, target, remaining, today’s meals |
| GET | `/diary?date=` | student, finished | One day’s log |
| GET | `/goals` | student, finished | Saved calorie and macro targets |
| GET | `/weight` | student, finished | Weight history and chart |
| POST | `/weight` | student, finished | `log_date`, `weight_kg`. Saves the weigh-in and, when it is the latest, recalculates today’s targets |
| GET | `/stats` | student, finished | Last seven days of calories and the target line |
| GET | `/planner` | student, finished | Planner form |
| GET, POST | `/admin/foods` | admin | Search the catalog. POST is not used; save is below |
| POST | `/admin/foods/save` | admin | Create or update a food |

## Diary

Form posts redirect back to `/diary?date=`.

| Method | Path | Body | Success |
|---|---|---|---|
| POST | `/diary/add` | `date`, `meal_type`, `food_id`, `servings` | Flash “Added to your diary.” |
| POST | `/diary/update` | `date`, `item_id`, `servings` | Flash “Portion updated.” |
| POST | `/diary/delete` | `date`, `item_id` | Flash “Removed from your diary.” |

JSON twins. `meal_type` is `breakfast`, `lunch`, `dinner`, or `snack`. `servings` is one of `0.25`, `0.50`, `0.75`, `1.00`, `1.50`, `2.00`, `3.00`.

| Method | Path | JSON body | Success body |
|---|---|---|---|
| POST | `/api/diary/items` | `date`, `meal_type`, `food_id`, `servings` | `ok`, the saved line, day `totals`, `remaining` |
| POST | `/api/diary/items/update` | `date`, `item_id`, `servings` | same shape |
| POST | `/api/diary/items/delete` | `date`, `item_id` | same shape, without a line |

A bad meal, serving, a dish that is not active, or a dish that is not served at that meal returns 422 and `ok: false`. A saved line has no price and no picture path.

## Planner

| Method | Path | Body | Success |
|---|---|---|---|
| POST | `/api/planner/generate` | `date` optional, `calories` optional, `meal_type` | `ok`, `message`, `results` (up to two plates) |
| POST | `/api/planner/log` | `date`, `meal_type`, `food_ids` | `ok`, saved `ids`, `totals`, `remaining` |

A blank `calories` uses what the diary still has left. Calories must be from 0 to 20000. A `budget` field returns 422. Any other invalid value returns 422.

Each plate in `results` has `kind` (`best` or `protein`), `title`, `reason`, `items`, and `totals` (calories, protein, carbs, fat).

`message` is empty when there are plates. Otherwise it is one of: the catalog has no dishes, no calorie target, no calories left, or nothing fits the calories.
