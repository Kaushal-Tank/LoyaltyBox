# AI Log

**Tool used:** Claude (Anthropic) in a chat session, with a sandbox that could read the uploaded zip, run PHP and run a MariaDB server.

> **Read this first – what this log is and is not.**
> This log only contains interactions that really happened in the session in which the database connection, documentation and tests were produced. I (the AI) cannot see any earlier conversations in which the rest of the project was built, so I have not invented them. Nothing below is made up, including the mistakes.
> **If you used AI earlier to build the pages, add those prompts as extra entries** (copy the format below). Your submission is stronger with your own first-hand history; the entries here are a verified starting point.

---

## Summary table

| # | Interaction | Outcome | AI wrong? |
|---|---|---|---|
| 1 | Database connection brief | `db.php` + `test_db.php` written after inspecting the project | – |
| 2 | Missing SQL file and layout files | Reported instead of silently invented | Found in code (Case 3) |
| 3 | "Write README, ASSUMPTIONS, AI_LOG, ARCHITECTURE, tests, .env.example" | Six deliverables + test suite | – |
| 4 | First run of the test suite | 97/99 passed; 2 failures traced to the AI's own test | **Case 1** |
| 5 | Planning `.env.example` | Discovered the earlier `db.php` design was inadequate; revised | **Case 2** |
| 6 | Checking that the tests can fail (mutation check) | 3 deliberate breakages, all caught | – |
| 7 | Running `test_db.php` for real | Verified success and both failure paths | – |
| 8 | Checking documentation claims against the code | Two claims verified before being kept | – |

---

## Interaction 1 – Database connection brief

**Prompt (summarised from the user's brief):** *Act as a PHP developer; create a working mysqli connection in `db.php` using default XAMPP settings and the database name from `loyaltybox.sql`; keep settings in one place; include it with `require_once`; do not create duplicate connection files; create a temporary `test_db.php`; do not change the database structure or rewrite functionality; inspect the project first.*

**What the AI did:** Unzipped the project and listed every file *before* writing code. Searched for existing connections with `grep` (`mysqli_connect`, `new mysqli`, `PDO`, `$conn`). Found that `includes/db.php` already existed as a placeholder and that `includes/auth.php` already loads it once for every page. So it **replaced the placeholder instead of creating a second file** and changed no other PHP file.

**Result:** `includes/db.php` (try/catch, `utf8mb4`, one `$conn`) and `test_db.php`.

---

## Interaction 2 – Missing SQL file and missing layout files

**Prompt:** (same brief – "read `loyaltybox.sql` to identify the exact database name").

**What the AI did:** The zip contained no `.sql` file. Rather than guess silently, it searched the code for any hint of the name, found `'loyaltybox'` in the stub's comment, used it, and told the user plainly that it was unverified. A `grep` of every `include` / `require_once` also showed four layout files that the pages need but that are not in the zip.

**Result:** Both problems were reported in the answer. The layout files were **not** invented (the brief said not to change unrelated files). See Case 3.

---

## Interaction 3 – Documentation and tests request

**Prompt:** *"base on project write this files: README.md, ASSUMPTIONS.md, AI_LOG.md (5 to 10 key prompts, at least 2 cases where the AI was wrong, how you noticed, how you fixed it), ARCHITECTURE.md (stack, data model, at least one diagram), Tests (automated or a manual plan with results), .env.example (placeholders only, never commit secrets)."*

**What the AI did:** Read the remaining pages (admin products/rewards/redemptions, customer rewards/profile, `main.js`) so the docs describe the real behaviour. Because there was no SQL file, it inferred the data model from every query. It decided to write **automated tests that actually run**, installed PHP and MariaDB in its sandbox, and ran them instead of only writing a test plan.

**Result:** `README.md`, `ARCHITECTURE.md` (4 Mermaid diagrams), `ASSUMPTIONS.md`, this file, `.env.example`, `.gitignore`, `tests/run_tests.php`, `tests/test_schema.sql`, `tests/TEST_REPORT.md`.

---

## Interaction 4 – First test run  ·  ❌ Case 1: the AI was wrong

**What happened:** The first full run printed `97 of 99 checks passed`. The two failures were **A1** ("db.php connects with valid settings") and **A2** ("uses utf8mb4"), both with the message `Unknown database 'loyaltybox'`.

**Why the AI was wrong:** The failing tests were written by the AI. They run `includes/db.php` in a separate PHP process to prove the connection works, but the AI forgot to pass the *test* settings (`DB_NAME=loyaltybox_test`) to that process. The process fell back to the default name `loyaltybox`, which did not exist on the test machine. The project code was fine; the **test was wrong**.

**How it was noticed:** The failure text named the database `loyaltybox` while every other test (which uses a differently configured web server) passed against `loyaltybox_test`. That mismatch pointed straight at the test's setup, not at `db.php`.

**Fix:** Added `putenv('DB_HOST=…'); putenv('DB_USER=…'); putenv('DB_PASS=…'); putenv('DB_NAME=loyaltybox_test');` before the probe, with a comment explaining why. Re-ran: 99 of 99.

**Lesson:** A red test is not automatically a bug in the code. Read *which* thing is wrong before changing anything.

---

## Interaction 5 – Planning `.env.example`  ·  ❌ Case 2: the AI's earlier design was inadequate

**What happened:** In the previous turn the AI wrote `db.php` with the four settings hard-coded (`$db_name = 'loyaltybox';`), which satisfied the brief at that time. This turn asked for a `.env.example`.

**Why the earlier design was wrong for the new need:** PHP does not read `.env` files. With a hard-coded `db.php`, a `.env.example` would have been decoration – it would suggest a feature that does not exist. The same hard-coding also made it impossible to point the app at a separate test database without editing the real file.

**How it was noticed:** While writing the `.env.example` text, the AI asked "what actually reads this file?" and the honest answer was "nothing".

**Fix:** `db.php` now uses `$db_name = getenv('DB_NAME') ?: 'loyaltybox';` (same for host, user, password). On XAMPP nothing changes because the defaults still apply. `.env.example` now says clearly that these are environment variables and that XAMPP needs no `.env` file. The change is recorded as decision B4 in `ASSUMPTIONS.md`.

---

## Interaction 6 – Do the tests really detect problems?

**Prompt/idea (by the AI):** A suite that has only ever passed proves little.

**What the AI did:** Copied the project to a work folder and **deliberately broke it three ways**, running the suite after each:

| Deliberate break | Result |
|---|---|
| Removed the `Pending` check on reject in `admin/redemptions.php` | 7 failures (M3, M4, M5, M7, M8, M9, M10) |
| Made `e()` return text without escaping | 1 failure (G4 – XSS check) |
| Removed the session check inside `require_admin()` | 3 failures (B2, H5, O4) |

After restoring the files: 99 of 99 again.

**A wrong expectation caught beforehand:** The AI first planned to break the "code already claimed" check in `claim-code.php`. Reading the code again showed there is a **second** guard (`UPDATE … WHERE status = 'unused'` and an affected-rows check), so that break would *not* have failed any test – the code is protected twice. It chose other breakages. (This is "defence in depth", not a gap in the tests.)

---

## Interaction 7 – Running `test_db.php` for real

**Why:** In the previous turn this file was delivered without being executed (the sandbox had no PHP then; the answer said so). Now that PHP and MariaDB were available the AI ran it in all three states against a throw-away database.

| State | Output |
|---|---|
| Database + all tables | Green "connection successful… all required tables were found" |
| Two tables dropped | Green connection message + red "These tables are missing: points_transactions, reward_redemptions" |
| Database removed | `Database connection failed: Unknown database 'loyaltybox'` + hint |

All three behaved as designed on the first attempt.

---

## Interaction 8 – Checking documentation claims against the code

**What the AI did:** Before keeping two statements in `ARCHITECTURE.md` ("the session ID is regenerated on login for both portals" and "the admin dashboard tells real code points from refunds using `code_id`"), it `grep`-ed the code. Both were confirmed (`session_regenerate_id(true)` in both login pages; `code_id IS NOT NULL` in the dashboard query).

---

## Case 3 – Incomplete code from an earlier stage  ·  ❌ The generated project was missing files

*(This one is about code the AI did **not** write in this session; I am assuming from the stub's wording – "The connection is not created in this stage" – that the project was produced in AI-assisted stages. If that is wrong, delete this case.)*

**What is wrong:** The pages `include` `includes/head.php`, `includes/foot.php`, `includes/customer_footer.php` and `includes/admin_footer.php`, and there is no `assets/css/`. None of these are in the zip, so the login, register and every dashboard page would fail to render properly. In addition `assets/js/main.js` still says "no backend, nothing is saved" and contains an unused `form[data-demo]` handler from an earlier front-end-only version.

**How it was noticed:** A `grep` for every `include` / `require_once` target, compared with `ls includes/`, in Interaction 2.

**Status:** **Not fixed.** The files cannot be reconstructed without your original design, and creating them would contradict "do not change unrelated files". It is documented in README "Known gaps" and ASSUMPTIONS A3. For the tests only, empty stand-ins are created in a temporary copy.

---

## Template for your own entries

```
## Interaction N – <short title>
**Prompt:** <what you asked>
**What the AI did:** <what came back>
**Was it wrong?** <yes/no – how you noticed – how you fixed it>
**Result:** <what ended up in the project>
```
