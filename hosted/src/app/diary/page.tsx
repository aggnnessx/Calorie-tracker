import { redirect } from "next/navigation";
import { addFood, changePortion, removeFood } from "@/app/actions";
import { Notice } from "@/components/shell";
import { diaryItems, eatenOn, getProfile, listFoods } from "@/lib/data";
import { addDays, amount, MEAL_LABEL, MEALS, one, SERVINGS, todayIso } from "@/lib/format";
import { parseIsoDate } from "@/lib/nutrition";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function DiaryPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  if (!(await getProfile(owner))) redirect("/onboarding");
  const query = await searchParams;
  const requested = one(query.date);
  const date = parseIsoDate(requested) ? requested : todayIso();
  const [items, eaten, menus] = await Promise.all([
    diaryItems(owner, date),
    eatenOn(owner, date),
    Promise.all(MEALS.map(async (meal) => [meal, await listFoods(meal, null)] as const)),
  ]);
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Diary</p>
          <h1>{amount(eaten.calories)} kcal</h1>
          <p className="lead">Protein {amount(eaten.protein_g)} g · carbs {amount(eaten.carbs_g)} g · fat {amount(eaten.fat_g)} g</p>
        </div>
      </section>
      <form className="filters" method="get">
        <label>
          Date
          <input name="date" type="date" defaultValue={date} />
        </label>
        <button className="btn" type="submit">Open</button>
        <a className="btn ghost" href={`/diary?date=${addDays(date, -1)}`}>Previous</a>
        <a className="btn ghost" href={`/diary?date=${addDays(date, 1)}`}>Next</a>
      </form>
      <Notice error={one(query.error)} />
      {menus.map(([meal, foods]) => (
        <section className="card diary-meal" id={`meal-${meal}`} key={meal}>
          <h2>{MEAL_LABEL[meal]}</h2>
          {items.filter((item) => item.meal_type === meal).map((item) => (
            <div className="line" key={item.id}>
              <img className="thumb" src={item.image_path} alt="" />
              <div>
                <strong>{item.name}</strong>
                <div>{amount(item.calories)} kcal · {amount(item.servings)} portion</div>
              </div>
              <div>
                <form action={changePortion}>
                  <input type="hidden" name="item_id" value={item.id} />
                  <input type="hidden" name="log_date" value={date} />
                  <select name="servings" defaultValue={item.servings.toFixed(2)}>
                    {SERVINGS.map((value) => <option key={value} value={value.toFixed(2)}>{value}</option>)}
                  </select>
                  <button className="btn ghost" type="submit">Save</button>
                </form>
                <form action={removeFood}>
                  <input type="hidden" name="item_id" value={item.id} />
                  <input type="hidden" name="log_date" value={date} />
                  <button className="btn ghost" type="submit">Remove</button>
                </form>
              </div>
            </div>
          ))}
          <form action={addFood} className="filters">
            <input type="hidden" name="meal_type" value={meal} />
            <input type="hidden" name="log_date" value={date} />
            <input type="hidden" name="back" value={`/diary?date=${date}`} />
            <label>
              Dish
              <select name="food_id" required>
                {foods.map((food) => (
                  <option key={food.id} value={food.id}>{food.name} · {amount(food.calories)} kcal</option>
                ))}
              </select>
            </label>
            <label>
              Portion
              <select name="servings" defaultValue="1.00">
                {SERVINGS.map((value) => <option key={value} value={value.toFixed(2)}>{value}</option>)}
              </select>
            </label>
            <button className="btn" type="submit">Add</button>
          </form>
        </section>
      ))}
    </>
  );
}
