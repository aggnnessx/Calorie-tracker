import Link from "next/link";
import { notFound } from "next/navigation";
import { addFood } from "@/app/actions";
import { getFood, getProfile, imageSrc, mealsFor } from "@/lib/data";
import { amount, MEAL_LABEL, SERVINGS, todayIso } from "@/lib/format";
import { currentIdentity, ownerOf } from "@/lib/session";
import { Notice } from "@/components/shell";

export default async function FoodPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const { id } = await params;
  const foodId = Number(id);
  if (!Number.isInteger(foodId)) notFound();
  const food = await getFood(foodId);
  if (!food || !food.is_active) notFound();
  const query = await searchParams;
  const error = typeof query.error === "string" ? query.error : "";
  const meals = await mealsFor(food.id);
  const identity = await currentIdentity();
  const profile = identity ? await getProfile(ownerOf(identity)) : null;
  const warnings = food.allergen_names.filter((name) => profile?.allergen_names.includes(name));
  return (
    <>
      <p className="eyebrow">{food.category_name}</p>
      <div className="grid-2">
        <img className="photo" src={await imageSrc(food.image_path)} alt={food.name} />
        <div className="stack card">
          <h1>{food.name}</h1>
          <p>{food.description}</p>
          <p>{food.portion_label} · {food.portion_grams} g</p>
          <div className="pills">
            <span className="pill">{amount(food.calories)} kcal</span>
            <span className="pill">{amount(food.protein_g)} g protein</span>
            <span className="pill">{amount(food.carbs_g)} g carbs</span>
            <span className="pill">{amount(food.fat_g)} g fat</span>
            {warnings.map((name) => <span className="pill pill warn" key={name}>Contains {name}</span>)}
          </div>
          <Notice error={error} />
          {profile && meals.length > 0 ? (
            <form action={addFood} className="form-grid">
              <input type="hidden" name="food_id" value={food.id} />
              <input type="hidden" name="log_date" value={todayIso()} />
              <input type="hidden" name="back" value={`/food/${food.id}`} />
              <label>
                Meal
                <select name="meal_type" defaultValue={meals[0]}>
                  {meals.map((meal) => <option key={meal} value={meal}>{MEAL_LABEL[meal]}</option>)}
                </select>
              </label>
              <label>
                Portion
                <select name="servings" defaultValue="1.00">
                  {SERVINGS.map((value) => <option key={value} value={value.toFixed(2)}>{value}</option>)}
                </select>
              </label>
              <button className="btn" type="submit">Add to diary</button>
            </form>
          ) : (
            <Link className="btn" href={identity?.role === "student" ? "/onboarding" : "/login"}>Finish your plan to log this</Link>
          )}
        </div>
      </div>
    </>
  );
}
