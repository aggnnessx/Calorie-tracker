import { randomBytes } from "node:crypto";
import { cookies } from "next/headers";
import { sql } from "./db";
import { configuredStaffEmail, hashPassword, normalizeEmail, roleForEmail, validateLogin, validateRegister, verifyPassword, type FieldErrors } from "./passwords";

const COOKIE = "uca_session";
const SESSION_DAYS = 14;

export { validateLogin, validateRegister };

export type Account = {
  id: number;
  email: string;
  name: string;
  role: "student" | "admin";
  onboardingDone: boolean;
};

type UserRow = {
  id: number;
  email: string;
  password_hash: string;
  full_name: string;
  role: string;
  is_active: boolean;
  onboarding_done: boolean;
};

function mapAccount(row: UserRow): Account {
  return {
    id: Number(row.id),
    email: row.email,
    name: row.full_name,
    role: row.role === "admin" ? "admin" : "student",
    onboardingDone: Boolean(row.onboarding_done),
  };
}

async function writeSession(userId: number): Promise<void> {
  const id = randomBytes(32).toString("hex");
  const expires = new Date(Date.now() + SESSION_DAYS * 24 * 60 * 60 * 1000);
  await sql("insert into sessions (id, user_id, expires_at) values ($1, $2, $3)", [id, userId, expires.toISOString()]);
  const jar = await cookies();
  jar.set(COOKIE, id, {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    expires,
  });
}

async function syncStaffRoles(): Promise<void> {
  const staff = configuredStaffEmail();
  await sql(
    `update users
     set role = case when $1 <> '' and email = $1 then 'admin' else 'student' end
     where role = 'admin' or ($1 <> '' and email = $1)`,
    [staff],
  );
}

export async function currentAccount(): Promise<Account | null> {
  const token = (await cookies()).get(COOKIE)?.value ?? "";
  if (!/^[a-f0-9]{64}$/.test(token)) return null;
  await syncStaffRoles();
  const rows = await sql<UserRow>(
    `select u.id, u.email, u.password_hash, u.full_name, u.role, u.is_active, u.onboarding_done
     from sessions s
     join users u on u.id = s.user_id
     where s.id = $1 and s.expires_at > now() and u.is_active`,
    [token],
  );
  return rows[0] ? mapAccount(rows[0]) : null;
}

export async function registerAccount(input: { fullName: string; email: string; password: string; confirm: string }): Promise<{ account?: Account; errors: FieldErrors }> {
  const errors = validateRegister(input);
  if (Object.keys(errors).length > 0) return { errors };
  const email = normalizeEmail(input.email);
  const existing = await sql<{ id: number }>("select id from users where email = $1", [email]);
  if (existing.length > 0) return { errors: { email: "That email is already registered." } };
  const hash = await hashPassword(input.password);
  const created = await sql<{ id: number }>(
    `insert into users (email, password_hash, full_name, role)
     values ($1, $2, $3, $4)
     returning id`,
    [email, hash, input.fullName.trim(), roleForEmail(email, configuredStaffEmail())],
  );
  const id = Number(created[0].id);
  await syncStaffRoles();
  await writeSession(id);
  const account = await currentAccount();
  return { account: account ?? undefined, errors: {} };
}

export async function loginAccount(input: { email: string; password: string }): Promise<{ account?: Account; errors: FieldErrors }> {
  const errors = validateLogin(input);
  if (Object.keys(errors).length > 0) return { errors };
  const email = normalizeEmail(input.email);
  const rows = await sql<UserRow>(
    "select id, email, password_hash, full_name, role, is_active, onboarding_done from users where email = $1",
    [email],
  );
  const user = rows[0];
  const matches = user ? await verifyPassword(input.password, user.password_hash) : false;
  if (!user || !user.is_active || !matches) {
    return { errors: { email: "Those details do not match our records." } };
  }
  await syncStaffRoles();
  await writeSession(user.id);
  return { account: { ...mapAccount(user), role: roleForEmail(user.email, configuredStaffEmail()) }, errors: {} };
}

export async function logoutAccount(): Promise<void> {
  const token = (await cookies()).get(COOKIE)?.value ?? "";
  if (token) await sql("delete from sessions where id = $1", [token]);
  (await cookies()).set(COOKIE, "", { httpOnly: true, sameSite: "lax", secure: process.env.NODE_ENV === "production", path: "/", maxAge: 0 });
}

export async function markOnboarded(userId: number): Promise<void> {
  await sql("update users set onboarding_done = true where id = $1", [userId]);
}
