-- LEAFORA - Member 3 LOCAL TEST SCHEMA (matches ERD Figure 2 in the SRS)
-- Member 4 owns the real schema. Only run this if Member 4's schema is not in GitHub yet.
-- Table names are lowercase snake_case because the hosting servers are Linux (case-sensitive).

CREATE DATABASE IF NOT EXISTS leafora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leafora;

CREATE TABLE IF NOT EXISTS member (            -- stub; Member 2/4 will own the full table
  member_id     INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone_number  VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS category (
  category_id   INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL,
  description   VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS beverage (
  beverage_id         INT AUTO_INCREMENT PRIMARY KEY,
  category_id         INT NOT NULL,
  beverage_name       VARCHAR(100) NOT NULL,
  description         VARCHAR(255),
  base_price          DECIMAL(6,2) NOT NULL,
  availability_status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
  image               VARCHAR(100),
  FOREIGN KEY (category_id) REFERENCES category(category_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS beverage_size (
  size_id          INT AUTO_INCREMENT PRIMARY KEY,
  beverage_id      INT NOT NULL,
  size_name        VARCHAR(30) NOT NULL,
  additional_price DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (beverage_id) REFERENCES beverage(beverage_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart (
  cart_id    INT AUTO_INCREMENT PRIMARY KEY,
  member_id  INT NOT NULL UNIQUE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES member(member_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_item (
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
