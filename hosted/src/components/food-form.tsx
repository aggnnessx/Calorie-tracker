import { saveFood } from "@/app/actions";
import type { Allergen, Category, Food } from "@/lib/data";

export function FoodForm({
  food,
  categories,
  allergens,
}: {
  food: Food | null;
  categories: Category[];
  allergens: Allergen[];
}) {
  return (
    <form action={saveFood} className="card form-grid">
      {food ? <input type="hidden" name="id" value={food.id} /> : null}
      <label className="wide">
        Name
        <input name="name" required maxLength={120} defaultValue={food?.name ?? ""} />
      </label>
      <label>
        Category
        <select name="category_id" required defaultValue={food ? String(food.category_id) : ""}>
          <option value="">Choose</option>
          {categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
        </select>
      </label>
      <label>
        Portion
        <input name="portion_label" required maxLength={60} defaultValue={food?.portion_label ?? ""} placeholder="1 bowl" />
      </label>
      <label>
        Grams
        <input name="portion_grams" type="number" min={1} max={2000} required defaultValue={food?.portion_grams ?? 100} />
      </label>
      <label className="wide">
        Description
        <input name="description" maxLength={2000} defaultValue={food?.description ?? ""} />
      </label>
      <label>
        Calories
        <input name="calories" type="number" min={0} max={5000} required defaultValue={food?.calories ?? 0} />
      </label>
      <label>
        Protein (g)
        <input name="protein_g" type="number" min={0} max={500} step="0.1" required defaultValue={food?.protein_g ?? 0} />
      </label>
      <label>
        Carbs (g)
        <input name="carbs_g" type="number" min={0} max={500} step="0.1" required defaultValue={food?.carbs_g ?? 0} />
      </label>
      <label>
        Fat (g)
        <input name="fat_g" type="number" min={0} max={500} step="0.1" required defaultValue={food?.fat_g ?? 0} />
      </label>
      <fieldset className="wide">
        <legend>Allergens</legend>
        <div className="allergen-grid">
          {allergens.map((allergen) => (
            <label className="check" key={allergen.id}>
              <input type="checkbox" name="allergen" value={allergen.id} defaultChecked={food?.allergen_ids.includes(allergen.id) ?? false} />
              {allergen.name}
            </label>
          ))}
        </div>
      </fieldset>
      <label className="check wide">
        <input type="checkbox" name="is_active" value="1" defaultChecked={food?.is_active ?? true} />
        Active in the cafeteria
      </label>
      <div className="wide">
        <button className="btn" type="submit">{food ? "Save food" : "Add food"}</button>
      </div>
    </form>
  );
}
