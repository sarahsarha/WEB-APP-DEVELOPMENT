-- LEAFORA - shared database schema (Member 4). All names are lowercase snake_case so the project
-- works on Linux hosting (case-sensitive) as well as XAMPP. Same tables as SRS ERD Figure 2.
-- Import order: 1) this file  2) sql/member3_real_menu.sql (drinks)  3) php setup/seed_users.php (test users)
-- WARNING: DROP TABLE below wipes data. Do NOT re-import after people have registered/ordered.
CREATE DATABASE IF NOT EXISTS leafora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leafora;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payment, order_item, orders, cart_item, cart, beverage_size, beverage, category, member, administrator;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE administrator (
  admin_id      INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE member (
  member_id     INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone_number  VARCHAR(20)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE category (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL,
  description   VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE beverage (
  beverage_id         INT AUTO_INCREMENT PRIMARY KEY,
  category_id         INT NOT NULL,
  beverage_name       VARCHAR(100) NOT NULL,
  description         VARCHAR(255),
  base_price          DECIMAL(6,2) NOT NULL,
  availability_status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  image               VARCHAR(100),
  FOREIGN KEY (category_id) REFERENCES category(category_id)
) ENGINE=InnoDB;

CREATE TABLE beverage_size (
  size_id          INT AUTO_INCREMENT PRIMARY KEY,
  beverage_id      INT NOT NULL,
  size_name        VARCHAR(30) NOT NULL,
  additional_price DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (beverage_id) REFERENCES beverage(beverage_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart (
  cart_id    INT AUTO_INCREMENT PRIMARY KEY,
  member_id  INT NOT NULL UNIQUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_item (
  cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
  cart_id      INT NOT NULL,
  beverage_id  INT NOT NULL,
  size_id      INT NOT NULL,
  quantity     INT NOT NULL,
  sugar_level  VARCHAR(10) NOT NULL,
  ice_level    VARCHAR(20) NOT NULL,
  FOREIGN KEY (cart_id)     REFERENCES cart(cart_id) ON DELETE CASCADE,
  FOREIGN KEY (beverage_id) REFERENCES beverage(beverage_id) ON DELETE CASCADE,
  FOREIGN KEY (size_id)     REFERENCES beverage_size(size_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  order_id     INT AUTO_INCREMENT PRIMARY KEY,
  member_id    INT NOT NULL,
  order_number VARCHAR(25) NOT NULL UNIQUE,            -- e.g. LF-20261129-0012
  order_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(10,2) NOT NULL,
  order_status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  order_notes  VARCHAR(200) NULL,
  KEY idx_member (member_id),
  KEY idx_date (order_date),                           -- speeds up daily/weekly/monthly reports
  FOREIGN KEY (member_id) REFERENCES member(member_id)
) ENGINE=InnoDB;

CREATE TABLE order_item (
  order_item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT NOT NULL,
  beverage_id   INT NOT NULL,
  size_id       INT NOT NULL,
  quantity      INT NOT NULL,
  sugar_level   VARCHAR(10) NOT NULL,
  ice_level     VARCHAR(20) NOT NULL,
  unit_price    DECIMAL(8,2)  NOT NULL,                -- price frozen at time of order
  subtotal      DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)    REFERENCES orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (beverage_id) REFERENCES beverage(beverage_id),
  FOREIGN KEY (size_id)     REFERENCES beverage_size(size_id)
) ENGINE=InnoDB;

CREATE TABLE payment (
  payment_id     INT AUTO_INCREMENT PRIMARY KEY,
  order_id       INT NOT NULL UNIQUE,
  payment_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  payment_method ENUM('Online Banking (Demo)','Credit / Debit Card (Demo)','DuitNow QR (Demo)') NOT NULL,
  payment_amount DECIMAL(10,2) NOT NULL,
  payment_status ENUM('success','failed') NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;
