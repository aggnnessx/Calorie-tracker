import Link from "next/link";
import { redirect } from "next/navigation";
import { login } from "@/app/actions";
import { Notice } from "@/components/shell";
import { one } from "@/lib/format";
import { currentIdentity } from "@/lib/session";

export default async function LoginPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const account = await currentIdentity();
  if (account?.role === "admin") redirect("/admin/foods");
  if (account) redirect("/dashboard");
  const query = await searchParams;
  return (
    <section className="hero">
      <div>
        <p className="eyebrow">Account</p>
        <h1>Log in</h1>
        <p className="lead">Use the email and password you registered with.</p>
        <Notice error={one(query.error)} />
        <form action={login} className="card form-grid">
          <label className="wide">
            Email
            <input name="email" type="email" autoComplete="username" required maxLength={190} />
          </label>
          <label className="wide">
            Password
            <input name="password" type="password" autoComplete="current-password" required maxLength={200} />
          </label>
          <div className="wide actions">
            <button className="btn" type="submit">Log in</button>
            <Link className="btn ghost" href="/register">Create an account</Link>
          </div>
        </form>
      </div>
    </section>
  );
}
