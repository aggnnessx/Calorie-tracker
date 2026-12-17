import Link from "next/link";
import { redirect } from "next/navigation";
import { getProfile, latestGoal } from "@/lib/data";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function GoalsPage() {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  const profile = await getProfile(owner);
  if (!profile) redirect("/onboarding");
  const goal = await latestGoal(owner);
  if (!goal) redirect("/onboarding");
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Targets</p>
          <h1>{goal.calories}</h1>
          <p className="lead">BMR {goal.bmr}, TDEE {goal.tdee}. Protein {goal.protein_g} g, carbs {goal.carbs_g} g, fat {goal.fat_g} g.</p>
          <div className="actions">
            <Link className="btn" href="/profile">Change plan</Link>
          </div>
        </div>
      </section>
      <div className="macros">
        <div className="stat"><span>Protein</span><b>{goal.protein_g}</b></div>
        <div className="stat"><span>Carbs</span><b>{goal.carbs_g}</b></div>
        <div className="stat"><span>Fat</span><b>{goal.fat_g}</b></div>
      </div>
    </>
  );
}
