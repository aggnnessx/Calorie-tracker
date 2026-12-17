import Link from "next/link";
import { redirect } from "next/navigation";
import { searchFoods } from "@/lib/data";
import { amount, one } from "@/lib/format";
import { requireIdentity } from "@/lib/session";

export default async function AdminFoodsPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const account = await requireIdentity();
  if (account.role !== "admin") redirect("/");
  const query = await searchParams;
  const q = one(query.q);
  const foods = await searchFoods(q);
  return (
    <>
      <section className="hero">
        <div>
          <p className="eyebrow">Staff</p>
          <h1>Foods</h1>
          <p className="lead">The cafeteria catalog. Students see every active dish.</p>
          <Link className="btn" href="/admin/foods/new">Add food</Link>
        </div>
      </section>
      <form className="filters" method="get">
        <label>
          Search
          <input name="q" type="search" defaultValue={q} placeholder="Name or description" />
        </label>
        <button className="btn" type="submit">Search</button>
      </form>
      <table>
        <thead>
          <tr><th>Name</th><th>Category</th><th>kcal</th><th>Active</th></tr>
        </thead>
        <tbody>
          {foods.length === 0 ? <tr><td colSpan={4}>No foods match that search.</td></tr> : null}
          {foods.map((food) => (
            <tr key={food.id}>
              <td><Link href={`/admin/foods/${food.id}`}>{food.name}</Link></td>
              <td>{food.category_name}</td>
              <td>{amount(food.calories)}</td>
              <td>{food.is_active ? "Yes" : "No"}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </>
  );
}
