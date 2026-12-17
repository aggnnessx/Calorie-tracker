import { redirect } from "next/navigation";
import { recordWeight } from "@/app/actions";
import { Notice } from "@/components/shell";
import { getProfile, weights } from "@/lib/data";
import { amount, dayLabel, one, todayIso } from "@/lib/format";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function WeightPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  const profile = await getProfile(owner);
  if (!profile) redirect("/onboarding");
  const query = await searchParams;
  const rows = await weights(owner);
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Weight</p>
          <h1>{amount(profile.weight_kg)} kg</h1>
          <p className="lead">The latest weigh-in updates today’s calorie and macro targets.</p>
        </div>
      </section>
      <Notice error={one(query.error)} />
      <form action={recordWeight} className="filters">
        <label>
          Date
          <input name="weighed_on" type="date" required defaultValue={todayIso()} />
        </label>
        <label>
          Kilograms
          <input name="weight_kg" type="number" min={25} max={300} step="0.1" required defaultValue={profile.weight_kg} />
        </label>
        <button className="btn" type="submit">Save weight</button>
      </form>
      <table>
        <thead><tr><th>Day</th><th>Weight</th></tr></thead>
        <tbody>
          {rows.map((row) => (
            <tr key={row.weighed_on}><td>{dayLabel(row.weighed_on)}</td><td>{amount(row.weight_kg)} kg</td></tr>
          ))}
        </tbody>
      </table>
    </>
  );
}
