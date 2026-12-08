# Software requirements

UCA Calorie Tracker helps a student eat from the campus cafeteria without guessing. Staff publish a menu. Students log meals, watch the calories they have left, and can ask for a plate that fits.

## Users

- **Student.** Creates an account, finishes a short plan, uses the menu, diary, planner, goals, and weight log.
- **Cafeteria staff.** The `admin` role. Edits foods and publishes each day’s menu. An admin does not go through onboarding.
- **Guest.** Can read the published menu and one dish. Saving a meal or opening the diary requires a sign-in.

## Functional requirements

1. A student registers with name, email, and a password of 8 to 200 characters, then signs in. The session cookie is HttpOnly and SameSite=Lax.
2. Onboarding asks for sex, birth date, height, weight, activity, goal, and an optional daily budget. The app stores a Mifflin–St Jeor target and the matching protein, carbs, and fat. Age must be 14–80, weight 25–300 kg, height 100–250 cm.
3. Staff keep a food catalog (name, portion, calories, macros, price, allergens) and a menu per date. Students see a dish only after that day is published and the dish is still available.
4. A student adds a published dish to breakfast, lunch, dinner, or a snack. The line stores the name, calories, macros, and price from that moment. Later edits to the catalog do not change the line. Servings are the fixed list from a quarter portion to three portions.
5. The dashboard shows eaten, the target, and what is left for today. The diary shows one date at a time.
6. The planner builds up to three plates from today’s published menu: best match, cheapest, and highest protein. The student can log one plate into a meal. See [the algorithm](planner.md).
7. The weight page records a weigh-in for a date and lists the history. Saving a weight that is the latest one recalculates today’s calorie and macro targets from the profile and that weight.
8. The statistics page shows calories eaten for the last seven days and a line for the current calorie target.
9. A student cannot read or change another student’s diary, goals, profile, or weight. Staff screens return 403 for a student. An unknown address returns 404.

## Data rules

- Prices are in som. The daily budget on the profile form is checked (0–5000) and is not a separate stored column; the planner budget is typed on the planner form.
- Food names are at most 120 characters. Emails are at most 190. Those match the table columns.
- Diary and planner writes re-check that the dish is on the published menu.

## Not in this version

- Favorite dishes.
- Uploading a photo for a food. Every dish uses the default picture.
- A native phone app. The site is the phone screen.
