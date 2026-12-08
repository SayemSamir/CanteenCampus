-- ============================================================
-- Campus Canteen Pre-Order & Token System
-- DBMS Lab Project | XAMPP + PHP + MySQL
-- phpMyAdmin e giye "Import" korlei pura database ready.
-- ============================================================

CREATE DATABASE IF NOT EXISTS canteen_db CHARACTER SET utf8mb4;
USE canteen_db;

-- Purano table thakle muche felo (notun kore import er jonno)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS food_items;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS categories;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1) categories : Khabarer category (Breakfast, Lunch...)
-- ------------------------------------------------------------
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- ------------------------------------------------------------
-- 2) food_items : Canteen er khabar
--    category_id -> categories.id  (Foreign Key)
-- ------------------------------------------------------------
CREATE TABLE food_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    category_id  INT NOT NULL,
    description  VARCHAR(255),
    calories     INT DEFAULT NULL,
    benefit      VARCHAR(255),
    best_for     VARCHAR(100),
    image        VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ------------------------------------------------------------
-- 3) customers : Student / Customer
-- ------------------------------------------------------------
CREATE TABLE customers (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    phone     VARCHAR(15),
    class_name VARCHAR(100)
);

-- ------------------------------------------------------------
-- 4) orders : Ekta order (keu ekbar order korle ekta row)
-- ------------------------------------------------------------
CREATE TABLE orders (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    customer_id  INT NOT NULL,
    token_no     VARCHAR(20) NOT NULL UNIQUE,
    order_date   DATETIME DEFAULT CURRENT_TIMESTAMP,
    status       ENUM('Pending','Preparing','Ready','Delivered','Cancelled')
                 DEFAULT 'Pending',
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ------------------------------------------------------------
-- 5) order_items : Order er vitore kon khabar koyta?
--    Eta holo Junction Table.
--    Ekta order e onek item thakte pare, ekta item onek order e thakte pare.
-- ------------------------------------------------------------
CREATE TABLE order_items (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id  INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price    DECIMAL(10,2) NOT NULL,   -- order er somoy er price
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES food_items(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ------------------------------------------------------------
-- 6) payments : Order er payment (Cash, bKash, Nagad, Card)
--    Ekta order er payment koyekbare o deoa jete pare.
-- ------------------------------------------------------------
CREATE TABLE payments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    method     ENUM('Cash','bKash','Nagad','Card') DEFAULT 'Cash',
    note       VARCHAR(100),
    paid_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- ============================================================
-- Sample Data (Folder import korle egulo age thekei thakbe)
-- ============================================================
INSERT INTO categories (name) VALUES
 ('Breakfast'), ('Lunch'), ('Snacks'), ('Drinks');

INSERT INTO food_items (name, price, category_id, description, calories, benefit, best_for, is_available) VALUES
 ('খিচুড়ি', 60, 1, 'ডিম ভাজিসহ', 350, 'সহজে হজম হয়, অনেকক্ষণ পেট ভরিয়ে রাখে', 'সকালের নাস্তা', 1),
 ('রুটি + সবজি', 40, 1, '২টি রুটি + আলু সবজি', 280, 'হালকা খাবার, তেল কম থাকে', 'হালকা খাবারের জন্য', 1),
 ('সিঙ্গারা', 15, 1, 'আলুর সিঙ্গারা', 180, 'দ্রুত ক্ষুধা মেটায়, মুচমুচে স্বাদ', 'বিকেলের নাস্তা', 1),
 ('চিকেন বিরিয়ানি', 180, 2, 'মুরগি + সালাদ + বোরহানি', 650, 'মুরগি থেকে প্রোটিন ও শক্তি পাওয়া যায়', 'ভারী দুপুরের খাবার', 1),
 ('তেহারি', 150, 2, 'গরুর তেহারি', 600, 'প্রোটিন ও আয়রনসমৃদ্ধ, শরীরে শক্তি বাড়ায়', 'দুপুরের খাবার', 1),
 ('ডাল ভাত + ডিম', 80, 2, 'সাধারণ দুপুরের খাবার', 450, 'ডাল ও ডিম থেকে প্রোটিন পাওয়া যায়', 'সাধারণ দুপুরের খাবার', 1),
 ('চিকেন মোমো', 90, 3, '৮ পিস, ঝাল সসসহ', 320, 'মুরগির প্রোটিন, হালকা ও মজাদার', 'সব সময়ের জন্য', 1),
 ('বার্গার', 100, 3, 'চিকেন বার্গার', 550, 'পেট ভরে, প্রোটিন ও শক্তি দেয়', 'হালকা খাবার', 1),
 ('ফ্রেঞ্চ ফ্রাই', 60, 3, 'মুচমুচে ফ্রেঞ্চ ফ্রাই', 380, 'মুচমুচে স্বাদে মন ভালো করে', 'স্ন্যাকস হিসেবে', 1),
 ('দুধ চা', 20, 4, 'দুধ চা', 90, 'ক্লান্তি দূর করে, ঘুম ভাঙায়', 'সকাল ও পড়াশোনার বিরতিতে', 1),
 ('কোল্ড কফি', 70, 4, 'ঠান্ডা কফি', 150, 'ঠান্ডা করে সতেজ রাখে, মনোযোগ বাড়ায়', 'গরমের দিনে', 1),
 ('সফট ড্রিংক', 30, 4, '২৫০ মিলি', 140, 'তৃষ্ণা মেটায়, তাৎক্ষণিক সতেজতা দেয়', 'মাঝে মাঝে', 0);

INSERT INTO customers (name, student_id, phone, class_name) VALUES
 ('রহিম উদ্দিন',    'CSEC-2101', '017xxxxxxxx', 'CSE ৫ম সেমিস্টার A'),
 ('ফাতেমা আক্তার',   'CSEC-2105', '018xxxxxxxx', 'CSE ৫ম সেমিস্টার A'),
 ('আরিফ হোসেন',   'CEEE-2088', '019xxxxxxxx', 'EEE ৫ম সেমিস্টার B'),
 ('নুসরাত জাহান',   'CBBA-3012', '016xxxxxxxx', 'BBA ৫ম সেমিস্টার C'),
 ('তানভীর হাসান',   'CSEC-2110', '015xxxxxxxx', 'CSE ৫ম সেমিস্টার B');

-- Ekta demo order (bujhate shohoj hobe)
INSERT INTO orders (customer_id, token_no, status, total_amount) VALUES
 (1, 'TK-001', 'Ready', 155);
INSERT INTO order_items (order_id, food_id, quantity, price) VALUES
 (1, 4, 1, 180); -- note: total demo, chaile update kore 180 kore nio
UPDATE orders SET total_amount = 180 WHERE id = 1;

-- Demo payment: TK-001 পুরোপুরি পরিশোধ করা
INSERT INTO payments (order_id, amount, method, note) VALUES
 (1, 180, 'Cash', 'নমুনা পেমেন্ট');

-- ===== v4 upgrade appended (same as migration_v4.sql) =====

-- ============================================================
-- Migration v4: Auth users, Stock, Daily Token, History,
-- Refunds, Indexes, CHECKs, Views, Trigger, Procedures
-- Existing data is preserved. Run in phpMyAdmin (Import)
-- or: mysql --default-character-set=utf8mb4 < migration_v4.sql
-- ============================================================
SET NAMES utf8mb4;
USE canteen_db;

-- ---------- 1) Order status: add Confirmed ----------
ALTER TABLE orders MODIFY status
  ENUM('Pending','Confirmed','Preparing','Ready','Delivered','Cancelled') DEFAULT 'Pending';

-- ---------- 2) Daily token: token_date + per-day unique ----------
ALTER TABLE orders ADD COLUMN IF NOT EXISTS token_date DATE DEFAULT NULL AFTER token_no;
UPDATE orders SET token_date = DATE(order_date) WHERE token_date IS NULL;
ALTER TABLE orders MODIFY token_date DATE NOT NULL;

CREATE TABLE IF NOT EXISTS daily_token_counter (
    token_date DATE PRIMARY KEY,
    last_seq   INT NOT NULL DEFAULT 0
);
INSERT IGNORE INTO daily_token_counter (token_date, last_seq)
SELECT DATE(order_date), COALESCE(MAX(CAST(SUBSTRING(token_no, 4) AS UNSIGNED)),0)
FROM orders GROUP BY DATE(order_date);

ALTER TABLE orders DROP INDEX token_no;
ALTER TABLE orders ADD UNIQUE KEY uq_token_day (token_date, token_no);

-- ---------- 3) Users (auth) ----------
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','student') NOT NULL DEFAULT 'student',
    customer_id   INT DEFAULT NULL UNIQUE,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

-- ---------- 4) Stock on food items ----------
ALTER TABLE food_items ADD COLUMN IF NOT EXISTS stock INT NOT NULL DEFAULT 0 AFTER image;
UPDATE food_items SET stock = 25 WHERE stock = 0 AND is_available = 1;

-- ---------- 5) Status history + inventory logs ----------
CREATE TABLE IF NOT EXISTS order_status_history (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20) NOT NULL,
    changed_by VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inventory_logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    food_id    INT NOT NULL,
    order_id   INT DEFAULT NULL,
    qty_change INT NOT NULL,
    reason     VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (food_id) REFERENCES food_items(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

-- ---------- 6) Payment type (Payment / Refund) ----------
ALTER TABLE payments ADD COLUMN IF NOT EXISTS type ENUM('Payment','Refund') NOT NULL DEFAULT 'Payment' AFTER method;

-- ---------- 7) Indexes ----------
ALTER TABLE orders ADD INDEX idx_orders_status_date (status, order_date);
ALTER TABLE payments ADD INDEX idx_payments_order_date (order_id, paid_at);
ALTER TABLE food_items ADD INDEX idx_food_cat_avail (category_id, is_available);

-- ---------- 8) CHECK constraints ----------
ALTER TABLE food_items ADD CONSTRAINT chk_food_price CHECK (price >= 0);
ALTER TABLE food_items ADD CONSTRAINT chk_food_stock CHECK (stock >= 0);
ALTER TABLE payments ADD CONSTRAINT chk_pay_amount CHECK (amount > 0);
ALTER TABLE order_items ADD CONSTRAINT chk_oi_qty CHECK (quantity > 0);
ALTER TABLE order_items ADD CONSTRAINT chk_oi_price CHECK (price >= 0);

-- ---------- 9) Views ----------
CREATE OR REPLACE VIEW daily_sales_view AS
SELECT DATE(order_date) AS sale_date,
       COUNT(*) AS orders_count,
       SUM(total_amount) AS billed_amount
FROM orders WHERE status != 'Cancelled'
GROUP BY DATE(order_date);

CREATE OR REPLACE VIEW monthly_sales_view AS
SELECT DATE_FORMAT(order_date, '%Y-%m') AS month_key,
       COUNT(*) AS orders_count,
       SUM(total_amount) AS billed_amount
FROM orders WHERE status != 'Cancelled'
GROUP BY DATE_FORMAT(order_date, '%Y-%m');

CREATE OR REPLACE VIEW food_sales_summary_view AS
SELECT f.id AS food_id, f.name AS food_name,
       SUM(oi.quantity) AS sold_qty,
       SUM(oi.quantity * oi.price) AS revenue
FROM order_items oi
JOIN food_items f ON f.id = oi.food_id
GROUP BY f.id, f.name;

CREATE OR REPLACE VIEW customer_order_summary_view AS
SELECT c.id AS customer_id, c.name AS customer_name, c.student_id,
       COUNT(o.id) AS orders_count,
       COALESCE(SUM(o.total_amount),0) AS total_billed
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id AND o.status != 'Cancelled'
GROUP BY c.id, c.name, c.student_id;

CREATE OR REPLACE VIEW payment_summary_view AS
SELECT o.id AS order_id, o.token_no, o.total_amount,
       COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount
                         WHEN p.type='Refund' THEN -p.amount
                         ELSE 0 END),0) AS paid_net,
       o.total_amount - COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount
                         WHEN p.type='Refund' THEN -p.amount
                         ELSE 0 END),0) AS due_amount,
       o.status AS order_status
FROM orders o
LEFT JOIN payments p ON p.order_id = o.id
WHERE o.status != 'Cancelled'
GROUP BY o.id, o.token_no, o.total_amount, o.status;

-- ---------- 10) Trigger: payment cannot exceed due (DB-level guard) ----------
DROP TRIGGER IF EXISTS trg_payments_validate;
DELIMITER $$
CREATE TRIGGER trg_payments_validate BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
    DECLARE ord_total DECIMAL(10,2) DEFAULT 0;
    DECLARE already_paid DECIMAL(10,2) DEFAULT 0;
    SELECT total_amount INTO ord_total FROM orders WHERE id = NEW.order_id;
    SELECT COALESCE(SUM(CASE WHEN type='Payment' THEN amount ELSE -amount END),0)
      INTO already_paid FROM payments WHERE order_id = NEW.order_id;
    IF NEW.type = 'Payment' AND NEW.amount > (ord_total - already_paid) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment exceeds due amount';
    END IF;
END$$
DELIMITER ;

-- ---------- 11) Stored procedures ----------
DROP PROCEDURE IF EXISTS sp_daily_sales;
DELIMITER $$
CREATE PROCEDURE sp_daily_sales(IN p_date DATE)
BEGIN
    SELECT DATE(order_date) AS sale_date, COUNT(*) AS orders_count,
           SUM(total_amount) AS billed_amount
    FROM orders
    WHERE DATE(order_date) = p_date AND status != 'Cancelled'
    GROUP BY DATE(order_date);
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_monthly_sales;
DELIMITER $$
CREATE PROCEDURE sp_monthly_sales(IN p_year INT, IN p_month INT)
BEGIN
    SELECT DATE_FORMAT(order_date,'%Y-%m') AS month_key, COUNT(*) AS orders_count,
           SUM(total_amount) AS billed_amount
    FROM orders
    WHERE YEAR(order_date) = p_year AND MONTH(order_date) = p_month AND status != 'Cancelled'
    GROUP BY DATE_FORMAT(order_date,'%Y-%m');
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_customer_history;
DELIMITER $$
CREATE PROCEDURE sp_customer_history(IN p_customer_id INT)
BEGIN
    SELECT o.id, o.token_no, o.order_date, o.status, o.total_amount,
           COALESCE((SELECT SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END)
                     FROM payments p WHERE p.order_id = o.id),0) AS paid_net
    FROM orders o
    WHERE o.customer_id = p_customer_id
    ORDER BY o.id DESC;
END$$
DELIMITER ;

