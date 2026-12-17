import assert from "node:assert/strict";
import { test } from "node:test";
import { hashPassword, roleForEmail, validateLogin, validateRegister, verifyPassword } from "./passwords.ts";

test("registration rejects a short password and a mismatch", () => {
  const errors = validateRegister({
    fullName: "Aida Student",
    email: "aida@uca.edu",
    password: "short",
    confirm: "other",
  });
  assert.equal(typeof errors.password, "string");
  assert.equal(errors.password_confirm, "Passwords do not match.");
});

test("login does not say which field was wrong when the email is valid", () => {
  const errors = validateLogin({ email: "aida@uca.edu", password: "" });
  assert.equal(errors.email, undefined);
  assert.equal(typeof errors.password, "string");
});

test("only the configured email can edit the catalog", () => {
  assert.equal(roleForEmail("aida@uca.edu", ""), "student");
  assert.equal(roleForEmail("person@example.com", "person@example.com"), "admin");
  assert.equal(roleForEmail("Person@Example.com", "person@example.com"), "admin");
  assert.equal(roleForEmail("aida@uca.edu", "person@example.com"), "student");
});

test("a password hash verifies only the same password", async () => {
  const hash = await hashPassword("correct-horse");
  assert.equal(await verifyPassword("correct-horse", hash), true);
  assert.equal(await verifyPassword("other-horse", hash), false);
  assert.equal(hash.includes("correct-horse"), false);
});
