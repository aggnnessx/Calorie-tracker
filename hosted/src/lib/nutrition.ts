export const ACTIVITY = {
  sedentary: 1.2,
  light: 1.375,
  moderate: 1.55,
  active: 1.725,
  very_active: 1.9,
} as const;

export const GOAL_DELTA = {
  weight_loss: -500,
  maintenance: 0,
  weight_gain: 400,
  muscle_gain: 250,
} as const;

export const PROTEIN_PER_KG = {
  weight_loss: 1.8,
  maintenance: 1.4,
  weight_gain: 1.6,
  muscle_gain: 2.0,
} as const;

export type Gender = "male" | "female";
export type Activity = keyof typeof ACTIVITY;
export type Goal = keyof typeof GOAL_DELTA;

export type Plan = {
  bmr: number;
  tdee: number;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
};

function roundInt(value: number): number {
  return Math.round(value);
}

function assertRange(value: number, min: number, max: number, label: string): void {
  if (value < min || value > max) {
    throw new Error(`${label} is out of range.`);
  }
}

export function parseIsoDate(value: string): { y: number; m: number; d: number } | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (!match) return null;
  const y = Number(match[1]);
  const m = Number(match[2]);
  const d = Number(match[3]);
  const date = new Date(Date.UTC(y, m - 1, d));
  if (date.getUTCFullYear() !== y || date.getUTCMonth() !== m - 1 || date.getUTCDate() !== d) {
    return null;
  }
  return { y, m, d };
}

export function ageFromBirthDate(birthDate: string, today: string): number {
  const born = parseIsoDate(birthDate);
  const on = parseIsoDate(today);
  if (!born || !on) throw new Error("Birth date is not a real date.");
  if (born.y > on.y || (born.y === on.y && (born.m > on.m || (born.m === on.m && born.d > on.d)))) {
    throw new Error("Birth date is in the future.");
  }
  let age = on.y - born.y;
  if (on.m < born.m || (on.m === born.m && on.d < born.d)) age -= 1;
  return age;
}

export function isGender(value: string): value is Gender {
  return value === "male" || value === "female";
}

export function isActivity(value: string): value is Activity {
  return value in ACTIVITY;
}

export function isGoal(value: string): value is Goal {
  return value in GOAL_DELTA;
}

export function bmr(gender: Gender, weightKg: number, heightCm: number, age: number): number {
  assertRange(weightKg, 25, 300, "weight_kg");
  assertRange(heightCm, 100, 250, "height_cm");
  assertRange(age, 14, 80, "age");
  const base = 10 * weightKg + 6.25 * heightCm - 5 * age + (gender === "male" ? 5 : -161);
  return roundInt(base);
}

export function tdee(bmrValue: number, activityLevel: Activity): number {
  return roundInt(bmrValue * ACTIVITY[activityLevel]);
}

export function safeFloor(gender: Gender): number {
  return gender === "male" ? 1500 : 1200;
}

export function goalCalories(tdeeValue: number, goal: Goal, gender: Gender): number {
  return Math.max(safeFloor(gender), tdeeValue + GOAL_DELTA[goal]);
}

export function macros(calories: number, weightKg: number, goal: Goal): { protein_g: number; carbs_g: number; fat_g: number } {
  assertRange(weightKg, 25, 300, "weight_kg");
  if (calories < 1) throw new Error("Calories must be positive.");
  const protein = roundInt(weightKg * PROTEIN_PER_KG[goal]);
  const fat = roundInt((calories * 0.25) / 9);
  const spent = protein * 4 + fat * 9;
  const carbs = Math.max(0, roundInt((calories - spent) / 4));
  return { protein_g: protein, carbs_g: carbs, fat_g: fat };
}

export function plan(
  gender: Gender,
  weightKg: number,
  heightCm: number,
  age: number,
  activityLevel: Activity,
  goal: Goal,
): Plan {
  const bmrValue = bmr(gender, weightKg, heightCm, age);
  const tdeeValue = tdee(bmrValue, activityLevel);
  const calories = goalCalories(tdeeValue, goal, gender);
  return { bmr: bmrValue, tdee: tdeeValue, calories, ...macros(calories, weightKg, goal) };
}
