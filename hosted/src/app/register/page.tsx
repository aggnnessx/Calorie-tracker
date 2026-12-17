import Link from "next/link";
import { redirect } from "next/navigation";
import { register } from "@/app/actions";
import { Notice } from "@/components/shell";
import { one } from "@/lib/format";
import { currentIdentity } from "@/lib/session";

export default async function RegisterPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  if (await currentIdentity()) redirect("/");
  const query = await searchParams;
  return (
    <section className="hero">
      <div>
        <p className="eyebrow">Account</p>
        <h1>Register</h1>
        <p className="lead">Create a student account. The cafeteria catalog is edited only from the staff email.</p>
        <Notice error={one(query.error)} />
        <form action={register} className="card form-grid">
          <label className="wide">
            Full name
            <input name="full_name" required maxLength={120} autoComplete="name" />
          </label>
          <label className="wide">
            Email
            <input name="email" type="email" required maxLength={190} autoComplete="username" />
          </label>
          <label>
            Password
            <input name="password" type="password" required minLength={8} maxLength={200} autoComplete="new-password" />
          </label>
          <label>
            Confirm password
            <input name="password_confirm" type="password" required minLength={8} maxLength={200} autoComplete="new-password" />
          </label>
          <div className="wide actions">
            <button className="btn" type="submit">Create account</button>
            <Link className="btn ghost" href="/login">I already have an account</Link>
          </div>
        </form>
      </div>
    </section>
  );
}
