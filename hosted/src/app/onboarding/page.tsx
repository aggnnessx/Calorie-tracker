import { redirect } from "next/navigation";
import { saveOnboarding } from "@/app/actions";
import { PlanForm } from "@/components/plan-form";
import { Notice } from "@/components/shell";
import { allergens, getProfile } from "@/lib/data";
import { one } from "@/lib/format";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function OnboardingPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const identity = await requireIdentity();
  if (identity.role === "admin") redirect("/admin/foods");
  if (await getProfile(ownerOf(identity))) redirect("/dashboard");
  const query = await searchParams;
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Your plan</p>
          <h1>Start here</h1>
          <p className="lead">Sex, age, height, weight, and activity set a Mifflin–St Jeor target. Allergens stay off your plates.</p>
        </div>
      </section>
      <Notice error={one(query.error)} />
      <PlanForm action={saveOnboarding} allergens={await allergens()} profile={null} submit="Save my plan" />
    </>
  );
}
