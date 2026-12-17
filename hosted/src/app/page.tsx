import Link from "next/link";
import { categories, imageSrc, listFoods, getProfile } from "@/lib/data";
import { amount, isMeal, MEAL_LABEL, MEALS, one } from "@/lib/format";
import { currentIdentity, ownerOf } from "@/lib/session";

export default async function MenuPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const query = await searchParams;
  const identity = await currentIdentity();
  const profile = identity ? await getProfile(ownerOf(identity)) : null;
  const mealRaw = one(query.meal);
  const meal = isMeal(mealRaw) ? mealRaw : null;
  const categoryId = Number(one(query.category));
  const category = Number.isInteger(categoryId) && categoryId > 0 ? categoryId : null;
  const submitted = one(query.filtered) === "1";
  const hideAllergens = submitted ? one(query.hide) === "1" : (profile?.allergen_ids.length ?? 0) > 0;
  const [items, cats] = await Promise.all([listFoods(meal, category), categories()]);
  const blocked = new Set(hideAllergens ? profile?.allergen_ids ?? [] : []);
  const visible = items.filter((item) => !item.allergen_ids.some((id) => blocked.has(id)));
  const empty = meal ? "No dishes for this meal" : "No dishes in the cafeteria catalog";
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Cafeteria</p>
          <h1>{meal ? MEAL_LABEL[meal] : "All dishes"}</h1>
          <p className="lead">Every active dish in the campus cafeteria. Breakfast stays breakfast.</p>
          {identity?.role === "student" && !profile ? <p><a className="btn" href="/onboarding">Start your plan</a></p> : null}
        </div>
      </section>
      <form className="filters" method="get">
        <input type="hidden" name="filtered" value="1" />
        <label>
          Meal
          <select name="meal" defaultValue={meal ?? ""}>
            <option value="">All</option>
            {MEALS.map((value) => <option key={value} value={value}>{MEAL_LABEL[value]}</option>)}
          </select>
        </label>
        <label>
          Category
          <select name="category" defaultValue={category ? String(category) : ""}>
            <option value="">All</option>
            {cats.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
          </select>
        </label>
        {profile && profile.allergen_ids.length > 0 ? (
          <label className="check">
            <input type="checkbox" name="hide" value="1" defaultChecked={hideAllergens} />
            Hide my allergens
          </label>
        ) : null}
        <button className="btn" type="submit">Show</button>
      </form>
      <div className="food-grid">
        {visible.length === 0 ? (
          <article className="food-card">
            <h3>Nothing on the line</h3>
            <p>{empty}</p>
          </article>
        ) : null}
        {await Promise.all(visible.map(async (item, index) => (
          <article className={index === 0 ? "food-card food-card--wide" : "food-card"} key={item.id}>
            <img className="photo" src={await imageSrc(item.image_path)} alt={item.name} />
            <div>
              <h3><Link href={`/food/${item.id}`}>{item.name}</Link></h3>
              <p>{item.portion_label} · {item.portion_grams} g</p>
              <div className="pills">
                <span className="pill">{amount(item.calories)} kcal</span>
                <span className="pill">{amount(item.protein_g)} g protein</span>
                <span className="pill">{amount(item.carbs_g)} g carbs</span>
                <span className="pill">{amount(item.fat_g)} g fat</span>
                {item.allergen_names.filter((name) => profile?.allergen_names.includes(name)).map((name) => (
                  <span className="pill pill warn" key={name}>Contains {name}</span>
                ))}
              </div>
              <p>{item.category_name}</p>
            </div>
          </article>
        )))}
      </div>
    </>
  );
}
