import { redirect } from "next/navigation";
import { currentIdentity } from "@/lib/session";

export default async function SignInPage() {
  if (await currentIdentity()) redirect("/");
  return (
    <section className="hero">
      <div>
        <p className="eyebrow">UCA Calorie Tracker</p>
        <h1>Sign in to open the cafeteria</h1>
        <p className="lead">This demo opens for people signed in to Grok Build. There is no separate campus password.</p>
      </div>
    </section>
  );
}
