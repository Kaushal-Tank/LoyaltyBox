-- =====================================================================
-- TEST-ONLY SCHEMA. Not the real database.
-- loyaltybox.sql was not available when the tests were written, so this
-- schema was INFERRED from the queries in the PHP code (see ASSUMPTIONS.md).
-- run_tests.php loads it into a throw-away database called loyaltybox_test.
-- To test against your real structure instead, run:
--     SCHEMA_FILE=../loyaltybox.sql php tests/run_tests.php
-- =====================================================================

CREATE TABLE admins (
    admin_id      INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
    customer_id   INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    mobile        VARCHAR(15)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customer_points (
    customer_id INT PRIMARY KEY,
    balance     INT NOT NULL DEFAULT 0,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
) ENGINE=InnoDB;

CREATE TABLE products (
    product_id  INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0,
    points      INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE product_codes (
    code_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    reward_code VARCHAR(50) NOT NULL UNIQUE,
    status      ENUM('unused','claimed') NOT NULL DEFAULT 'unused',
    claimed_by  INT NULL,
    claimed_at  DATETIME NULL,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    FOREIGN KEY (claimed_by) REFERENCES customers(customer_id)
) ENGINE=InnoDB;

CREATE TABLE rewards (
    reward_id       INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    points_required INT NOT NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE reward_redemptions (
    redemption_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT NOT NULL,
    reward_id     INT NOT NULL,
    points_used   INT NOT NULL,
    status        ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
    redeemed_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    FOREIGN KEY (reward_id)   REFERENCES rewards(reward_id)
) ENGINE=InnoDB;

CREATE TABLE points_transactions (
    transaction_id   INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT NOT NULL,
    type             ENUM('earned','redeemed') NOT NULL,
    points           INT NOT NULL,
    description      VARCHAR(255) NULL,
    transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    code_id          INT NULL,
    redemption_id    INT NULL,
    FOREIGN KEY (customer_id)   REFERENCES customers(customer_id),
    FOREIGN KEY (code_id)       REFERENCES product_codes(code_id),
    FOREIGN KEY (redemption_id) REFERENCES reward_redemptions(redemption_id)
) ENGINE=InnoDB;
