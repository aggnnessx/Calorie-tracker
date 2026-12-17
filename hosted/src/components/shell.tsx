import Link from "next/link";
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
  const identity = await currentIdentity();
  const profile = identity ? await getProfile(ownerOf(identity)) : null;
  const name = identity?.name || "Signed in";
  return (
    <>
      <header className="site-header">
        <div className="wrap">
          <Link className="brand" href="/">UCA Calorie Tracker</Link>
          {profile ? (
            <nav className="nav">
              {links.map(([href, label]) => (
                <Link key={href} href={href}>{label}</Link>
              ))}
            </nav>
          ) : identity ? (
            <nav className="nav">
              <Link href="/onboarding">Start your plan</Link>
            </nav>
          ) : null}
          {identity ? <span className="who">{name}</span> : null}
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
