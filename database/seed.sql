-- ============================================================
-- StockSync - Seed Data
-- ============================================================
-- These rows are the SAME records that were previously hardcoded
-- inside the HTML pages, so the application looks unchanged after
-- switching to the real database.
--
-- Run with:  /opt/lampp/bin/mysql -u root stocksync_db < seed.sql
-- ============================================================

-- Categories (previously hardcoded in category.html) ---------

INSERT IGNORE INTO categories (code, name, description, status) VALUES
('CAT001', 'Electronics',     'Electronic devices and gadgets',    'Active'),
('CAT002', 'Accessories',     'Computer accessories and tools',    'Active'),
('CAT003', 'Office Supplies', 'Office equipment and stationery',   'Active'),
('CAT004', 'Furniture',       'Office furniture and equipment',    'Inactive'),
('CAT005', 'Networking',      'Routers, Switches & Cables',        'Active');

-- Suppliers (previously hardcoded in supplier.html) ----------

INSERT IGNORE INTO suppliers (code, name, contact_person, email, phone, address, status) VALUES
('SUP001', 'Tech World Pvt Ltd',       'John Shakya',   'john@techworld.com',  '+977-9800000001', 'Kathmandu, Nepal', 'active'),
('SUP002', 'Digital Suppliers',        'Ravi Brown',    'michael@digital.com', '+977-9800000002', 'Lalitpur, Nepal',  'active'),
('SUP003', 'Everest Electronics',      'Ram Shrestha',  'ram@everest.com',     '+977-9800000003', 'Bhaktapur, Nepal', 'pending'),
('SUP004', 'Office Mart',              'Sita Maharjan', 'sita@officemart.com', '+977-9800000004', 'Pokhara, Nepal',   'active'),
('SUP005', 'Global Network Solutions', 'Hari Karki',    'hari@globalnet.com',  '+977-9800000005', 'Chitwan, Nepal',   'active');

-- Products (previously hardcoded in product.html / inventory.html)

INSERT IGNORE INTO products (code, name, category, supplier, stock, reorder_level, warehouse, price, status) VALUES
('P001', 'Wireless Mouse', 'Accessories', 'Tech World Pvt Ltd',       150, 30, 'Warehouse A', 2000.00, 'Active'),
('P002', 'Keyboard',       'Accessories', 'Digital Suppliers',         15, 20, 'Warehouse A', 3500.00, 'Active'),
('P003', 'Monitor 24"',    'Electronics', 'Everest Electronics',        0, 10, 'Warehouse B', 1800.00, 'Active'),
('P004', 'USB Cable',      'Accessories', 'Office Mart',              200, 40, 'Warehouse B',  800.00, 'Active'),
('P005', 'Laptop Stand',   'Accessories', 'Global Network Solutions',  35, 15, 'Warehouse A', 1200.00, 'Active'),
('P006', 'HDMI Cable 2m',  'Networking',  'Global Network Solutions',   8, 15, 'Warehouse B',  600.00, 'Active');

-- Orders (previously hardcoded in order.html) -----------------

INSERT IGNORE INTO orders (code, customer_name, total_amount, order_date, status) VALUES
('ORD001', 'John Smith',    100.00,  '2026-08-01', 'Completed'),
('ORD002', 'Sarah Johnson', 900.00,  '2026-08-02', 'Pending'),
('ORD003', 'Michael Brown', 3600.00, '2026-08-02', 'Completed'),
('ORD004', 'Ram Sharma',    1600.00, '2026-08-03', 'Cancelled'),
('ORD005', 'Sita Maharjan', 1200.00, '2026-08-04', 'Pending');

-- Order items, linked to the orders and products above --------

INSERT IGNORE INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal)
SELECT o.id, p.id, p.name, x.qty, x.price, x.qty * x.price
FROM (
    SELECT 'ORD001' AS ocode, 'P001' AS pcode, 5  AS qty, 20.00   AS price UNION ALL
    SELECT 'ORD002', 'P002', 3,  300.00 UNION ALL
    SELECT 'ORD003', 'P003', 2,  1800.00 UNION ALL
    SELECT 'ORD004', 'P004', 20, 80.00 UNION ALL
    SELECT 'ORD005', 'P005', 4,  300.00
) AS x
JOIN orders   o ON o.code = x.ocode
JOIN products p ON p.code = x.pcode;

-- Global company settings (previously hardcoded in settings.html)

INSERT IGNORE INTO settings (user_id, setting_key, setting_value) VALUES
(NULL, 'company_name',    'StockSync'),
(NULL, 'company_email',   'info@stocksync.com'),
(NULL, 'company_phone',   '+977-9800000000'),
(NULL, 'company_address', 'Kathmandu, Nepal'),
(NULL, 'currency',        'Rs'),
(NULL, 'language',        'English'),
(NULL, 'timezone',        'Asia/Kathmandu'),
(NULL, 'notif_email',     '1'),
(NULL, 'notif_low_stock', '1'),
(NULL, 'notif_orders',    '1'),
(NULL, 'notif_suppliers', '0');

-- Starter notifications (previously hardcoded in notification.html)

INSERT IGNORE INTO notifications (user_id, type, title, message, is_read) VALUES
(NULL, 'low',     'Low Stock Alert',     'Keyboard inventory dropped below its reorder level.', 0),
(NULL, 'order',   'New Order Received',  'Order ORD005 has been placed successfully.',          0),
(NULL, 'success', 'Order Delivered',     'Order ORD003 has been completed.',                    0),
(NULL, 'info',    'Report Generated',    'Monthly inventory report is ready for download.',     1);
