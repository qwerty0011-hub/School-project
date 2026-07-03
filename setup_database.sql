-- ============================================================
--  ShopPOS — Database Setup Script
--  Run this in phpMyAdmin > SQL tab
-- ============================================================

CREATE DATABASE IF NOT EXISTS pos_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_system;

-- ── Users ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100)  NOT NULL,
  email      VARCHAR(150)  NOT NULL UNIQUE,
  password   VARCHAR(255)  NOT NULL,
  role       ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Categories ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Products ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  category_id      INT,
  name             VARCHAR(150) NOT NULL,
  barcode          VARCHAR(50)  UNIQUE,
  price            DECIMAL(10,2) NOT NULL,
  stock_quantity   INT NOT NULL DEFAULT 0,
  low_stock_alert  INT NOT NULL DEFAULT 5,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ── Sales ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sales (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  total_amount   DECIMAL(10,2) NOT NULL,
  discount       DECIMAL(10,2) DEFAULT 0.00,
  amount_paid    DECIMAL(10,2) NOT NULL,
  change_given   DECIMAL(10,2) NOT NULL,
  payment_method ENUM('cash','mpesa','card') NOT NULL DEFAULT 'cash',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ── Sale Items ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS sale_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  sale_id     INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL,
  unit_price  DECIMAL(10,2) NOT NULL,
  subtotal    DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (sale_id)    REFERENCES sales(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- ============================================================
--  SEED DATA
-- ============================================================

-- Default users
-- Passwords are bcrypt hashed:
--   admin123   → for admin
--   cashier123 → for cashier
INSERT INTO users (name, email, password, role) VALUES
  ('Admin User',   'admin@shoppos.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
  ('Jane Cashier', 'cashier@shoppos.com', '$2y$10$TKh8H1.PlfqqX3/PnGB8nup2tdwxM0dIqewi/4m2Z8bPuaGZ3FYy', 'cashier');

-- Categories
INSERT INTO categories (name, description) VALUES
  ('Beverages',   'Drinks, sodas, water, juice'),
  ('Grocery',     'Dry foods, cooking ingredients'),
  ('Bakery',      'Bread and baked products'),
  ('Dairy',       'Milk, cheese, butter products'),
  ('General',     'Household and general items'),
  ('Stationery',  'Pens, books, office items');

-- Products
INSERT INTO products (category_id, name, barcode, price, stock_quantity, low_stock_alert) VALUES
  (1, 'Coca Cola 500ml',  '5000112546415', 60,  42, 10),
  (1, 'Fanta Orange 500ml', '',            55,  38, 10),
  (1, 'Mineral Water 1L',   '',            40,  80, 20),
  (1, 'Juice Minute Maid',  '',            95,  25, 8),
  (2, 'White Sugar 1kg',    '',            180,  6, 10),
  (2, 'Unga Dume 2kg',      '',            155, 22, 5),
  (2, 'Cooking Oil 1L',     '',            280, 18, 5),
  (2, 'Royco Mchuzi Mix',   '',            25,  60, 15),
  (3, 'Bread Loaf 400g',    '',            65,  14, 5),
  (3, 'Mandazi Mix 500g',   '',            80,  20, 5),
  (4, 'Milk KCC 500ml',     '',            75,  30, 10),
  (4, 'Blue Band 250g',     '',            120,  3, 5),
  (4, 'Fresha Yoghurt',     '',            85,  15, 5),
  (5, 'Soap Bar Geisha',    '',            85,  25, 5),
  (5, 'Vaseline 50ml',      '',            120, 20, 5),
  (6, 'Exercise Book 32pg', '',            30,  45, 10),
  (6, 'Biro Pen Blue',      '',            10,  80, 20);
