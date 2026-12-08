# Version 1.0

8 December 2026.

## develop and main

`develop` was still at `v0.1` (`628e224`, “Switch the app to white and orange and mark milestone 1.”). That commit is not an ancestor of `main`. The same redesign, and everything after it, already reached `main` through pull requests: the diary, the planner, the security fixes, the weight log, and the weekly chart.

Merging that old tree in the normal way conflicts, and keeping `develop`’s copies would drop those later fixes. This release merges `develop` with `main`’s tree kept, so the history records the merge and the running app stays the finished one.

## Fresh install

Checked from a clean copy of the project folder. The database was dropped first so MySQL looked like a first install. The only install commands were the ones in the README:

```bash
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
php -S 127.0.0.1:8080 -t public public/index.php
```

Signing in as `nargiza@uca.edu` / `student123` opened the dashboard at 2147 kcal, and today’s menu included Lagman. The README was enough. One sentence was added for a second install on a machine that already has `uca_nutrition`: drop that database before running the two `mysql` commands again.

## Regression

Three new accounts, one each for weight loss, maintenance, and muscle gain. Register, onboarding, a published dish, the diary total, the calories still open, the planner, the seven-day chart, and a weigh-in all passed. One student cannot delete another student’s diary line. A weigh-in changes only that student’s target. No product bug turned up, so this release does not change how the app behaves.

## Demo

The rehearsal script is [docs/demo.md](demo.md). One full pass registered Demo Student, saved a maintenance target of 2116 kcal, opened today’s menu, planned a lunch inside 400 som, and logged it. The diary and the dashboard both showed 1220 kcal eaten and 896 kcal left.

The tag `v1.0` points at this release.
