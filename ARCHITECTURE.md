# Architecture

> The diagrams use [Mermaid](https://mermaid.js.org/). They render automatically on GitHub, GitLab and in VS Code (Markdown Preview Mermaid extension).
>
> **Important:** `loyaltybox.sql` was not available when this document was written. The data model in section 3 is **inferred from every SQL query in the PHP code**. Types, keys and constraints marked *(assumed)* should be compared with your real file. See [ASSUMPTIONS.md](ASSUMPTIONS.md).

---

## 1. Stack choice and reasons

| Choice | Why |
|---|---|
| **Core PHP, no framework** | Required by the assignment brief. Every page is a plain `.php` file that can be read top to bottom, which suits a small project that must be explained in a viva. Trade-off: no routing, templating or built-in CSRF protection – these are done by hand or left out (see Limitations). |
| **`mysqli` (not PDO)** | Required by the brief; it is built into XAMPP and is enough for one MySQL database. All queries go through four small helpers (`db_query`, `db_all`, `db_one`, `db_exec`) that use **prepared statements**, so beginners never concatenate user input into SQL. |
| **MySQL + phpMyAdmin** | Ships with XAMPP; the schema is imported from one `.sql` file; phpMyAdmin lets the examiner inspect data. **InnoDB tables are needed** because points/codes use transactions and row locks. |
| **Vanilla HTML / CSS / JS** | No build step and nothing to install. JavaScript is used only for small UI behaviour (modals, table search/filter, sidebar, profile edit toggle). All business rules live on the server, never in JavaScript. |
| **XAMPP (Apache + MySQL)** | The standard local PHP environment for college labs; works the same on Windows, macOS and Linux. |
| **Server-side sessions** | PHP's built-in sessions. Two different session names (`loyaltybox_customer`, `loyaltybox_admin`) keep the two portals separate. |

**Alternatives not used:** Laravel/Composer (forbidden by the brief and too heavy), PDO (forbidden by the brief), a JavaScript front-end framework with a REST API (adds a second codebase with no benefit at this size).

---

## 2. System overview

```mermaid
flowchart LR
    subgraph Browser
        C[Customer pages<br/>HTML + CSS + JS]
        A[Admin pages<br/>HTML + CSS + JS]
    end

    subgraph "Apache + PHP (XAMPP)"
        CP["customer/*.php"]
        AP["admin/*.php"]
        AUTH["includes/auth.php<br/>sessions + require_customer / require_admin"]
        FN["includes/functions.php<br/>db_query / db_all / db_one / db_exec<br/>e() / redirect() / flash"]
        DB["includes/db.php<br/>the only mysqli_connect() → $conn"]
        LAY["includes/*_header.php<br/>layout"]
    end

    MYSQL[("MySQL database<br/>(managed in phpMyAdmin)")]

    C -->|HTTP GET / POST| CP
    A -->|HTTP GET / POST| AP
    CP --> AUTH
    AP --> AUTH
    CP --> LAY
    AP --> LAY
    AUTH --> FN
    AUTH --> DB
    DB -->|mysqli, utf8mb4| MYSQL
    FN -->|prepared statements| MYSQL
```

**How a page is built**

1. Every page starts with `require_once '../includes/auth.php'`.
2. `auth.php` loads `functions.php`, turns on mysqli exceptions, then loads `db.php` **once**, so there is exactly one connection (`$conn`) per request.
3. The page calls `require_customer()` or `require_admin()`. If the matching session is missing, the user is redirected to the login page.
4. On a form submit (POST) the page validates input, runs its queries (inside a transaction when several tables change), stores a one-time **flash message**, then **redirects** (Post/Redirect/Get) so a refresh cannot re-submit the form.
5. On a normal view (GET) the page reads data with `db_all` / `db_one` and includes the layout header, which shows the flash message.

---

## 3. Data model

### 3.1 Entity-relationship diagram

```mermaid
erDiagram
    ADMINS {
        int admin_id PK
        varchar name
        varchar email "unique (assumed)"
        varchar password_hash
        timestamp created_at
    }
    CUSTOMERS {
        int customer_id PK
        varchar name
        varchar email "unique (assumed)"
        varchar mobile "10 digits"
        varchar password_hash
        timestamp created_at
    }
    CUSTOMER_POINTS {
        int customer_id PK "one row per customer"
        int balance "current spendable points"
    }
    PRODUCTS {
        int product_id PK
        varchar name
        text description
        decimal price
        int points "points given per box"
    }
    PRODUCT_CODES {
        int code_id PK
        int product_id FK
        varchar reward_code "unique, e.g. LB-AB12-CD34"
        enum status "unused | claimed"
        int claimed_by FK "null until claimed"
        datetime claimed_at
    }
    REWARDS {
        int reward_id PK
        varchar name
        text description
        int points_required
        enum status "active | inactive"
    }
    REWARD_REDEMPTIONS {
        int redemption_id PK
        int customer_id FK
        int reward_id FK
        int points_used
        enum status "Pending | Approved | Completed | Rejected"
        datetime redeemed_at
    }
    POINTS_TRANSACTIONS {
        int transaction_id PK
        int customer_id FK
        enum type "earned | redeemed"
        int points
        varchar description
        datetime transaction_date
        int code_id FK "set when points came from a code"
        int redemption_id FK "set when points were spent"
    }

    CUSTOMERS ||--|| CUSTOMER_POINTS : "has one balance"
    CUSTOMERS ||--o{ POINTS_TRANSACTIONS : "has history"
    CUSTOMERS ||--o{ REWARD_REDEMPTIONS : "requests"
    CUSTOMERS |o--o{ PRODUCT_CODES : "claims"
    PRODUCTS ||--o{ PRODUCT_CODES : "has codes"
    REWARDS ||--o{ REWARD_REDEMPTIONS : "is requested in"
    PRODUCT_CODES |o--o| POINTS_TRANSACTIONS : "earns"
    REWARD_REDEMPTIONS |o--o| POINTS_TRANSACTIONS : "spends"
```

### 3.2 Why the model looks like this

- **Balance + ledger.** `customer_points.balance` is the fast "how many points do I have" number. `points_transactions` is the history of every change. Both are updated together inside one transaction so they cannot drift apart.
- **Refunds are ledger rows too.** When an admin rejects a request, a new `earned` transaction ("Refund: redemption #N was rejected") is inserted instead of editing the old one. It has no `code_id`, which is how the admin dashboard tells refunds from points really given by codes.
- **Delete rules protect history.** A product that has codes cannot be deleted; a reward that has redemptions is set to `inactive` instead of being deleted.
- **`reward_code` is unique.** Code generation relies on this: it uses `INSERT IGNORE` and simply tries a new random code if one already exists.

---

## 4. Key flows

### 4.1 Claiming a product code

```mermaid
sequenceDiagram
    actor U as Customer
    participant P as customer/claim-code.php
    participant D as MySQL (InnoDB)

    U->>P: POST reward_code
    P->>P: trim, UPPERCASE, check format A-Z 0-9 -
    P->>D: BEGIN
    P->>D: SELECT code + product points ... FOR UPDATE (locks the row)
    alt code not found
        P->>D: ROLLBACK
        P-->>U: flash "Invalid code"
    else status is not 'unused'
        P->>D: ROLLBACK
        P-->>U: flash "already been claimed"
    else unused
        P->>D: UPDATE product_codes SET claimed ... WHERE status='unused'
        P->>D: INSERT points_transactions (earned)
        P->>D: UPDATE customer_points SET balance = balance + points
        P->>D: COMMIT
        P-->>U: flash "points added" (redirect)
    end
```

The `FOR UPDATE` lock plus the `WHERE status = 'unused'` check means two people submitting the same code at the same moment cannot both win.

### 4.2 Redemption life cycle

```mermaid
stateDiagram-v2
    [*] --> Pending : customer redeems<br/>(points deducted immediately)
    Pending --> Approved : admin approves
    Approved --> Completed : admin marks completed
    Pending --> Rejected : admin rejects<br/>(points refunded once)
    Completed --> [*]
    Rejected --> [*]
```

Any other change (for example rejecting an `Approved` request, or rejecting twice) is refused with "cannot be changed". The request row is locked with `FOR UPDATE` while it is handled, so it cannot be processed twice.

---

## 5. Security decisions

| Topic | What the code does |
|---|---|
| SQL injection | Prepared statements everywhere via the `db_*` helpers. |
| Passwords | `password_hash()` / `password_verify()`. |
| XSS | Every value printed in HTML goes through `e()` (`htmlspecialchars`, UTF-8, quotes escaped). |
| Sessions | Separate session names per portal; `session_regenerate_id(true)` on login; logout destroys the session. |
| Data integrity | Transactions for every multi-table change; row locks (`FOR UPDATE`); guarded updates (`WHERE balance >= ?`, `WHERE status = 'unused'`). |
| Secrets | No third-party keys. Database settings only in `includes/db.php` (overridable by environment variables; see `.env.example`). |
| Connection errors | `db.php` catches the failure and shows a short message instead of a PHP stack trace. |

### Limitations (not implemented)

- No CSRF tokens on forms.
- No login rate-limiting or account lock-out.
- Password rule is only "at least 6 characters".
- `db.php` shows the MySQL error text on failure – helpful for students, but it should be hidden on a public server.
- Admin accounts can only be created directly in the database.
