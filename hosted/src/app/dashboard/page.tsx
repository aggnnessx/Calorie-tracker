import Link from "next/link";
import { redirect } from "next/navigation";
import { eatenOn, getProfile, latestGoal } from "@/lib/data";
import { amount, MEAL_LABEL, MEALS, todayIso } from "@/lib/format";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function DashboardPage() {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  const profile = await getProfile(owner);
  if (!profile) redirect("/onboarding");
  const goal = await latestGoal(owner);
  const eaten = await eatenOn(owner, todayIso());
  const target = goal?.calories ?? 0;
  const ratio = target > 0 ? Math.min(1, eaten.calories / target) : 0;
  const radius = 52;
  const circumference = 2 * Math.PI * radius;
  const dash = circumference * (1 - ratio);
  const left = goal ? Math.max(0, goal.calories - eaten.calories) : null;
  const macros = [
    ["Protein", eaten.protein_g, goal?.protein_g ?? null],
    ["Carbs", eaten.carbs_g, goal?.carbs_g ?? null],
    ["Fat", eaten.fat_g, goal?.fat_g ?? null],
  ] as const;
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Your day</p>
          <h1>Hello, {identity.name || "there"}</h1>
          <p className="lead">Today’s eaten calories and macros match the diary.</p>
          <div className="actions">
            <Link className="btn" href="/diary">Log a meal</Link>
            <Link className="btn ghost" href="/planner">Plan a plate</Link>
            {MEALS.map((meal) => <Link className="btn ghost" key={meal} href={`/diary#meal-${meal}`}>{MEAL_LABEL[meal]}</Link>)}
          </div>
        </div>
        <div className="ring-wrap card">
          <svg width="140" height="140" viewBox="0 0 140 140" role="img" aria-label={`${amount(eaten.calories)} of ${target || "no"} kcal`}>
            <circle cx="70" cy="70" r={radius} fill="none" stroke="#fff1e6" strokeWidth="12" />
            <circle cx="70" cy="70" r={radius} fill="none" stroke="#f97316" strokeWidth="12" strokeDasharray={circumference} strokeDashoffset={dash} strokeLinecap="round" transform="rotate(-90 70 70)" />
          </svg>
          <strong>{amount(eaten.calories)} kcal</strong>
          <span>{left === null ? "Finish your plan" : `${amount(left)} left`}</span>
        </div>
      </section>
      <div className="macros">
        {macros.map(([label, value, goalValue]) => (
          <div className="stat" key={label}>
            <span>{label}</span>
            <b>{amount(value)}</b>
            <span>{goalValue === null ? "" : `of ${amount(goalValue)} g`}</span>
          </div>
        ))}
      </div>
    </>
  );
}
