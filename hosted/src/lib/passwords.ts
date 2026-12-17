import { randomBytes, scrypt, timingSafeEqual } from "node:crypto";
import { promisify } from "node:util";

const scryptAsync = promisify(scrypt);

export type FieldErrors = Record<string, string>;

export function normalizeEmail(value: string): string {
  return value.trim().toLowerCase();
}

export function roleForEmail(email: string, staffEmail: string): "admin" | "student" {
  const staff = normalizeEmail(staffEmail);
  if (staff === "") return "student";
  return normalizeEmail(email) === staff ? "admin" : "student";
}

export function configuredStaffEmail(): string {
  return normalizeEmail(process.env.CAFETERIA_ADMIN_EMAIL ?? "");
}

export function validateRegister(input: { fullName: string; email: string; password: string; confirm: string }): FieldErrors {
  const errors: FieldErrors = {};
  const fullName = input.fullName.trim();
  const email = normalizeEmail(input.email);
  if (fullName === "") errors.full_name = "Full name is required.";
  else if (fullName.length > 120) errors.full_name = "Full name is too long.";
  if (email === "" || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 190) {
    errors.email = "Enter a valid email.";
  }
  if (input.password.length < 8) errors.password = "Use at least 8 characters.";
  else if (input.password.length > 200) errors.password = "Password is too long.";
  if (input.confirm !== input.password) errors.password_confirm = "Passwords do not match.";
  return errors;
}

export function validateLogin(input: { email: string; password: string }): FieldErrors {
  const errors: FieldErrors = {};
  const email = normalizeEmail(input.email);
  if (email === "" || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 190) {
    errors.email = "Enter a valid email.";
  }
  if (input.password === "" || input.password.length > 200) errors.password = "Enter your password.";
  return errors;
}

export async function hashPassword(password: string): Promise<string> {
  const salt = randomBytes(16);
  const key = (await scryptAsync(password, salt, 32)) as Buffer;
  return `scrypt$${salt.toString("hex")}$${key.toString("hex")}`;
}

export async function verifyPassword(password: string, stored: string): Promise<boolean> {
  const parts = stored.split("$");
  if (parts.length !== 3 || parts[0] !== "scrypt") return false;
  const salt = Buffer.from(parts[1], "hex");
  const expected = Buffer.from(parts[2], "hex");
  if (salt.length === 0 || expected.length === 0) return false;
  const key = (await scryptAsync(password, salt, expected.length)) as Buffer;
  if (key.length !== expected.length) return false;
  return timingSafeEqual(key, expected);
}
