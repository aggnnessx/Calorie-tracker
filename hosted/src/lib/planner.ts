export type PlannerFood = {
  id: number;
  name: string;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  allergen_ids: number[];
  is_available: boolean;
  score?: number;
};

export type PlannerLimits = {
  allergen_ids?: number[];
  remaining_calories?: number;
  remaining_protein?: number;
};

export type PlateTotals = {
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
};

export type PlateItem = {
  id: number;
  name: string;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
};

export type Plate = {
  items: PlateItem[];
  totals: PlateTotals;
};

export type PlateResult = Plate & {
  kind: string;
  title: string;
  reason: string;
};

const MAX_ITEMS = 4;
const WEIGHTS = { protein: 0.6, calories: 0.4 };

function unit(value: number): number {
  return Math.max(0, Math.min(1, value));
}

function hitsAllergen(foodAllergens: number[], blocked: number[]): boolean {
  return foodAllergens.some((id) => blocked.includes(id));
}

export function filterFoods(foods: PlannerFood[], limits: PlannerLimits): PlannerFood[] {
  const blocked = (limits.allergen_ids ?? []).map((id) => Number(id));
  const remainingCalories = Number(limits.remaining_calories ?? 0);
  return foods.filter((food) => {
    if (!food.is_available) return false;
    if (hitsAllergen(food.allergen_ids, blocked)) return false;
    if (food.calories > remainingCalories) return false;
    return true;
  });
}

export function scoreFood(food: PlannerFood, limits: PlannerLimits): number {
  const proteinRemaining = Number(limits.remaining_protein ?? 0);
  const caloriesRemaining = Number(limits.remaining_calories ?? 0);
  const proteinFit = proteinRemaining > 0 ? Math.min(food.protein_g, proteinRemaining) / proteinRemaining : 0;
  const calorieFit = caloriesRemaining > 0 ? 1 - food.calories / caloriesRemaining : 0;
  const score = WEIGHTS.protein * unit(proteinFit) + WEIGHTS.calories * unit(calorieFit);
  return Math.round(score * 10000) / 10000;
}

function byBest(a: PlannerFood, b: PlannerFood): number {
  const byScore = (b.score ?? 0) - (a.score ?? 0);
  if (byScore !== 0) return byScore;
  if (b.protein_g !== a.protein_g) return b.protein_g - a.protein_g;
  if (a.calories !== b.calories) return a.calories - b.calories;
  return a.name.localeCompare(b.name);
}

function byProtein(a: PlannerFood, b: PlannerFood): number {
  if (b.protein_g !== a.protein_g) return b.protein_g - a.protein_g;
  if (a.calories !== b.calories) return a.calories - b.calories;
  return a.name.localeCompare(b.name);
}

function take(ranked: PlannerFood[], limits: PlannerLimits): { items: PlannerFood[]; totals: PlateTotals } {
  let leftCalories = Number(limits.remaining_calories ?? 0);
  const picked: PlannerFood[] = [];
  const totals = { calories: 0, protein_g: 0, carbs_g: 0, fat_g: 0 };
  for (const food of ranked) {
    if (picked.length >= MAX_ITEMS) break;
    if (food.calories > leftCalories) continue;
    picked.push(food);
    leftCalories -= food.calories;
    totals.calories += food.calories;
    totals.protein_g += food.protein_g;
    totals.carbs_g += food.carbs_g;
    totals.fat_g += food.fat_g;
  }
  return {
    items: picked,
    totals: {
      calories: round1(totals.calories),
      protein_g: round1(totals.protein_g),
      carbs_g: round1(totals.carbs_g),
      fat_g: round1(totals.fat_g),
    },
  };
}

function present(items: PlannerFood[], totals: PlateTotals): Plate {
  return {
    items: items.map((item) => ({
      id: item.id,
      name: item.name,
      calories: round1(item.calories),
      protein_g: round1(item.protein_g),
      carbs_g: round1(item.carbs_g),
      fat_g: round1(item.fat_g),
    })),
    totals,
  };
}

function joinNames(names: string[]): string {
  const kept = names.filter((name) => name !== "");
  if (kept.length === 0) return "This plate";
  if (kept.length === 1) return kept[0];
  if (kept.length === 2) return `${kept[0]} and ${kept[1]}`;
  const last = kept[kept.length - 1];
  return `${kept.slice(0, -1).join(", ")}, and ${last}`;
}

function round1(value: number): number {
  return Math.round(value * 10) / 10;
}

export const NO_MENU = "The cafeteria catalog has no dishes.";
export const NO_GOAL = "Set a calorie target before planning a plate.";
export const NO_CALORIES = "You have no calories left today.";
export const NO_FIT = "Nothing in the cafeteria catalog fits the calories you have left.";

export function explainPlates(hasGoal: boolean, foods: PlannerFood[], limits: PlannerLimits): { message: string; results: PlateResult[] } {
  if (foods.length === 0) return { message: NO_MENU, results: [] };
  if (!hasGoal) return { message: NO_GOAL, results: [] };
  if (Number(limits.remaining_calories ?? 0) <= 0) return { message: NO_CALORIES, results: [] };
  const eligible = filterFoods(foods, limits);
  if (eligible.length === 0) return { message: NO_FIT, results: [] };

  const scored = eligible.map((food) => ({ ...food, score: scoreFood(food, limits) }));
  scored.sort(byBest);
  const best = take(scored, limits);
  const proteinRanked = [...eligible].sort(byProtein);
  const protein = take(proteinRanked, limits);

  const plans = [
    { kind: "best", title: "Best match", detail: "Best match for the protein and calories you have left.", plate: best },
    { kind: "protein", title: "Highest protein", detail: "The most protein that still fits your calories.", plate: protein },
  ];

  const results: PlateResult[] = [];
  for (const plan of plans) {
    if (plan.plate.items.length === 0) continue;
    const presented = present(plan.plate.items, plan.plate.totals);
    const names = presented.items.map((item) => item.name);
    results.push({
      kind: plan.kind,
      title: plan.title,
      reason: `${plan.title}. ${joinNames(names)}. ${plan.detail}`,
      ...presented,
    });
  }
  return { message: "", results };
}
