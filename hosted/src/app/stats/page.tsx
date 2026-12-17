import { redirect } from "next/navigation";
import { caloriesByDay, getProfile, latestGoal } from "@/lib/data";
import { addDays, amount, dayLabel, todayIso } from "@/lib/format";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function StatsPage() {
  const identity = await requireIdentity();
  const owner = ownerOf(identity);
  if (!(await getProfile(owner))) redirect("/onboarding");
  const goal = await latestGoal(owner);
  const end = todayIso();
  const start = addDays(end, -6);
  const totals = await caloriesByDay(owner, start, end);
  const days = Array.from({ length: 7 }, (_, index) => {
    const date = addDays(start, index);
    return { date, label: dayLabel(date), calories: totals.get(date) ?? 0 };
  });
  const scale = Math.max(goal?.calories ?? 0, ...days.map((day) => day.calories), 1);
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">This week</p>
          <h1>Calories</h1>
          <p className="lead">What you logged on each of the last seven days{goal ? `, with ${goal.calories} kcal as the target` : ""}.</p>
        </div>
        <aside className="stat">
          <span>Target</span>
          <b>{goal ? goal.calories : "—"}</b>
        </aside>
      </section>
      <section className="card bars">
        {days.map((day) => (
          <div className="bar-row" key={day.date}>
            <span>{day.label}</span>
            <div className="track"><span style={{ width: `${(day.calories / scale) * 100}%` }} /></div>
            <span>{amount(day.calories)}</span>
          </div>
        ))}
      </section>
    </>
  );
}
