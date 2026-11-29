-- LoyaltyBox - Customer Loyalty Rewards System
-- Import through phpMyAdmin (Import tab)

CREATE DATABASE IF NOT EXISTS loyaltybox
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE loyaltybox;

-- 1. Customers
CREATE TABLE customers (
  customer_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL,
  mobile        VARCHAR(15)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_id),
  UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB;

-- 2. Admins (separate from customers)
CREATE TABLE admins (
  admin_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB;

-- 3. Products
CREATE TABLE products (
  product_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  points      INT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id)
) ENGINE=InnoDB;

-- 4. Product codes
CREATE TABLE product_codes (
  code_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  INT UNSIGNED NOT NULL,
  reward_code VARCHAR(50) NOT NULL,
  status      ENUM('unused','claimed') NOT NULL DEFAULT 'unused',
  claimed_by  INT UNSIGNED NULL,
  claimed_at  DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (code_id),
  UNIQUE KEY uq_product_codes_code (reward_code),
  KEY idx_product_codes_product (product_id),
  KEY idx_product_codes_claimed_by (claimed_by),
  KEY idx_product_codes_status (status),
  CONSTRAINT fk_codes_product
    FOREIGN KEY (product_id) REFERENCES products (product_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_codes_customer
    FOREIGN KEY (claimed_by) REFERENCES customers (customer_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Customer points (current balance, one row per customer)
CREATE TABLE customer_points (
  customer_id INT UNSIGNED NOT NULL,
  balance     INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_id),
  CONSTRAINT fk_points_customer
    FOREIGN KEY (customer_id) REFERENCES customers (customer_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Rewards
CREATE TABLE rewards (
  reward_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(150) NOT NULL,
  description     TEXT NULL,
  points_required INT UNSIGNED NOT NULL,
  status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reward_id),
  KEY idx_rewards_status (status)
) ENGINE=InnoDB;

-- 7. Reward redemptions
CREATE TABLE reward_redemptions (
  redemption_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id   INT UNSIGNED NOT NULL,
  reward_id     INT UNSIGNED NOT NULL,
  points_used   INT UNSIGNED NOT NULL,
  status        ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  redeemed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (redemption_id),
  KEY idx_redemptions_customer (customer_id),
  KEY idx_redemptions_reward (reward_id),
  KEY idx_redemptions_status (status),
  CONSTRAINT fk_redemptions_customer
    FOREIGN KEY (customer_id) REFERENCES customers (customer_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_redemptions_reward
    FOREIGN KEY (reward_id) REFERENCES rewards (reward_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. Points transactions (history)
CREATE TABLE points_transactions (
  transaction_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id      INT UNSIGNED NOT NULL,
  type             ENUM('earned','redeemed') NOT NULL,
  points           INT UNSIGNED NOT NULL,
  description      VARCHAR(255) NULL,
  code_id          INT UNSIGNED NULL,
  redemption_id    INT UNSIGNED NULL,
  transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (transaction_id),
  UNIQUE KEY uq_transactions_code (code_id),
  UNIQUE KEY uq_transactions_redemption (redemption_id),
  KEY idx_transactions_customer (customer_id),
  CONSTRAINT fk_transactions_customer
    FOREIGN KEY (customer_id) REFERENCES customers (customer_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_transactions_code
    FOREIGN KEY (code_id) REFERENCES product_codes (code_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_transactions_redemption
    FOREIGN KEY (redemption_id) REFERENCES reward_redemptions (redemption_id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Sample data (password for all sample accounts: password)
-- ---------------------------------------------------------
INSERT INTO admins (name, email, password_hash) VALUES
('Factory Owner', 'admin@loyaltybox.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO customers (name, email, mobile, password_hash) VALUES
('Rahul Patel', 'rahul@example.com', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Neha Shah',   'neha@example.com',  '9123456780', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO customer_points (customer_id, balance) VALUES (1, 0), (2, 0);

INSERT INTO products (name, description, price, points) VALUES
('Classic Biscuit Box', 'Box of 12 classic biscuits', 120.00, 10),
('Premium Cookie Box',  'Box of 8 premium cookies',   250.00, 25);

INSERT INTO product_codes (product_id, reward_code) VALUES
(1, 'LB-AAAA-1111'),
(1, 'LB-AAAA-2222'),
(2, 'LB-BBBB-3333'),
(2, 'LB-BBBB-4444');

INSERT INTO rewards (name, description, points_required, status) VALUES
('Free Biscuit Box', 'Get one classic biscuit box free', 50, 'active'),
('Gift Hamper',      'Special gift hamper',             200, 'active');
