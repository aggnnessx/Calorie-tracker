import Link from "next/link";
import { logout } from "@/app/actions";
import { getProfile } from "@/lib/data";
import { currentIdentity, ownerOf } from "@/lib/session";

const links = [
  ["/", "Menu"],
  ["/diary", "Diary"],
  ["/dashboard", "Today"],
  ["/planner", "Planner"],
  ["/stats", "Week"],
  ["/weight", "Weight"],
  ["/goals", "Goals"],
  ["/profile", "Profile"],
];

export async function Shell({ children }: { children: React.ReactNode }) {
  const account = await currentIdentity();
  const profile = account?.role === "student" ? await getProfile(ownerOf(account)) : null;
  return (
    <>
      <header className="site-header">
        <div className="wrap">
          <Link className="brand" href="/">UCA Calorie Tracker</Link>
          {account?.role === "admin" ? (
            <nav className="nav">
              <Link href="/">Menu</Link>
              <Link href="/admin/foods">Foods</Link>
            </nav>
          ) : profile ? (
            <nav className="nav">
              {links.map(([href, label]) => (
                <Link key={href} href={href}>{label}</Link>
              ))}
            </nav>
          ) : account ? (
            <nav className="nav">
              <Link href="/onboarding">Start your plan</Link>
            </nav>
          ) : (
            <nav className="nav">
              <Link href="/login">Log in</Link>
              <Link href="/register">Register</Link>
            </nav>
          )}
          {account ? (
            <form action={logout} className="who">
              <span>{account.name}</span>
              <button className="btn ghost" type="submit">Log out</button>
            </form>
          ) : null}
        </div>
      </header>
      <main>
        <div className="wrap">{children}</div>
      </main>
    </>
  );
}

export function Notice({ error }: { error: string }) {
  if (!error) return null;
  return <p className="notice">{error}</p>;
}
