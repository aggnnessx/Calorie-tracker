import { notFound, redirect } from "next/navigation";
import { FoodForm } from "@/components/food-form";
import { Notice } from "@/components/shell";
import { allergens, categories, getFood } from "@/lib/data";
import { one } from "@/lib/format";
import { requireIdentity } from "@/lib/session";

export default async function EditFoodPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const account = await requireIdentity();
  if (account.role !== "admin") redirect("/");
  const foodId = Number((await params).id);
  if (!Number.isInteger(foodId)) notFound();
  const food = await getFood(foodId);
  if (!food) notFound();
  const query = await searchParams;
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Staff</p>
          <h1>Edit food</h1>
        </div>
      </section>
      <Notice error={one(query.error)} />
      <FoodForm food={food} categories={await categories()} allergens={await allergens()} />
    </>
  );
}
