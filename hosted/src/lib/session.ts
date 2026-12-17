import { redirect } from "next/navigation";
import { currentAccount, type Account } from "./auth";

export type { Account };

export function ownerOf(account: Account): string {
  return `user:${account.id}`;
}

export async function currentIdentity(): Promise<Account | null> {
  return currentAccount();
}

export async function requireIdentity(): Promise<Account> {
  const account = await currentAccount();
  if (!account) redirect("/login");
  return account;
}
