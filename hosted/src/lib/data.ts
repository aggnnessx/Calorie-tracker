import { access } from "node:fs/promises";
import path from "node:path";
import { sql } from "./db";
import { isMeal, type Meal } from "./format";
import { MEAL_SLOTS } from "./meals";
import {
  ageFromBirthDate,
  isActivity,
  isGender,
  isGoal,
  plan,
  type Activity,
  type Gender,
  type Goal,
  type Plan,
} from "./nutrition";

const DEFAULT_IMAGE = "assets/img/food-default.svg";

export class AppError extends Error {}

export type Food = {
  id: number;
  name: string;
  description: string;
  portion_label: string;
  portion_grams: number;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  image_path: string;
  is_active: boolean;
  category_id: number;
  category_name: string;
  sort_order: number;
  allergen_ids: number[];
  allergen_names: string[];
};

export type Category = { id: number; name: string };
export type Allergen = { id: number; name: string };

export type Profile = {
  owner: string;
  birth_date: string;
  gender: Gender;
  height_cm: number;
  weight_kg: number;
  activity_level: Activity;
  fitness_goal: Goal;
  allergen_ids: number[];
  allergen_names: string[];
};

export type GoalRow = Plan;

export type DiaryItem = {
  id: number;
  meal_type: Meal;
  food_item_id: number | null;
  name: string;
  servings: number;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  image_path: string;
};

export type Totals = { calories: number; protein_g: number; carbs_g: number; fat_g: number };

export type WeightRow = { weighed_on: string; weight_kg: number };

function num(value: unknown): number {
  return Number(value);
}

function ints(value: unknown): number[] {
  if (!Array.isArray(value)) return [];
  return value.map((item) => Number(item)).filter((item) => Number.isInteger(item));
}

function strings(value: unknown): string[] {
  if (!Array.isArray(value)) return [];
  return value.map((item) => String(item));
}

function dateText(value: unknown): string {
  if (value instanceof Date) return value.toISOString().slice(0, 10);
  return String(value).slice(0, 10);
}

export async function imageSrc(stored: string | null | undefined): Promise<string> {
  const relative = stored && !stored.includes("..") && !stored.startsWith("/") && !stored.includes("\\")
    ? stored
    : DEFAULT_IMAGE;
  try {
    await access(path.join(process.cwd(), "public", relative));
    return `/${relative}`;
  } catch {
    return `/${DEFAULT_IMAGE}`;
  }
}

type FoodRow = {
  id: number;
  name: string;
  description: string;
  portion_label: string;
  portion_grams: number;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  image_path: string;
  is_active: boolean;
  category_id: number;
  category_name: string;
  sort_order: number;
  allergen_ids: unknown;
  allergen_names: unknown;
};

function mapFood(row: FoodRow): Food {
  return {
    id: num(row.id),
    name: row.name,
    description: row.description,
    portion_label: row.portion_label,
    portion_grams: num(row.portion_grams),
    calories: num(row.calories),
    protein_g: num(row.protein_g),
    carbs_g: num(row.carbs_g),
    fat_g: num(row.fat_g),
    image_path: row.image_path,
    is_active: Boolean(row.is_active),
    category_id: num(row.category_id),
    category_name: row.category_name,
    sort_order: num(row.sort_order),
    allergen_ids: ints(row.allergen_ids),
    allergen_names: strings(row.allergen_names),
  };
}

const FOOD_SELECT = `
  select f.id, f.name, f.description, f.portion_label, f.portion_grams,
         f.calories, f.protein_g, f.carbs_g, f.fat_g, f.image_path, f.is_active,
         c.id as category_id, c.name as category_name, c.sort_order,
         coalesce(array_agg(distinct a.id) filter (where a.id is not null), '{}') as allergen_ids,
         coalesce(array_agg(distinct a.name) filter (where a.name is not null), '{}') as allergen_names
  from food_items f
  join food_categories c on c.id = f.category_id
  left join food_allergens fa on fa.food_item_id = f.id
  left join allergens a on a.id = fa.allergen_id
`;

export async function categories(): Promise<Category[]> {
  const rows = await sql<{ id: number; name: string }>(
    "select id, name from food_categories order by sort_order, name",
  );
  return rows.map((row) => ({ id: num(row.id), name: row.name }));
}

export async function allergens(): Promise<Allergen[]> {
  const rows = await sql<{ id: number; name: string }>("select id, name from allergens order by name");
  return rows.map((row) => ({ id: num(row.id), name: row.name }));
}

export async function listFoods(meal: Meal | null, categoryId: number | null): Promise<Food[]> {
  const rows = await sql<FoodRow>(
    `${FOOD_SELECT}
     where f.is_active
       and ($1::text is null or exists (
         select 1 from food_meal_slots s where s.food_item_id = f.id and s.meal_type = $1
       ))
       and ($2::int is null or c.id = $2)
     group by f.id, c.id
     order by c.sort_order, f.name`,
    [meal, categoryId],
  );
  return rows.map(mapFood);
}

export async function getFood(id: number): Promise<Food | null> {
  const rows = await sql<FoodRow>(
    `${FOOD_SELECT} where f.id = $1 group by f.id, c.id`,
    [id],
  );
  return rows[0] ? mapFood(rows[0]) : null;
}

type ProfileRow = {
  owner: string;
  birth_date: unknown;
  gender: string;
  height_cm: number;
  weight_kg: number;
  activity_level: string;
  fitness_goal: string;
  allergen_ids: unknown;
  allergen_names: unknown;
};

export async function getProfile(owner: string): Promise<Profile | null> {
  const rows = await sql<ProfileRow>(
    `select p.owner, p.birth_date, p.gender, p.height_cm, p.weight_kg, p.activity_level, p.fitness_goal,
            coalesce(array_agg(a.id) filter (where a.id is not null), '{}') as allergen_ids,
            coalesce(array_agg(a.name) filter (where a.name is not null), '{}') as allergen_names
     from profiles p
     left join profile_allergens pa on pa.owner = p.owner
     left join allergens a on a.id = pa.allergen_id
     where p.owner = $1
     group by p.owner`,
    [owner],
  );
  const row = rows[0];
  if (!row || !isGender(row.gender) || !isActivity(row.activity_level) || !isGoal(row.fitness_goal)) return null;
  return {
    owner: row.owner,
    birth_date: dateText(row.birth_date),
    gender: row.gender,
    height_cm: num(row.height_cm),
    weight_kg: num(row.weight_kg),
    activity_level: row.activity_level,
    fitness_goal: row.fitness_goal,
    allergen_ids: ints(row.allergen_ids),
    allergen_names: strings(row.allergen_names),
  };
}

export async function latestGoal(owner: string): Promise<GoalRow | null> {
  const rows = await sql<GoalRow>(
    `select calories, protein_g, carbs_g, fat_g, bmr, tdee
     from nutrition_goals where owner = $1 order by id desc limit 1`,
    [owner],
  );
  const row = rows[0];
  if (!row) return null;
  return {
    calories: num(row.calories),
    protein_g: num(row.protein_g),
    carbs_g: num(row.carbs_g),
    fat_g: num(row.fat_g),
    bmr: num(row.bmr),
    tdee: num(row.tdee),
  };
}

export type BodyInput = {
  birthDate: string;
  gender: Gender;
  heightCm: number;
  weightKg: number;
  activity: Activity;
  goal: Goal;
  allergenIds: number[];
};

export async function mealsFor(foodId: number): Promise<Meal[]> {
  const rows = await sql<{ meal_type: string }>(
    "select meal_type from food_meal_slots where food_item_id = $1 order by meal_type",
    [foodId],
  );
  return rows.map((row) => row.meal_type).filter(isMeal);
}

export async function saveBody(owner: string, input: BodyInput, today: string, recordWeight: boolean): Promise<Plan> {
  let next: Plan;
  try {
    const age = ageFromBirthDate(input.birthDate, today);
    next = plan(input.gender, input.weightKg, input.heightCm, age, input.activity, input.goal);
  } catch (error) {
    throw new AppError(error instanceof Error ? error.message : "That plan could not be saved.");
  }
  await sql(
    `insert into profiles (owner, birth_date, gender, height_cm, weight_kg, activity_level, fitness_goal)
     values ($1, $2, $3, $4, $5, $6, $7)
     on conflict (owner) do update set
       birth_date = excluded.birth_date,
       gender = excluded.gender,
       height_cm = excluded.height_cm,
       weight_kg = excluded.weight_kg,
       activity_level = excluded.activity_level,
       fitness_goal = excluded.fitness_goal,
       updated_at = now()`,
    [owner, input.birthDate, input.gender, input.heightCm, input.weightKg, input.activity, input.goal],
  );
  await sql("delete from profile_allergens where owner = $1", [owner]);
  for (const allergenId of input.allergenIds) {
    await sql(
      `insert into profile_allergens (owner, allergen_id)
       select $1, id from allergens where id = $2
       on conflict do nothing`,
      [owner, allergenId],
    );
  }
  await sql(
    `insert into nutrition_goals (owner, calories, protein_g, carbs_g, fat_g, bmr, tdee)
     values ($1, $2, $3, $4, $5, $6, $7)`,
    [owner, next.calories, next.protein_g, next.carbs_g, next.fat_g, next.bmr, next.tdee],
  );
  if (recordWeight) {
    await sql(
      `insert into weight_logs (owner, weighed_on, weight_kg) values ($1, $2, $3)
       on conflict (owner, weighed_on) do update set weight_kg = excluded.weight_kg`,
      [owner, today, input.weightKg],
    );
  }
  return next;
}

export async function eatenOn(owner: string, date: string): Promise<Totals> {
  const rows = await sql<Totals>(
    `select coalesce(sum(i.calories), 0) as calories,
            coalesce(sum(i.protein_g), 0) as protein_g,
            coalesce(sum(i.carbs_g), 0) as carbs_g,
            coalesce(sum(i.fat_g), 0) as fat_g
     from meal_logs l
     join meal_log_items i on i.meal_log_id = l.id
     where l.owner = $1 and l.log_date = $2`,
    [owner, date],
  );
  const row = rows[0];
  return {
    calories: num(row?.calories),
    protein_g: num(row?.protein_g),
    carbs_g: num(row?.carbs_g),
    fat_g: num(row?.fat_g),
  };
}

export async function diaryItems(owner: string, date: string): Promise<DiaryItem[]> {
  const rows = await sql<{
    id: number;
    meal_type: string;
    food_item_id: number | null;
    name: string;
    servings: number;
    calories: number;
    protein_g: number;
    carbs_g: number;
    fat_g: number;
    image_path: string | null;
  }>(
    `select i.id, l.meal_type, i.food_item_id, i.name, i.servings, i.calories, i.protein_g, i.carbs_g, i.fat_g,
            f.image_path
     from meal_logs l
     join meal_log_items i on i.meal_log_id = l.id
     left join food_items f on f.id = i.food_item_id
     where l.owner = $1 and l.log_date = $2
     order by i.id`,
    [owner, date],
  );
  const items: DiaryItem[] = [];
  for (const row of rows) {
    if (!isMeal(row.meal_type)) continue;
    items.push({
      id: num(row.id),
      meal_type: row.meal_type,
      food_item_id: row.food_item_id === null ? null : num(row.food_item_id),
      name: row.name,
      servings: num(row.servings),
      calories: num(row.calories),
      protein_g: num(row.protein_g),
      carbs_g: num(row.carbs_g),
      fat_g: num(row.fat_g),
      image_path: await imageSrc(row.image_path),
    });
  }
  return items;
}

export async function addDiaryItem(owner: string, date: string, meal: Meal, foodId: number, servings: number): Promise<void> {
  const rows = await sql<{
    name: string;
    is_active: boolean;
    calories: number;
    protein_g: number;
    carbs_g: number;
    fat_g: number;
    served: boolean;
  }>(
    `select f.name, f.is_active, f.calories, f.protein_g, f.carbs_g, f.fat_g,
            exists(select 1 from food_meal_slots s where s.food_item_id = f.id and s.meal_type = $2) as served
     from food_items f where f.id = $1`,
    [foodId, meal],
  );
  const food = rows[0];
  if (!food || !food.is_active) throw new AppError("That dish is not in the cafeteria catalog.");
  if (!food.served) throw new AppError("That dish is not served at this meal.");
  const log = await sql<{ id: number }>(
    `insert into meal_logs (owner, log_date, meal_type) values ($1, $2, $3)
     on conflict (owner, log_date, meal_type) do update set meal_type = excluded.meal_type
     returning id`,
    [owner, date, meal],
  );
  await sql(
    `insert into meal_log_items (meal_log_id, food_item_id, name, servings, calories, protein_g, carbs_g, fat_g)
     values ($1, $2, $3, $4, $5, $6, $7, $8)`,
    [
      log[0].id,
      foodId,
      food.name,
      servings,
      num(food.calories) * servings,
      num(food.protein_g) * servings,
      num(food.carbs_g) * servings,
      num(food.fat_g) * servings,
    ],
  );
}

export async function updateServings(owner: string, itemId: number, servings: number): Promise<void> {
  const rows = await sql<{ servings: number }>(
    `select i.servings
     from meal_log_items i
     join meal_logs l on l.id = i.meal_log_id
     where i.id = $1 and l.owner = $2`,
    [itemId, owner],
  );
  const current = num(rows[0]?.servings);
  if (!rows[0] || current <= 0) throw new AppError("That line is not in your diary.");
  const factor = servings / current;
  await sql(
    `update meal_log_items
     set servings = $2, calories = calories * $3, protein_g = protein_g * $3, carbs_g = carbs_g * $3, fat_g = fat_g * $3
     where id = $1`,
    [itemId, servings, factor],
  );
}

export async function deleteDiaryItem(owner: string, itemId: number): Promise<void> {
  const rows = await sql<{ meal_log_id: number }>(
    `delete from meal_log_items i
     using meal_logs l
     where i.id = $1 and i.meal_log_id = l.id and l.owner = $2
     returning i.meal_log_id`,
    [itemId, owner],
  );
  const logId = rows[0]?.meal_log_id;
  if (logId) {
    await sql(
      `delete from meal_logs l
       where l.id = $1 and not exists (select 1 from meal_log_items i where i.meal_log_id = l.id)`,
      [logId],
    );
  }
}

export async function logPlate(owner: string, date: string, meal: Meal, foodIds: number[]): Promise<void> {
  for (const foodId of foodIds) {
    await addDiaryItem(owner, date, meal, foodId, 1);
  }
}

export async function weights(owner: string): Promise<WeightRow[]> {
  const rows = await sql<{ weighed_on: unknown; weight_kg: number }>(
    "select weighed_on, weight_kg from weight_logs where owner = $1 order by weighed_on desc",
    [owner],
  );
  return rows.map((row) => ({ weighed_on: dateText(row.weighed_on), weight_kg: num(row.weight_kg) }));
}

export async function saveWeight(owner: string, date: string, weightKg: number, today: string): Promise<void> {
  const profile = await getProfile(owner);
  if (!profile) throw new AppError("Finish your plan before saving a weight.");
  await sql(
    `insert into weight_logs (owner, weighed_on, weight_kg) values ($1, $2, $3)
     on conflict (owner, weighed_on) do update set weight_kg = excluded.weight_kg`,
    [owner, date, weightKg],
  );
  const latest = await sql<{ weighed_on: unknown }>(
    "select weighed_on from weight_logs where owner = $1 order by weighed_on desc limit 1",
    [owner],
  );
  if (dateText(latest[0]?.weighed_on) !== date) return;
  await saveBody(owner, {
    birthDate: profile.birth_date,
    gender: profile.gender,
    heightCm: profile.height_cm,
    weightKg,
    activity: profile.activity_level,
    goal: profile.fitness_goal,
    allergenIds: profile.allergen_ids,
  }, today, false);
}

export async function caloriesByDay(owner: string, start: string, end: string): Promise<Map<string, number>> {
  const rows = await sql<{ log_date: unknown; calories: number }>(
    `select l.log_date, coalesce(sum(i.calories), 0) as calories
     from meal_logs l
     join meal_log_items i on i.meal_log_id = l.id
     where l.owner = $1 and l.log_date between $2 and $3
     group by l.log_date`,
    [owner, start, end],
  );
  const map = new Map<string, number>();
  for (const row of rows) map.set(dateText(row.log_date), num(row.calories));
  return map;
}

export type AdminFood = Food;

export async function searchFoods(query: string): Promise<AdminFood[]> {
  const needle = query.trim().replace(/[\\%_]/g, (char) => `\\${char}`);
  const rows = await sql<FoodRow & { is_active: boolean }>(
    `${FOOD_SELECT}
     where ($1::text = '' or f.name ilike $2 escape '\\' or f.description ilike $2 escape '\\')
     group by f.id, c.id
     order by c.sort_order, f.name`,
    [query.trim(), `%${needle}%`],
  );
  return rows.map((row) => mapFood(row));
}

export type FoodInput = {
  name: string;
  description: string;
  categoryId: number;
  portionLabel: string;
  portionGrams: number;
  calories: number;
  proteinG: number;
  carbsG: number;
  fatG: number;
  isActive: boolean;
  allergenIds: number[];
};

async function replaceFoodLinks(foodId: number, categoryId: number, allergenIds: number[]): Promise<void> {
  await sql("delete from food_allergens where food_item_id = $1", [foodId]);
  for (const allergenId of allergenIds) {
    await sql(
      `insert into food_allergens (food_item_id, allergen_id)
       select $1, id from allergens where id = $2
       on conflict do nothing`,
      [foodId, allergenId],
    );
  }
  const categories = await sql<{ name: string }>("select name from food_categories where id = $1", [categoryId]);
  const slots = MEAL_SLOTS[categories[0]?.name ?? ""] ?? [];
  await sql("delete from food_meal_slots where food_item_id = $1", [foodId]);
  for (const meal of slots) {
    await sql("insert into food_meal_slots (food_item_id, meal_type) values ($1, $2)", [foodId, meal]);
  }
}

export async function createFood(input: FoodInput): Promise<number> {
  const rows = await sql<{ id: number }>(
    `insert into food_items (
       category_id, name, description, portion_label, portion_grams,
       calories, protein_g, carbs_g, fat_g, image_path, is_active
     ) values ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11)
     returning id`,
    [
      input.categoryId,
      input.name,
      input.description,
      input.portionLabel,
      input.portionGrams,
      input.calories,
      input.proteinG,
      input.carbsG,
      input.fatG,
      "assets/img/food-default.svg",
      input.isActive,
    ],
  );
  const id = num(rows[0].id);
  await replaceFoodLinks(id, input.categoryId, input.allergenIds);
  return id;
}

export async function updateFood(id: number, input: FoodInput): Promise<void> {
  const existing = await sql<{ id: number }>("select id from food_items where id = $1", [id]);
  if (!existing[0]) throw new AppError("That dish is not in the cafeteria catalog.");
  await sql(
    `update food_items
     set category_id = $2, name = $3, description = $4, portion_label = $5, portion_grams = $6,
         calories = $7, protein_g = $8, carbs_g = $9, fat_g = $10, is_active = $11
     where id = $1`,
    [
      id,
      input.categoryId,
      input.name,
      input.description,
      input.portionLabel,
      input.portionGrams,
      input.calories,
      input.proteinG,
      input.carbsG,
      input.fatG,
      input.isActive,
    ],
  );
  await replaceFoodLinks(id, input.categoryId, input.allergenIds);
}
