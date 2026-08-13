-- ============================================================
-- StockSync - Database Schema
-- ============================================================
-- Extends the EXISTING stocksync_db database.
-- The `users` and `products` tables already exist and are kept
-- as they are - this script only adds the missing columns and
-- the missing tables the admin/user pages need.
--
-- Run with:  /opt/lampp/bin/mysql -u root stocksync_db < schema.sql
-- ============================================================

-- 1. Extend the existing PRODUCTS table -----------------------
-- The inventory page needs a reorder level and a warehouse.

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS reorder_level INT DEFAULT 10 AFTER stock,
    ADD COLUMN IF NOT EXISTS warehouse VARCHAR(100) DEFAULT 'Warehouse A' AFTER reorder_level,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 2. CATEGORIES ----------------------------------------------

CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT '',
    status      VARCHAR(20)  DEFAULT 'Active',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. SUPPLIERS -----------------------------------------------

CREATE TABLE IF NOT EXISTS suppliers (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20)  NOT NULL UNIQUE,
    name           VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255) DEFAULT '',
    email          VARCHAR(255) DEFAULT '',
    phone          VARCHAR(50)  DEFAULT '',
    address        VARCHAR(255) DEFAULT '',
    status         VARCHAR(20)  DEFAULT 'active',
    created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. ORDERS --------------------------------------------------

CREATE TABLE IF NOT EXISTS orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20)  NOT NULL UNIQUE,
    customer_name VARCHAR(255) NOT NULL,
    user_id       INT          DEFAULT NULL,
    total_amount  DECIMAL(10,2) DEFAULT 0.00,
    order_date    DATE         NOT NULL,
    status        VARCHAR(20)  DEFAULT 'Pending',
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. ORDER ITEMS ---------------------------------------------
-- One order can contain many products.

CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    product_id   INT DEFAULT NULL,
    product_name VARCHAR(255) NOT NULL,
    quantity     INT DEFAULT 1,
    unit_price   DECIMAL(10,2) DEFAULT 0.00,
    subtotal     DECIMAL(10,2) DEFAULT 0.00,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. STOCK MOVEMENTS -----------------------------------------
-- Every stock adjustment made on the inventory page is recorded.

CREATE TABLE IF NOT EXISTS stock_movements (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    type        VARCHAR(10) NOT NULL,          -- 'in' or 'out'
    quantity    INT NOT NULL,
    note        VARCHAR(255) DEFAULT '',
    user_id     INT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_moves_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_moves_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. NOTIFICATIONS -------------------------------------------

CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT DEFAULT NULL,               -- NULL = visible to everyone
    type       VARCHAR(30) DEFAULT 'info',     -- low / order / success / info
    title      VARCHAR(255) NOT NULL,
    message    VARCHAR(500) DEFAULT '',
    is_read    TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. SETTINGS ------------------------------------------------
-- Simple key/value store used by the admin + user settings pages.

CREATE TABLE IF NOT EXISTS settings (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT DEFAULT NULL,            -- NULL = global/company setting
    setting_key   VARCHAR(100) NOT NULL,
    setting_value TEXT,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_setting (user_id, setting_key),
    CONSTRAINT fk_settings_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. ACTIVITY LOG --------------------------------------------
-- Feeds the "Recent System Activities" panel on the dashboard.

CREATE TABLE IF NOT EXISTS activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT DEFAULT NULL,
    action     VARCHAR(100) NOT NULL,
    details    VARCHAR(500) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Helpful indexes for the search / filter features
CREATE INDEX idx_products_name    ON products(name);
CREATE INDEX idx_products_status  ON products(status);
CREATE INDEX idx_orders_status    ON orders(status);
CREATE INDEX idx_orders_date      ON orders(order_date);
