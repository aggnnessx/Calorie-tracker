import type { Meal } from "./format";

export const MEAL_SLOTS: Record<string, Meal[]> = {
  Breakfast: ["breakfast"],
  Soup: ["lunch", "dinner"],
  Main: ["lunch", "dinner"],
  Salad: ["lunch", "dinner", "snack"],
  Side: ["lunch", "dinner"],
  Bread: ["breakfast", "lunch", "dinner", "snack"],
  Drink: ["breakfast", "lunch", "dinner", "snack"],
  Dessert: ["breakfast", "lunch", "dinner", "snack"],
};
