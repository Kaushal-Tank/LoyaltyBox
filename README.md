# LoyaltyBox – Customer Loyalty Rewards System

LoyaltyBox is a small college project. A shop prints a **unique reward code** inside each product box. Customers type the code into the website to earn **points**, then spend those points on **rewards**. An admin manages products, codes, rewards and approves reward requests.

- **Deployed link:** none – the project is built to run locally on XAMPP.
- **Docs:** [ARCHITECTURE.md](ARCHITECTURE.md) · [ASSUMPTIONS.md](ASSUMPTIONS.md) · [AI_LOG.md](AI_LOG.md) · [tests/TEST_REPORT.md](tests/TEST_REPORT.md)

---

## What the app does

### Customer portal (`/customer`)
| Page | What the customer can do |
|---|---|
| Register / Login | Create an account (name, email, 10-digit mobile, password) and sign in |
| Dashboard | See points balance, codes claimed, rewards redeemed, recent activity |
| Claim Code | Enter a code from a product box (e.g. `LB-AB12-CD34`) to earn points |
| Rewards | Browse active rewards and redeem one if the balance is high enough |
| Points History | Full list of points earned and spent |
| Redemption History | Status of each reward request (Pending / Approved / Completed / Rejected) |
| My Profile | Edit name, email, mobile; change password |

### Admin portal (`/admin`)
| Page | What the admin can do |
|---|---|
| Login | Sign in (admin accounts live in the `admins` table) |
| Dashboard | Totals (customers, products, codes, points given), 6-month claims chart, recent activity, pending requests |
| Products | Add / edit / delete products and set the points each box gives |
| Product Codes | Generate 1–500 unique codes (`LB-XXXX-XXXX`) for a product and see who claimed them |
| Rewards | Add / edit / delete rewards (a reward that was already redeemed is deactivated instead of deleted) |
| Redemptions | Approve → Complete a request, or Reject it (points are refunded once) |
| Customers / Customer view | List customers and open one customer's points and redemption history |
| Transactions | All points movements |
| Profile | Edit admin name, email, password |

### Rules the system enforces
- A code can be claimed **only once**; claiming is done inside a database transaction.
- Points are deducted **when a reward is requested**. If the admin rejects the request, the points are refunded – and only once.
- A request moves only forward: `Pending → Approved → Completed`, or `Pending → Rejected`.
- Customers and admins use **separate sessions**, so one login never opens the other portal.
- Passwords are stored with `password_hash()`; all queries use prepared statements; all output is escaped.

---

## Tech stack

| Part | Technology |
|---|---|
| Backend | Core PHP (no framework, no Composer) |
| Database access | `mysqli` with prepared statements |
| Database | MySQL / MariaDB, managed in phpMyAdmin |
| Frontend | HTML, CSS, vanilla JavaScript (`assets/js/main.js`) |
| Local server | XAMPP (Apache + MySQL) |

Why this stack: see [ARCHITECTURE.md](ARCHITECTURE.md).

---

## Setup and run (XAMPP)

### 1. Put the project in `htdocs`
Copy the `loyaltybox` folder to `C:\xampp\htdocs\loyaltybox\` (macOS/Linux XAMPP: `/opt/lampp/htdocs/loyaltybox/`).

### 2. Start the servers
Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Import the database
1. Open `http://localhost/phpmyadmin`.
2. If `loyaltybox.sql` contains `CREATE DATABASE`, open the **Import** tab, choose the file and click **Import**.
3. If it does not, first click **New** and create a database (default name used by the project: `loyaltybox`), select it, then use **Import**.

### 4. Check the database settings
Open `includes/db.php`. The defaults match a fresh XAMPP install:

```php
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'loyaltybox';   // must match your phpMyAdmin database
```

Change the text after `?:` if your database name, user or password is different. See [`.env.example`](.env.example) for the full list of settings. This is the **only** file that contains connection details.

### 5. Test the connection
Open `http://localhost/loyaltybox/test_db.php`.
- Green message = connected, and all tables were found.
- Red/error message = read the text; it names the problem (unknown database, wrong password, MySQL not running).

**Delete `test_db.php` after the test succeeds.**

### 6. Open the app
There is no `index.php`, so go directly to:

- Customer: `http://localhost/loyaltybox/customer/login.php`
- Admin: `http://localhost/loyaltybox/admin/login.php`

**Admin login:** the admin account comes from `loyaltybox.sql` (look in the `admins` table). If you do not know the password, generate a new hash and paste it into `admins.password_hash` with phpMyAdmin:

```
C:\xampp\php\php.exe -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
```

---

## Running the tests

```
cd C:\xampp\htdocs\loyaltybox
C:\xampp\php\php.exe tests\run_tests.php
```

The runner creates its own throw-away database (`loyaltybox_test`), serves a temporary copy of the project on port 8099, runs 99 checks like a browser would, and cleans up. **Your real `loyaltybox` database is never touched.** Details and results: [tests/TEST_REPORT.md](tests/TEST_REPORT.md).

Latest result: **99 of 99 checks passed** (PHP 8.3.6, MariaDB 10.11, on an inferred schema – see [ASSUMPTIONS.md](ASSUMPTIONS.md)).

---

## Project structure

```
loyaltybox/
├── customer/            customer pages (login, register, dashboard, claim-code, rewards, ...)
├── admin/               admin pages (login, dashboard, products, product-codes, rewards, redemptions, ...)
├── includes/
│   ├── db.php           the ONE database connection ($conn)
│   ├── auth.php         loads functions + db, session helpers, require_customer() / require_admin()
│   ├── functions.php    db_query / db_all / db_one / db_exec helpers, e(), redirect(), flash messages
│   ├── customer_header.php, admin_header.php   page layout (sidebar + top bar)
├── assets/js/main.js    modals, table search/filter, sidebar toggle, profile edit toggle
├── tests/               run_tests.php, test_schema.sql, TEST_REPORT.md
├── test_db.php          TEMPORARY connection test – delete after use
├── .env.example         placeholder settings (no secrets)
└── README / ARCHITECTURE / ASSUMPTIONS / AI_LOG .md
```

A new page starts with `require_once '../includes/auth.php';` followed by `require_customer();` or `require_admin();`. After that `$conn` and the `db_*` helpers are ready to use. Never call `mysqli_connect()` in any other file.

---

## Known gaps (read before submitting)

These were found while reviewing the project; nothing here was changed except `includes/db.php`.

1. **Files referenced by the pages are not in the project zip:** `includes/head.php`, `includes/foot.php`, `includes/customer_footer.php`, `includes/admin_footer.php`, and the CSS (`assets/css/`). Without them pages load unstyled or with PHP warnings. The tests use empty stand-ins for these files inside a temporary copy only.
2. **`loyaltybox.sql` was not available** when these docs were written, so the database structure in ARCHITECTURE.md is inferred from the queries in the PHP code. Compare it with your real file.
3. **No CSRF tokens** on forms and **no login rate-limiting** – acceptable for a college demo, not for production.
4. `assets/js/main.js` starts with a stale comment ("nothing is saved") and still contains an unused `form[data-demo]` handler from the earlier front-end-only version. Harmless.
5. Concurrency protection (`SELECT … FOR UPDATE`) is in the code but is **not** covered by the automated tests (the test server handles one request at a time).

---

## Security note

No API keys or third-party secrets are used. Database passwords must never be committed: keep real values out of version control (`.gitignore` already excludes `.env`) and use a dedicated database user, not `root`, on any real server.
