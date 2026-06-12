-- ═══════════════════════════════════════════
--  AZURA — Financial Dashboard Schema
--  Run this once in phpMyAdmin or MySQL CLI
-- ═══════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS azurabd_finance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE azurabd_finance;

-- ── Partners (you + co-owners) ──────────────
CREATE TABLE partners (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  color      VARCHAR(7)   DEFAULT '#3d7fff',
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── Capital contributions per partner ───────
CREATE TABLE investments (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  partner_id   INT          NOT NULL,
  amount       DECIMAL(12,2) NOT NULL,
  note         VARCHAR(255),
  contributed_at DATE        NOT NULL,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (partner_id) REFERENCES partners(id)
);

-- ── Expense categories ───────────────────────
CREATE TABLE categories (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(80) NOT NULL,
  color VARCHAR(7)  DEFAULT '#6b7fa3'
);

-- ── Expenses ────────────────────────────────
CREATE TABLE expenses (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT           NOT NULL,
  description VARCHAR(255)  NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  type        ENUM('debit','credit') DEFAULT 'debit',
  expense_date DATE         NOT NULL,
  created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- ── Sales ────────────────────────────────────
CREATE TABLE sales (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  description VARCHAR(255)  NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  sale_date   DATE          NOT NULL,
  status      ENUM('completed','pending','refunded') DEFAULT 'completed',
  created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Users (login) ────────────────────────────
CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(80)  NOT NULL UNIQUE,
  pass_hash  VARCHAR(255) NOT NULL,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ═══════════════════════════════════════════
--  SEED DATA
-- ═══════════════════════════════════════════

-- Default categories
INSERT INTO categories (name, color) VALUES
  ('Purchase',  '#f5a623'),
  ('Logistics', '#3d7fff'),
  ('Marketing', '#a855f7'),
  ('Supplies',  '#38bdf8'),
  ('Refund',    '#00c896'),
  ('Other',     '#6b7fa3');

-- Partners (update names/colors as needed)
INSERT INTO partners (name, color) VALUES
  ('Anwar Hossain', '#3d7fff'),
  ('Rashed',        '#a855f7'),
  ('Masum',         '#00c896');

-- Default admin user  (password: admin123 — CHANGE THIS)
INSERT INTO users (username, pass_hash) VALUES
  ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ═══════════════════════════════════════════
--  USEFUL VIEWS
-- ═══════════════════════════════════════════

CREATE OR REPLACE VIEW v_summary AS
SELECT
  (SELECT COALESCE(SUM(amount),0) FROM investments)                          AS total_invested,
  (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE type='debit')          AS total_expenses,
  (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE type='credit')         AS total_credits,
  (SELECT COALESCE(SUM(amount),0) FROM sales    WHERE status='completed')    AS total_sales,
  (SELECT COALESCE(SUM(amount),0) FROM investments) -
  (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE type='debit') +
  (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE type='credit')         AS net_balance;
