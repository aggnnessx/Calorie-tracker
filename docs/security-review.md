# Security checklist

Reviewed the PHP that talks to MySQL, the views that print data, and the session cookie.

## Checklist

- [x] Prepared statements. PDO uses real prepares (`ATTR_EMULATE_PREPARES` is false). User values are bound, including search text, emails, dates, portions, and ids. `query()` is only used for the fixed category and allergen lists.
- [x] The `IN (...)` list in `MenuRepository` is built from generated placeholders. The bound values are integers that already came from the database.
- [x] Ids from the query string are cast to int. Dates go through `MenuService::normalizeDate` and are rejected unless they are a real `Y-m-d`.
- [x] Output escaping. Views print text with `e()`, which runs `htmlspecialchars`. JSON embedded in a page uses the `JSON_HEX_*` flags.
- [x] Search wildcards. `%` and `_` in a food search are escaped, so a search for `%` does not return every dish. The value is still bound.
- [x] CSRF on every POST, including the diary and planner API. A bad token on `/api/...` returns JSON with status 419. A bad token on a browser form shows the 419 page, with a link back to the page that sent it instead of a POST-only address such as `/diary/add`.
- [x] IDOR. Diary, goal, profile, and weight queries include the session `user_id`. The client never chooses whose rows are read or changed. Food and the daily menu are shared catalog data, and the write screens sit behind the admin check.
- [x] Session cookie. `HttpOnly` and `SameSite=Lax` are set. `Secure` is set when the request is HTTPS (`HTTPS` or `X-Forwarded-Proto`), and left off on local HTTP so XAMPP still logs in. `use_strict_mode` and `use_only_cookies` are on. Logout clears the cookie with the same flags.
- [x] Open redirects. The login return path must start with a single `/` and must not contain `:`, `\`, or a line break. `redirect()` strips carriage returns and newlines before it sets `Location`.

## Left as-is

- The menu test deletes fixed dates with `exec`. Those dates are constants in the test, not request input.
- `isAdmin()` trusts the role stored in the server session. The role is written at login from the users table.
