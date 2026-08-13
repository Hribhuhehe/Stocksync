-- ============================================================
-- StockSync - Convert to the Inventory Management System
--            described in the project proposal
-- ============================================================
-- This removes the e-commerce layer (shopping cart, customer
-- checkout) and puts the proposal's real inventory features in
-- its place:
--
--   * three roles: Admin, Store Manager, Floor Staff
--   * restock orders raised to SUPPLIERS (not customer orders)
--   * receiving stock against a restock order (goods in)
--   * stock audits - physical count vs system count
--
-- Run with:
--   /opt/lampp/bin/mysql -u root stocksync_db < schema-ims.sql
-- ============================================================


-- 1. ROLES ---------------------------------------------------
-- The proposal defines Admin / Store Manager / Floor Staff.
-- Everyone who was a generic "user" becomes Floor Staff.

UPDATE users SET role = 'staff' WHERE role = 'user';


-- 2. REMOVE THE SHOPPING CART --------------------------------
-- Customers no longer exist in this system, so neither does a cart.

DROP TABLE IF EXISTS cart;


-- 3. RESTOCK ORDERS ------------------------------------------
-- "Process Restock Order" from the use case diagram: when stock
-- runs low the Store Manager raises an order to a supplier.
-- Receiving it later increases stock.

CREATE TABLE IF NOT EXISTS restock_orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20)  NOT NULL UNIQUE,      -- RO001, RO002 ...
    supplier_id   INT          DEFAULT NULL,
    supplier_name VARCHAR(255) NOT NULL,             -- kept if the supplier is removed
    status        VARCHAR(20)  DEFAULT 'Pending',    -- Pending / Ordered / Received / Cancelled
    total_cost    DECIMAL(10,2) DEFAULT 0.00,
    expected_date DATE         DEFAULT NULL,
    note          VARCHAR(500) DEFAULT '',
    created_by    INT          DEFAULT NULL,
    received_by   INT          DEFAULT NULL,
    received_at   TIMESTAMP    NULL DEFAULT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ro_supplier FOREIGN KEY (supplier_id)
        REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT fk_ro_creator FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_ro_receiver FOREIGN KEY (received_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS restock_order_items (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    restock_order_id  INT NOT NULL,
    product_id        INT DEFAULT NULL,
    product_name      VARCHAR(255) NOT NULL,
    quantity_ordered  INT DEFAULT 0,
    quantity_received INT DEFAULT 0,                 -- filled in when goods arrive
    unit_cost         DECIMAL(10,2) DEFAULT 0.00,
    subtotal          DECIMAL(10,2) DEFAULT 0.00,
    CONSTRAINT fk_roi_order FOREIGN KEY (restock_order_id)
        REFERENCES restock_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_roi_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 4. STOCK AUDITS --------------------------------------------
-- "Perform Stock Audit" from the use case scenario: the manager
-- enters the physical count for each item, the system compares it
-- with the database count and records the discrepancy.

CREATE TABLE IF NOT EXISTS stock_audits (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20) NOT NULL UNIQUE,       -- AUD001, AUD002 ...
    status        VARCHAR(20) DEFAULT 'In Progress', -- In Progress / Completed / Cancelled
    performed_by  INT DEFAULT NULL,
    note          VARCHAR(500) DEFAULT '',
    total_items   INT DEFAULT 0,
    discrepancies INT DEFAULT 0,
    started_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at  TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_audit_user FOREIGN KEY (performed_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS stock_audit_items (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    audit_id       INT NOT NULL,
    product_id     INT DEFAULT NULL,
    product_name   VARCHAR(255) NOT NULL,
    system_count   INT DEFAULT 0,                    -- what the database believed
    physical_count INT DEFAULT NULL,                 -- what was counted on the shelf
    discrepancy    INT DEFAULT 0,                    -- physical - system
    note           VARCHAR(255) DEFAULT '',
    CONSTRAINT fk_audit_item_audit FOREIGN KEY (audit_id)
        REFERENCES stock_audits(id) ON DELETE CASCADE,
    CONSTRAINT fk_audit_item_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 5. TIDY UP THE PRODUCTS TABLE ------------------------------
-- Products are stock items now, not shop listings, so they carry
-- a cost price alongside the selling price.

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS cost_price DECIMAL(10,2) DEFAULT 0.00 AFTER price;


-- 6. STOCK MOVEMENTS ------------------------------------------
-- Widen the reason column so movements can say where they came from.

ALTER TABLE stock_movements
    ADD COLUMN IF NOT EXISTS source VARCHAR(30) DEFAULT 'manual'
        AFTER type;   -- manual / restock / audit / receive


-- 7. HELPFUL INDEXES ------------------------------------------
CREATE INDEX idx_restock_status ON restock_orders(status);
CREATE INDEX idx_audit_status   ON stock_audits(status);
