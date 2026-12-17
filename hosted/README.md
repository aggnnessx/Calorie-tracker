# Cafeteria tracker demo

This folder is the hosted copy of UCA Calorie Tracker. The course project in the repository root stays plain PHP and MySQL.

The demo uses the same 27 dishes, meal slots, Mifflin–St Jeor targets, and two planner plates. Each signed-in viewer gets their own diary, plan, and weight log. There is no campus password.

Locally, with no database URL, it uses a file in `.pglite/`. On Grok Build it uses the Postgres database declared in `cursor-app.json`.

```bash
npm install
npm test
npm run dev
```
