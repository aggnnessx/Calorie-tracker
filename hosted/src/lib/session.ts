import { headers } from "next/headers";
import { redirect } from "next/navigation";
import { getIdentity, type VerifiedIdentity } from "../../cursor/identity";

export function ownerOf(identity: VerifiedIdentity): string {
  return `${identity.stage}:${identity.sub}`;
}

export async function currentIdentity(): Promise<VerifiedIdentity | null> {
  const identity = await getIdentity(await headers());
  if (!identity.verified) return null;
  return identity;
}

export async function requireIdentity(): Promise<VerifiedIdentity> {
  const identity = await currentIdentity();
  if (!identity) redirect("/sign-in");
  return identity;
}
