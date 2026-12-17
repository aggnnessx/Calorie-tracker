import { redirect } from "next/navigation";
import { saveProfile } from "@/app/actions";
import { PlanForm } from "@/components/plan-form";
import { Notice } from "@/components/shell";
import { allergens, getProfile } from "@/lib/data";
import { one } from "@/lib/format";
import { ownerOf, requireIdentity } from "@/lib/session";

export default async function ProfilePage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const identity = await requireIdentity();
  const profile = await getProfile(ownerOf(identity));
  if (!profile) redirect("/onboarding");
  const query = await searchParams;
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Profile</p>
          <h1>{identity.name || "Your plan"}</h1>
          <p className="lead">Saving here writes a new calorie target from the same formula.</p>
        </div>
      </section>
      <Notice error={one(query.error)} />
      <PlanForm action={saveProfile} allergens={await allergens()} profile={profile} submit="Update plan" />
    </>
  );
}
