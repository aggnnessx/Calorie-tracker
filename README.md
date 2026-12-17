# UCA Calorie Tracker

A campus cafeteria tracker for students. The cafeteria catalog shows a picture, calories, and macros for every active dish. Breakfast, lunch, dinner, and snack each list only the dishes served then. A student logs what they ate, sees what is left, and can ask the planner for a plate that fits.

Plain PHP 8.3 and MySQL. No Composer.

## Install

1. Install PHP 8.3 with `pdo_mysql` and `mbstring`, plus MySQL or MariaDB. XAMPP or Laragon is enough.
2. Create the database and the demo data:

```bash
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
```

These commands create `uca_nutrition`. If that database is already on the machine, drop it before you run them again.

If the database already has the older tables and you want to keep the rows, run `database/migrate_free_menu.sql` once instead of dropping it. That file removes the price columns and the daily menu tables. A database that already has the free catalog also needs `database/migrate_meal_photos.sql` once, which adds meal slots and picture paths. If those paths still end in `.svg`, run `database/migrate_food_photos.sql` once. It only switches the 27 seeded pictures to JPEG files.

`config/database.php` uses host `127.0.0.1`, database `uca_nutrition`, user `root`, and an empty password. Change that file if your MySQL user is different.

3. Serve the `public` folder. The front controller is `public/index.php`.

Built-in server, from the project folder:

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

On Laragon or XAMPP, point the vhost document root at `public`, or open the site through the `public` folder. Links use that folder automatically.

## Demo accounts

| Email | Password | What you can do |
|---|---|---|
| admin@uca.edu | admin123 | Food catalog |
| aida@uca.edu | student123 | New student. Sign-in opens onboarding |
| bekzat@uca.edu | student123 | Same as Aida, a second unfinished student |
| nargiza@uca.edu | student123 | Plan already saved, weight log, and seven days of meals |

Nargiza is allergic to milk. Her maintenance target is 2147 kcal at 62 kg.

## Where to read more

- [Requirements](docs/srs.md)
- [Database diagram](docs/erd.md)
- [Use cases, planner activity, and sequences](docs/diagrams.md)
- [HTTP API](docs/api.md)
- [Planner algorithm](docs/planner.md)
- [Security checklist](docs/security-review.md)
- [Version 1.0](docs/release.md)
- [Demo script](docs/demo.md)

## Hosted demo

`hosted/` is a Node copy for Grok Build. It keeps the cafeteria catalog, diary, planner, and the same calorie formula, with Postgres and Grok Build sign-in. The PHP app in this repository is still the course project for Laragon or XAMPP.
