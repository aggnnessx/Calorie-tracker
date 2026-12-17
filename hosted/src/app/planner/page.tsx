import { redirect } from "next/navigation";
import { logPlannerPlate } from "@/app/actions";
import { Notice } from "@/components/shell";
import { eatenOn, getProfile, latestGoal, listFoods } from "@/lib/data";
import { amount, isMeal, MEAL_LABEL, MEALS, one, todayIso } from "@/lib/format";
import { explainPlates, type PlannerFood } from "@/lib/planner";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function PlannerPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  const profile = await getProfile(owner);
  if (!profile) redirect("/onboarding");
  const query = await searchParams;
  const meal = isMeal(one(query.meal)) ? one(query.meal) as typeof MEALS[number] : "lunch";
  const goal = await latestGoal(owner);
  const eaten = await eatenOn(owner, todayIso());
  const remainingCalories = Math.max(0, (goal?.calories ?? 0) - eaten.calories);
  const remainingProtein = Math.max(0, (goal?.protein_g ?? 0) - eaten.protein_g);
  const rawCap = one(query.kcal).trim();
  let cap = remainingCalories;
  let capError = "";
  if (rawCap !== "") {
    const value = Number(rawCap);
    if (!Number.isFinite(value) || value <= 0) capError = "Enter a calorie amount or leave it blank.";
    else cap = Math.min(remainingCalories, value);
  }
  const foods = await listFoods(meal, null);
  const plannerFoods: PlannerFood[] = foods.map((food) => ({
    id: food.id,
    name: food.name,
    calories: food.calories,
    protein_g: food.protein_g,
    carbs_g: food.carbs_g,
    fat_g: food.fat_g,
    allergen_ids: food.allergen_ids,
    is_available: true,
  }));
  const planned = explainPlates(goal !== null, plannerFoods, {
    allergen_ids: profile.allergen_ids,
    remaining_calories: cap,
    remaining_protein: remainingProtein,
  });
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Planner</p>
          <h1>{MEAL_LABEL[meal]}</h1>
          <p className="lead">{amount(remainingCalories)} kcal and {amount(remainingProtein)} g protein still open today.</p>
        </div>
      </section>
      <form className="filters" method="get">
        <label>
          Meal
          <select name="meal" defaultValue={meal}>
            {MEALS.map((value) => <option key={value} value={value}>{MEAL_LABEL[value]}</option>)}
          </select>
        </label>
        <label>
          Calories for this plate
          <input name="kcal" inputMode="decimal" placeholder="Leave blank for what is left" defaultValue={rawCap} />
        </label>
        <button className="btn" type="submit">Build plates</button>
      </form>
      <Notice error={one(query.error) || capError} />
      {planned.message ? <p className="card">{planned.message}</p> : null}
      <div className="plates">
        {planned.results.map((plate) => (
          <article className="plate" key={plate.kind}>
            <h2>{plate.title}</h2>
            <p>{plate.reason}</p>
            <ul>
              {plate.items.map((item) => <li key={item.id}>{item.name} · {amount(item.calories)} kcal · {amount(item.protein_g)} g protein</li>)}
            </ul>
            <strong>{amount(plate.totals.calories)} kcal · {amount(plate.totals.protein_g)} g protein</strong>
            <form action={logPlannerPlate}>
              <input type="hidden" name="meal_type" value={meal} />
              <input type="hidden" name="food_ids" value={plate.items.map((item) => item.id).join(",")} />
              <button className="btn" type="submit">Log this meal</button>
            </form>
          </article>
        ))}
      </div>
    </>
  );
}
