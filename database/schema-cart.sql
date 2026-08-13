-- ============================================================
-- StockSync - Cart, product images and checkout details
-- ============================================================
-- Extends the existing stocksync_db. Nothing is dropped.
--
-- Run with:  /opt/lampp/bin/mysql -u root stocksync_db < schema-cart.sql
-- ============================================================

-- 1. Product image ------------------------------------------
-- Stores the path of the uploaded picture, e.g. uploads/products/p_12.jpg
-- NULL means "no image yet" and the pages fall back to a placeholder.

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT NULL AFTER status,
    ADD COLUMN IF NOT EXISTS description VARCHAR(500) DEFAULT '' AFTER name;

-- 2. Shopping cart ------------------------------------------
-- One row per product per user. The UNIQUE key means adding the
-- same product twice updates the quantity instead of duplicating.

CREATE TABLE IF NOT EXISTS cart (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    quantity   INT NOT NULL DEFAULT 1,
    added_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_cart_item (user_id, product_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Checkout details on the order --------------------------

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS shipping_address VARCHAR(500) DEFAULT '' AFTER customer_name,
    ADD COLUMN IF NOT EXISTS payment_method   VARCHAR(50)  DEFAULT 'Cash' AFTER shipping_address,
    ADD COLUMN IF NOT EXISTS contact_phone    VARCHAR(50)  DEFAULT '' AFTER payment_method;
