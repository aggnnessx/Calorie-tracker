import { redirect } from "next/navigation";
import { FoodForm } from "@/components/food-form";
import { Notice } from "@/components/shell";
import { allergens, categories } from "@/lib/data";
import { one } from "@/lib/format";
import { requireIdentity } from "@/lib/session";

export default async function NewFoodPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const account = await requireIdentity();
  if (account.role !== "admin") redirect("/");
  const query = await searchParams;
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Staff</p>
          <h1>Add food</h1>
          <p className="lead">New dishes use the shared placeholder picture.</p>
        </div>
      </section>
      <Notice error={one(query.error)} />
      <FoodForm food={null} categories={await categories()} allergens={await allergens()} />
    </>
  );
}
