# Assumptions

Every gap that had to be filled while connecting the database, writing the documentation and building the tests – what was missing, what was chosen, and why. Items marked **⚠ verify** can make something here wrong if your real project differs.

---

## A. Gaps in the material I was given

| # | Gap | What I chose | Why | Risk |
|---|---|---|---|---|
| A1 | **`loyaltybox.sql` was not in the uploaded zip**, so the real database name could not be read. | Default database name `loyaltybox`. | It is the only hint in the project: the original `includes/db.php` stub showed `mysqli_connect('localhost', 'root', '', 'loyaltybox')` in a comment. | ⚠ verify. If your SQL uses another name, change `$db_name` (or set `DB_NAME`). `test_db.php` says "Unknown database" if it is wrong. |
| A2 | **No table definitions** to document in ARCHITECTURE.md. | Inferred the 8 tables and their columns from every `SELECT / INSERT / UPDATE` in the PHP code (`customers`, `customer_points`, `products`, `product_codes`, `rewards`, `reward_redemptions`, `points_transactions`, `admins`). | The code is the only source of truth available; column names are certain, types are not. | ⚠ verify. Column **names** come directly from the queries. **Types, lengths, UNIQUE keys, foreign keys and ENUM values** are educated guesses. |
| A3 | **Layout files are missing:** `includes/head.php`, `includes/foot.php`, `includes/customer_footer.php`, `includes/admin_footer.php`, plus any CSS (`assets/css/`). Pages `include` them. | **Did not create them in the project.** For the automated tests only, empty stand-in files are created inside a temporary copy. | You asked me not to rewrite or change unrelated files, and the design (CSS) cannot be guessed. | Without the real files, pages look unstyled or show warnings. Add them from your original project. |
| A4 | **Admin username and password are unknown** (they live in `loyaltybox.sql`). | README says "check the `admins` table" and shows how to generate a new hash with `password_hash`. | Inventing credentials would be wrong and unsafe. | None. |
| A5 | **No deployed URL.** | README states "none – local XAMPP project". | Nothing in the project or your messages mentions hosting. | None. |
| A6 | **There is no `index.php`**, so `http://localhost/loyaltybox/` has no landing page. | README links straight to `customer/login.php` and `admin/login.php`. | Did not add pages you did not ask for. | Visitors to the root folder see a directory listing. |

## B. Decisions about the database connection

| # | Decision | Why |
|---|---|---|
| B1 | Replaced the existing placeholder `includes/db.php` instead of creating a second file. | The project already loads this file through `auth.php`; a second connection file would create duplicate connections. |
| B2 | Variable name stays `$conn`. | All ~20 pages and `auth.php` already use `$conn`; keeping it means no other file changes. |
| B3 | Default XAMPP settings: host `localhost`, user `root`, empty password, charset `utf8mb4`. | Stated in your requirements. |
| B4 | **Settings are read with `getenv('DB_…') ?: 'default'`.** My first version of `db.php` hard-coded the values. | You asked for a `.env.example`, and a hard-coded file would make it decoration. With `getenv()` the same file still works unchanged on XAMPP (defaults apply) and can be configured on a server – and the tests can point it at a separate test database. PHP does **not** read `.env` files by itself, so `.env.example` documents *environment variables*, not a file XAMPP loads. |
| B5 | `db.php` shows the MySQL error message when the connection fails. | Helpful for a college project. Should be hidden on a public server (listed in ARCHITECTURE.md limitations). |
| B6 | `test_db.php` also checks that the 8 expected tables exist. | A connection can succeed while the SQL import was forgotten; this catches it. The table list is from A2, so a different table name would be reported as "missing". |

## C. Decisions about the tests

| # | Decision | Why |
|---|---|---|
| C1 | Tests run against a **separate database `loyaltybox_test`**, created and dropped automatically. The name is fixed in the code. | Tests register users, claim codes and delete rewards; they must never touch real data. The runner also strips any `CREATE DATABASE` / `USE` line from a schema file so it cannot redirect into the real database. |
| C2 | Tests use `tests/test_schema.sql`, the schema **inferred in A2**. | The real SQL was unavailable. Run `SCHEMA_FILE=../loyaltybox.sql php tests/run_tests.php` to use your real structure. A test could behave differently on the real schema (for example a stricter constraint). |
| C3 | The runner is a plain PHP script using curl against PHP's built-in web server (port 8099), not PHPUnit. | No Composer allowed; works with the PHP that ships with XAMPP. |
| C4 | Tests check **HTTP behaviour and database state**, not how pages look. | There is no CSS in the zip (A3); layout cannot be judged. The JavaScript UI is covered only by the manual plan in `tests/TEST_REPORT.md`, which has **not been executed**. |
| C5 | Concurrency (two people claiming the same code at the same instant) is **not tested**. | The built-in server handles one request at a time. The code uses `FOR UPDATE` and guarded updates, but this is unproven by tests. |
| C6 | Test results were produced on **PHP 8.3.6 + MariaDB 10.11** in a Linux container, not on your XAMPP. | That was the environment available. XAMPP uses a recent PHP 8.x and MariaDB, so results should match, but they have not been run there. |

## D. Decisions about the documentation

| # | Decision | Why |
|---|---|---|
| D1 | Behaviour in README/ARCHITECTURE was taken from **reading the code and from the passing tests**, not from running the UI in a browser. | No browser or CSS was available. |
| D2 | Described "points are deducted at request time and refunded on rejection" as an intended design rule. | It is how `customer/rewards.php` and `admin/redemptions.php` are written, and the tests confirm it. Whether this was your intended business rule is an assumption. |
| D3 | Listed missing CSRF protection and rate-limiting under "Limitations" instead of adding them. | You asked me not to rewrite existing functionality; they are reported, not changed. |
| D4 | `.gitignore` added (ignores `.env` and `test_db.php`). | Supports "never commit secrets" and the instruction to delete the temporary test file. Delete it if you do not use Git. |
| D5 | **`AI_LOG.md` only contains interactions that really happened in this conversation**, plus one issue clearly marked as found in code of unknown origin. | I cannot see your earlier AI sessions, and inventing prompts or mistakes would be dishonest. See the note at the top of that file. |
