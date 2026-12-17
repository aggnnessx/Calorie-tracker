# Cafeteria tracker demo

This folder is the hosted copy of UCA Calorie Tracker. The course project in the repository root stays plain PHP and MySQL.

The site uses the same 27 dishes, meal slots, Mifflin–St Jeor targets, and two planner plates. Anyone can open the menu. A student registers, saves a plan, and keeps a diary. Catalog edits belong to the address in `CAFETERIA_ADMIN_EMAIL`. Every other account is a student. When that address is empty, nobody can edit foods.

Locally, with no database URL, it uses a file in `.pglite/`. On Grok Build it uses the Postgres database declared in `cursor-app.json`.

```bash
npm install
npm test
npm run dev
```
