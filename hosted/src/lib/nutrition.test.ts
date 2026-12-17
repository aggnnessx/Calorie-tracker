import assert from "node:assert/strict";
import { test } from "node:test";
import { plan } from "./nutrition.ts";

test("Nargiza maintenance target matches the course calculator", () => {
  const result = plan("female", 62, 165, 21, "moderate", "maintenance");
  assert.deepEqual(result, {
    bmr: 1385,
    tdee: 2147,
    calories: 2147,
    protein_g: 87,
    carbs_g: 315,
    fat_g: 60,
  });
});

test("the female calorie floor holds a large deficit", () => {
  const result = plan("female", 50, 160, 30, "sedentary", "weight_loss");
  assert.equal(result.calories, 1200);
});
