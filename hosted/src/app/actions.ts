"use server";

import { redirect } from "next/navigation";
import { loginAccount, logoutAccount, markOnboarded, registerAccount } from "@/lib/auth";
import { addDiaryItem, AppError, createFood, deleteDiaryItem, getProfile, logPlate, saveBody, saveWeight, updateFood, updateServings } from "@/lib/data";
import { isMeal, servingsValue, todayIso } from "@/lib/format";
import { isActivity, isGender, isGoal, parseIsoDate } from "@/lib/nutrition";
import { ownerOf, requireIdentity } from "@/lib/session";

function fail(path: string, message: string): never {
  const join = path.includes("?") ? "&" : "?";
  redirect(`${path}${join}error=${encodeURIComponent(message)}`);
}

function readDate(value: FormDataEntryValue | null, label: string): string {
  const text = String(value ?? "");
  if (!parseIsoDate(text)) throw new AppError(`${label} is not a real date.`);
  const year = Number(text.slice(0, 4));
  if (year < 2020 || year > 2100) throw new AppError(`${label} is out of range.`);
  return text;
}

function bodyFromForm(formData: FormData, today: string) {
  const birthDate = String(formData.get("birth_date") ?? "");
  const gender = String(formData.get("gender") ?? "");
  const activity = String(formData.get("activity_level") ?? "");
  const goal = String(formData.get("fitness_goal") ?? "");
  const heightCm = Number(formData.get("height_cm"));
  const weightKg = Number(formData.get("weight_kg"));
  if (!parseIsoDate(birthDate)) throw new AppError("Birth date is not a real date.");
  if (!isGender(gender) || !isActivity(activity) || !isGoal(goal)) throw new AppError("Choose a sex, activity, and goal.");
  if (!Number.isFinite(heightCm) || !Number.isFinite(weightKg)) throw new AppError("Height and weight must be numbers.");
  const allergenIds = formData.getAll("allergen").map((value) => Number(value)).filter((id) => Number.isInteger(id) && id > 0);
  return { birthDate, gender, heightCm, weightKg, activity, goal, allergenIds, today };
}

export async function saveOnboarding(formData: FormData) {
  const identity = await requireIdentity();
  if (identity.role === "admin") redirect("/admin/foods");
  const today = todayIso();
  try {
    const body = bodyFromForm(formData, today);
    await saveBody(ownerOf(identity), body, today, true);
    await markOnboarded(identity.id);
  } catch (error) {
    fail("/onboarding", error instanceof AppError ? error.message : "That plan could not be saved.");
  }
  redirect("/dashboard");
}

export async function register(formData: FormData) {
  const result = await registerAccount({
    fullName: String(formData.get("full_name") ?? ""),
    email: String(formData.get("email") ?? ""),
    password: String(formData.get("password") ?? ""),
    confirm: String(formData.get("password_confirm") ?? ""),
  });
  if (result.errors.email || result.errors.full_name || result.errors.password || result.errors.password_confirm) {
    const message = result.errors.email || result.errors.full_name || result.errors.password || result.errors.password_confirm || "Check the form.";
    fail("/register", message);
  }
  redirect(result.account?.role === "admin" ? "/admin/foods" : "/onboarding");
}

export async function login(formData: FormData) {
  const result = await loginAccount({
    email: String(formData.get("email") ?? ""),
    password: String(formData.get("password") ?? ""),
  });
  if (Object.keys(result.errors).length > 0) {
    fail("/login", result.errors.email || result.errors.password || "Those details do not match our records.");
  }
  redirect(result.account?.role === "admin" ? "/admin/foods" : result.account?.onboardingDone ? "/dashboard" : "/onboarding");
}

export async function logout() {
  await logoutAccount();
  redirect("/");
}

export async function saveProfile(formData: FormData) {
  const identity = await requireIdentity();
  const today = todayIso();
  try {
    const body = bodyFromForm(formData, today);
    await saveBody(ownerOf(identity), body, today, false);
  } catch (error) {
    fail("/profile", error instanceof AppError ? error.message : "That plan could not be saved.");
  }
  redirect("/goals");
}

export async function addFood(formData: FormData) {
  const identity = await requireIdentity();
  const meal = String(formData.get("meal_type") ?? "");
  const date = String(formData.get("log_date") ?? "");
  const back = String(formData.get("back") ?? "/diary");
  const safeBack = back.startsWith("/") && !back.startsWith("//") && !back.includes("://") ? back : "/diary";
  try {
    if (!isMeal(meal)) throw new AppError("Choose breakfast, lunch, dinner, or a snack.");
    if (!(await getProfile(ownerOf(identity)))) throw new AppError("Finish your plan before logging a meal.");
    const logDate = readDate(date, "Date");
    const foodId = Number(formData.get("food_id"));
    const servings = servingsValue(String(formData.get("servings") ?? ""));
    if (!Number.isInteger(foodId) || foodId < 1 || servings === null) throw new AppError("Choose a dish and a portion.");
    await addDiaryItem(ownerOf(identity), logDate, meal, foodId, servings);
  } catch (error) {
    fail(safeBack, error instanceof AppError ? error.message : "That dish could not be logged.");
  }
  redirect(`/diary?date=${encodeURIComponent(date)}`);
}

export async function changePortion(formData: FormData) {
  const identity = await requireIdentity();
  const date = String(formData.get("log_date") ?? "");
  try {
    const logDate = readDate(date, "Date");
    const itemId = Number(formData.get("item_id"));
    const servings = servingsValue(String(formData.get("servings") ?? ""));
    if (!Number.isInteger(itemId) || servings === null) throw new AppError("That portion could not be saved.");
    await updateServings(ownerOf(identity), itemId, servings);
    redirect(`/diary?date=${encodeURIComponent(logDate)}`);
  } catch (error) {
    if (error instanceof AppError) fail(`/diary?date=${encodeURIComponent(date)}`, error.message);
    throw error;
  }
}

export async function removeFood(formData: FormData) {
  const identity = await requireIdentity();
  const date = String(formData.get("log_date") ?? "");
  const logDate = parseIsoDate(date) ? date : todayIso();
  const itemId = Number(formData.get("item_id"));
  if (Number.isInteger(itemId)) await deleteDiaryItem(ownerOf(identity), itemId);
  redirect(`/diary?date=${encodeURIComponent(logDate)}`);
}

export async function logPlannerPlate(formData: FormData) {
  const identity = await requireIdentity();
  const meal = String(formData.get("meal_type") ?? "");
  const today = todayIso();
  try {
    if (!isMeal(meal)) throw new AppError("Choose breakfast, lunch, dinner, or a snack.");
    const profile = await getProfile(ownerOf(identity));
    if (!profile) throw new AppError("Set a calorie target before planning a plate.");
    const ids = String(formData.get("food_ids") ?? "").split(",").map((value) => Number(value)).filter((id) => Number.isInteger(id) && id > 0);
    if (ids.length === 0 || ids.length > 4) throw new AppError("That plate could not be logged.");
    await logPlate(ownerOf(identity), today, meal, ids);
  } catch (error) {
    fail(`/planner?meal=${encodeURIComponent(meal)}`, error instanceof AppError ? error.message : "That plate could not be logged.");
  }
  redirect(`/diary?date=${encodeURIComponent(today)}`);
}

function foodFromForm(formData: FormData) {
  const name = String(formData.get("name") ?? "").trim();
  const portionLabel = String(formData.get("portion_label") ?? "").trim();
  const categoryId = Number(formData.get("category_id"));
  const portionGrams = Number(formData.get("portion_grams"));
  const calories = Number(formData.get("calories"));
  const proteinG = Number(formData.get("protein_g"));
  const carbsG = Number(formData.get("carbs_g"));
  const fatG = Number(formData.get("fat_g"));
  if (name === "" || name.length > 120) throw new AppError("Enter a dish name.");
  if (!Number.isInteger(categoryId) || categoryId < 1) throw new AppError("Choose a category.");
  if (portionLabel === "" || portionLabel.length > 60) throw new AppError("Enter a portion.");
  if (!Number.isFinite(portionGrams) || portionGrams < 1 || portionGrams > 2000) throw new AppError("Grams are out of range.");
  for (const [label, value, max] of [["Calories", calories, 5000], ["Protein", proteinG, 500], ["Carbs", carbsG, 500], ["Fat", fatG, 500]] as const) {
    if (!Number.isFinite(value) || value < 0 || value > max) throw new AppError(`${label} is out of range.`);
  }
  return {
    name,
    description: String(formData.get("description") ?? "").slice(0, 2000),
    categoryId,
    portionLabel,
    portionGrams,
    calories,
    proteinG,
    carbsG,
    fatG,
    isActive: formData.get("is_active") === "1",
    allergenIds: formData.getAll("allergen").map(Number).filter((id) => Number.isInteger(id) && id > 0),
  };
}

export async function saveFood(formData: FormData) {
  const account = await requireIdentity();
  if (account.role !== "admin") redirect("/");
  const id = Number(formData.get("id"));
  try {
    const input = foodFromForm(formData);
    if (Number.isInteger(id) && id > 0) await updateFood(id, input);
    else await createFood(input);
  } catch (error) {
    const back = Number.isInteger(id) && id > 0 ? `/admin/foods/${id}` : "/admin/foods/new";
    fail(back, error instanceof AppError ? error.message : "That dish could not be saved.");
  }
  redirect("/admin/foods");
}

export async function recordWeight(formData: FormData) {
  const identity = await requireIdentity();
  const today = todayIso();
  try {
    const date = readDate(formData.get("weighed_on"), "Date");
    const weightKg = Number(formData.get("weight_kg"));
    if (!Number.isFinite(weightKg) || weightKg < 25 || weightKg > 300) throw new AppError("weight_kg is out of range.");
    await saveWeight(ownerOf(identity), date, weightKg, today);
  } catch (error) {
    fail("/weight", error instanceof AppError ? error.message : "That weight could not be saved.");
  }
  redirect("/weight");
}
