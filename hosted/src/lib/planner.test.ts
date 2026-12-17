import assert from "node:assert/strict";
import { test } from "node:test";
import { explainPlates, type PlannerFood } from "./planner.ts";

const foods: PlannerFood[] = [
  { id: 1, name: "Black tea", calories: 2, protein_g: 0, carbs_g: 0.5, fat_g: 0, allergen_ids: [], is_available: true },
  { id: 2, name: "Grilled chicken", calories: 300, protein_g: 42, carbs_g: 0, fat_g: 14, allergen_ids: [], is_available: true },
  { id: 3, name: "Plov", calories: 540, protein_g: 20, carbs_g: 68, fat_g: 20, allergen_ids: [], is_available: true },
  { id: 4, name: "Apple", calories: 80, protein_g: 0.3, carbs_g: 19, fat_g: 0.2, allergen_ids: [], is_available: true },
  { id: 5, name: "Oatmeal with milk", calories: 190, protein_g: 7, carbs_g: 28, fat_g: 5, allergen_ids: [2], is_available: true },
];

test("best match and highest protein stay inside the calories left", () => {
  const result = explainPlates(true, foods, { remaining_calories: 800, remaining_protein: 40, allergen_ids: [2] });
  assert.equal(result.message, "");
  assert.deepEqual(result.results.map((plate) => plate.items.map((item) => item.name)), [
    ["Grilled chicken", "Black tea", "Apple"],
    ["Grilled chicken", "Apple", "Black tea"],
  ]);
  assert.equal(result.results[0].items.some((item) => item.name === "Oatmeal with milk"), false);
  assert.ok(result.results[1].totals.protein_g >= result.results[0].totals.protein_g);
});

test("a breakfast list without plov cannot plan plov", () => {
  const breakfast = foods.filter((food) => food.name !== "Plov" && food.name !== "Grilled chicken");
  const result = explainPlates(true, breakfast, { remaining_calories: 500, remaining_protein: 20, allergen_ids: [] });
  const names = result.results.flatMap((plate) => plate.items.map((item) => item.name));
  assert.equal(names.includes("Plov"), false);
});
