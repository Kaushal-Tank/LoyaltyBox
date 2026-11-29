# Test report

Two parts:

1. **Automated tests** – `tests/run_tests.php`, 99 checks, **actually executed**; results below.
2. **Manual test plan** – for things a script cannot judge (appearance, JavaScript, two people at once). **These have NOT been run yet** – the result column is empty on purpose, for you to fill in.

---

## 1. Automated tests

### How to run

```
cd C:\xampp\htdocs\loyaltybox
C:\xampp\php\php.exe tests\run_tests.php          (Windows XAMPP)
php tests/run_tests.php                           (macOS / Linux)
```

Needs MySQL running, and the `mysqli` and `curl` PHP extensions (both enabled in XAMPP). Exit code is `0` when everything passes, `1` otherwise.

### What the runner does

1. Creates a throw-away database **`loyaltybox_test`** (never your real `loyaltybox`) from `tests/test_schema.sql`, plus seed data: 1 admin, 1 product, 3 codes, 3 rewards.
2. Copies the project to a temp folder, points it at the test database with environment variables and starts PHP's built-in server on `127.0.0.1:8099`.
3. Uses curl with cookie jars as separate "browsers" (two customers + one admin), submits real forms, follows redirects, then checks both the **page text** and the **database rows**.
4. Drops the test database, deletes the temp folder and stops the server – even if a test fails.

### Results of the executed run

| | |
|---|---|
| Date | 2026-11-29 |
| PHP | 8.3.6 (CLI) |
| Database | MariaDB 10.11.14 |
| Schema | `tests/test_schema.sql` – **inferred** from the code (real `loyaltybox.sql` was not available) |
| **Result** | **99 of 99 checks passed** |

Full output: [`last_run_output.txt`](last_run_output.txt)

| Section | What is checked | Checks | Result |
|---|---|---|---|
| A. Database connection | `db.php` connects, uses `utf8mb4`, shows a friendly error for a wrong database / user / password | 4 | ✅ 4/4 |
| B. Access control | Logged-out users are redirected from customer and admin pages | 3 | ✅ 3/3 |
| C. Registration | Bad email / mobile / password rejected; nothing saved on failure; valid sign-up creates customer + points row; password hashed; duplicate email rejected | 9 | ✅ 9/9 |
| D. Customer login | Wrong password, SQL-injection string, correct login, dashboard opens | 4 | ✅ 4/4 |
| E. Claim codes | Bad format, unknown code, valid claim (balance, code status, transaction), double claim, second customer, lower-case input | 10 | ✅ 10/10 |
| F. Redeem rewards | Too expensive, inactive reward, successful redeem (deduction, Pending row, ledger row) | 7 | ✅ 7/7 |
| G. Customer profile | Validation, duplicate email, **HTML escaping (XSS)**, password change rules, old/new password login | 9 | ✅ 9/9 |
| H. Admin login & session separation | Wrong password, SQL-injection string, login; customer cannot open admin pages and vice versa | 6 | ✅ 6/6 |
| I. Admin products | Price / points validation, add product | 3 | ✅ 3/3 |
| J. Admin product codes | Quantity limits (0, 501), unknown product, generating 25 codes: format `LB-XXXX-XXXX`, all unused, all unique | 8 | ✅ 8/8 |
| K. Deleting products | Blocked when codes exist; allowed when none | 2 | ✅ 2/2 |
| L. Admin rewards | Points / status validation, add, delete, deactivate-instead-of-delete when redeemed | 6 | ✅ 6/6 |
| M. Redemption workflow | Only valid status steps allowed; reject refunds exactly once; refund ledger row; unknown id handled | 10 | ✅ 10/10 |
| N. Page load checks | Admin customer list and detail pages, unknown customer id handled, and every other admin and customer page returns HTTP 200 with no PHP warnings or fatal errors | 14 | ✅ 14/14 |
| O. Logout | Both portals log out and lock again | 4 | ✅ 4/4 |
| | **Total** | **99** | ✅ **99/99** |

### Do the tests really catch bugs? (mutation check)

Three deliberate breakages were made in a *copy* of the project; each was caught, and after restoring the code the suite returned to 99/99.

| Deliberate break | Failing checks |
|---|---|
| Admin may reject a request in any status (removed the `Pending` guard) | M3, M4, M5, M7, M8, M9, M10 (7) |
| `e()` stops escaping HTML | G4 (1) |
| `require_admin()` stops checking the session | B2, H5, O4 (3) |

### What the automated tests do NOT cover

- Appearance, CSS and responsive layout (the CSS is not in the project zip).
- JavaScript behaviour (modals, search/filter, sidebar) – see the manual plan.
- Two requests at the same instant (the built-in server is single-threaded), so the row-locking logic is not proven by tests.
- The **real** `loyaltybox.sql`. Re-run with your own file: `SCHEMA_FILE=../loyaltybox.sql php tests/run_tests.php` (any `CREATE DATABASE` / `USE` line in it is ignored on purpose).
- Run on **your** XAMPP: this report is from a Linux container.

### If a test fails on your machine

| Message | Likely cause |
|---|---|
| `Cannot connect to MySQL … Connection refused` | MySQL is not started in XAMPP |
| `Access denied` | Set `DB_USER` / `DB_PASS` environment variables before running |
| `Could not start the test web server on port 8099` | Port in use – close the other program, or edit `$port` at the top of `run_tests.php` |
| `Schema error` | Your `SCHEMA_FILE` uses features the server rejects – read the printed SQL error |
| Many `[FAIL]` after using your real SQL | A column or status value differs from what the code expects – compare with `ARCHITECTURE.md` section 3 |

---

## 2. Manual test plan (not yet executed)

Preconditions: XAMPP running, real `loyaltybox.sql` imported, layout/CSS files present, one admin account and at least one product, code and reward in the database. Fill in **Result** (Pass/Fail) and **Notes** when you run each case.

| ID | Area | Steps | Expected result | Result | Notes |
|---|---|---|---|---|---|
| M-01 | Connection | Open `http://localhost/loyaltybox/test_db.php` | Green success message and "All required tables were found" | | |
| M-02 | Connection | Stop MySQL in XAMPP, reload any page | Short "Database connection failed" message, no PHP stack trace | | |
| M-03 | Registration (UI) | Submit the register form with an invalid mobile | Browser shows the 10-digit hint; the server message also appears if the browser check is bypassed | | |
| M-04 | Login flow | Register → login → logout in a real browser | Lands on dashboard; after logout the Back button does not show private data | | |
| M-05 | Flash messages | Claim a valid code, then an invalid one | Green success box, then red error box; both disappear after a page refresh | | |
| M-06 | Sidebar (mobile) | Shrink the window below tablet width, open the menu icon | Sidebar slides in with the overlay; clicking the overlay closes it | | |
| M-07 | Modals | Admin → Rewards → Edit | Modal opens with the reward's current values pre-filled; clicking outside closes it | | |
| M-08 | Table search / filter | Admin → Redemptions: type a customer name, then choose a status | Rows are filtered live without reloading | | |
| M-09 | Profile edit | Customer → My Profile → Edit → Cancel | Fields unlock on Edit; Cancel restores the original values and locks them again | | |
| M-10 | Dashboard chart | Admin → Dashboard after claiming codes | The monthly claims chart shows the right month and count | | |
| M-11 | Rewards progress | Customer with fewer points than a reward costs | Button reads "Need N more points" and is disabled; progress bar matches the percentage | | |
| M-12 | Double claim race | Open the same unused code in two browsers, press **Claim** in both as close together as possible | Exactly one succeeds; balance increases once; the other says "already been claimed" | | |
| M-13 | Double approve race | Two admin tabs on the same Pending request; press **Reject** in both | Points refunded once only | | |
| M-14 | Real-schema test run | `SCHEMA_FILE=../loyaltybox.sql php tests/run_tests.php` on your machine | 99 of 99 pass (or the failures point to differences between your SQL and ARCHITECTURE.md) | | |
| M-15 | Cross-browser | Repeat M-04 in Chrome and Firefox | Same behaviour in both | | |
