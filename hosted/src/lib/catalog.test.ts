import assert from "node:assert/strict";
import { test } from "node:test";

test("the seeded catalog has 27 photos and breakfast hides plov", async () => {
  process.env.NODE_ENV = "production";
  const { sql } = await import("./db.ts");
  const count = await sql<{ count: number }>("select count(*)::int as count from food_items");
  assert.equal(Number(count[0].count), 27);
  const photos = await sql<{ image_path: string }>("select image_path from food_items");
  assert.equal(photos.every((row) => row.image_path.endsWith(".jpg")), true);
  const breakfast = await sql<{ name: string }>(
    `select f.name from food_items f
     join food_meal_slots s on s.food_item_id = f.id
     where s.meal_type = 'breakfast'`,
  );
  const names = breakfast.map((row) => row.name);
  assert.equal(names.includes("Buckwheat porridge"), true);
  assert.equal(names.includes("Fried eggs"), true);
  assert.equal(names.includes("Oatmeal with milk"), true);
  assert.equal(names.includes("Syrniki"), true);
  assert.equal(names.includes("Plov"), false);
  const lunch = await sql<{ name: string }>(
    `select f.name from food_items f
     join food_meal_slots s on s.food_item_id = f.id
     where s.meal_type = 'lunch'`,
  );
  const lunchNames = lunch.map((row) => row.name);
  assert.equal(lunchNames.includes("Borscht"), true);
  assert.equal(lunchNames.includes("Beef cutlet"), true);
  assert.equal(lunchNames.includes("Oatmeal with milk"), false);
});
