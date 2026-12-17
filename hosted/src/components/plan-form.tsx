import type { Allergen, Profile } from "@/lib/data";

const activities = [
  ["sedentary", "Sedentary"],
  ["light", "Light"],
  ["moderate", "Moderate"],
  ["active", "Active"],
  ["very_active", "Very active"],
];
const goals = [
  ["weight_loss", "Lose weight"],
  ["maintenance", "Maintain"],
  ["weight_gain", "Gain weight"],
  ["muscle_gain", "Build muscle"],
];

export function PlanForm({
  action,
  allergens,
  profile,
  submit,
}: {
  action: (formData: FormData) => void | Promise<void>;
  allergens: Allergen[];
  profile: Profile | null;
  submit: string;
}) {
  return (
    <form action={action} className="card form-grid">
      <label>
        Birth date
        <input name="birth_date" type="date" required defaultValue={profile?.birth_date ?? ""} />
      </label>
      <label>
        Sex
        <select name="gender" defaultValue={profile?.gender ?? "female"} required>
          <option value="female">Female</option>
          <option value="male">Male</option>
        </select>
      </label>
      <label>
        Height, cm
        <input name="height_cm" type="number" min={100} max={250} step="0.1" required defaultValue={profile?.height_cm ?? 165} />
      </label>
      <label>
        Weight, kg
        <input name="weight_kg" type="number" min={25} max={300} step="0.1" required defaultValue={profile?.weight_kg ?? 62} />
      </label>
      <label>
        Activity
        <select name="activity_level" defaultValue={profile?.activity_level ?? "moderate"}>
          {activities.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </select>
      </label>
      <label>
        Goal
        <select name="fitness_goal" defaultValue={profile?.fitness_goal ?? "maintenance"}>
          {goals.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </select>
      </label>
      <fieldset className="wide">
        <legend>Allergens</legend>
        <div className="allergen-grid">
          {allergens.map((allergen) => (
            <label className="check" key={allergen.id}>
              <input
                type="checkbox"
                name="allergen"
                value={allergen.id}
                defaultChecked={profile?.allergen_ids.includes(allergen.id) ?? false}
              />
              {allergen.name}
            </label>
          ))}
        </div>
      </fieldset>
      <div className="wide">
        <button className="btn" type="submit">{submit}</button>
      </div>
    </form>
  );
}
