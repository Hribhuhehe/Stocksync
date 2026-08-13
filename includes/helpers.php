<?php
/**
 * StockSync - Shared Helper Functions
 *
 * Small utilities used by both the pages and the API endpoints.
 */

require_once __DIR__ . '/db.php';

/**
 * Short escape helper for printing values into HTML.
 * Same job as htmlspecialchars(), just quicker to type.
 */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * The email providers people are allowed to register with.
 *
 * Without this list anything that merely *looks* like an email got in -
 * test@123.com, 123@123.com and so on. Only well known mailbox
 * providers are accepted now.
 */
function allowed_email_domains() {
    return [
        // Google
        'gmail.com', 'googlemail.com',
        // Microsoft
        'outlook.com', 'outlook.co.uk', 'hotmail.com', 'hotmail.co.uk',
        'live.com', 'live.co.uk', 'msn.com',
        // Yahoo
        'yahoo.com', 'yahoo.co.uk', 'yahoo.co.in', 'ymail.com', 'rocketmail.com',
        // Apple
        'icloud.com', 'me.com', 'mac.com',
        // Proton
        'proton.me', 'protonmail.com',
        // Other well known providers
        'aol.com', 'zoho.com', 'gmx.com', 'gmx.net', 'mail.com',
        'yandex.com', 'yandex.ru', 'tutanota.com', 'fastmail.com',
    ];
}

/**
 * Checks an address is both a valid email AND from an accepted provider.
 *
 * Returns an empty string when the address is fine, or the message to
 * show the person when it is not.
 */
function check_email_allowed($email) {
    $email = trim($email);

    if ($email === '') {
        return 'Please enter an email address.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }

    // Everything after the @, lower-cased so Gmail.com matches gmail.com.
    $parts  = explode('@', $email);
    $domain = strtolower(end($parts));

    if (!in_array($domain, allowed_email_domains(), true)) {
        return 'Please use an email from a recognised provider such as Gmail, Outlook, Yahoo or iCloud.';
    }

    return '';
}

/**
 * Builds the next display code for a table, e.g. P007 / SUP006 / ORD006.
 * Reads the highest existing number and adds one.
 */
function next_code($table, $prefix, $column = 'code') {
    global $conn;

    // Table and column names cannot be bound, so they are whitelisted
    // by the callers inside this project - never taken from user input.
    $sql = "SELECT `$column` FROM `$table` ORDER BY id DESC";
    $res = $conn->query($sql);

    $max = 0;
    while ($row = $res->fetch_assoc()) {
        $num = (int) preg_replace('/\D/', '', $row[$column]);
        if ($num > $max) {
            $max = $num;
        }
    }

    return $prefix . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
}

/**
 * Works out the stock status label the UI expects.
 * Mirrors the getStatus() function the pages already used in JavaScript.
 */
function stock_status($stock, $reorderLevel = 10) {
    if ($stock <= 0) {
        return ['label' => 'Out of Stock', 'cls' => 'outstock'];
    }
    if ($stock <= $reorderLevel) {
        return ['label' => 'Low Stock', 'cls' => 'lowstock'];
    }
    return ['label' => 'In Stock', 'cls' => 'instock'];
}

/**
 * Records something that happened, for the dashboard activity panel.
 */
function log_activity($action, $details = '') {
    global $conn;

    $userId = $_SESSION['user_id'] ?? null;

    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
    $stmt->close();
}

/**
 * Creates a notification row. user_id NULL means everybody sees it.
 */
function add_notification($type, $title, $message, $userId = null) {
    global $conn;

    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $userId, $type, $title, $message);
    $stmt->execute();
    $stmt->close();
}

/**
 * Raises a low-stock notification when a product drops to or below
 * its reorder level. Called after stock changes.
 */
function check_low_stock($productId) {
    global $conn;

    $stmt = $conn->prepare("SELECT name, stock, reorder_level FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        return;
    }

    if ($product['stock'] <= $product['reorder_level']) {
        add_notification(
            'low',
            'Low Stock Alert',
            $product['name'] . ' has dropped to ' . $product['stock'] . ' units.'
        );
    }
}

/**
 * Reads a setting value. $userId NULL reads the global/company setting.
 */
function get_setting($key, $default = '', $userId = null) {
    global $conn;

    if ($userId === null) {
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? AND user_id IS NULL");
        $stmt->bind_param("s", $key);
    } else {
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? AND user_id = ?");
        $stmt->bind_param("si", $key, $userId);
    }

    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ? $row['setting_value'] : $default;
}

/**
 * Saves a setting, creating it if it does not exist yet.
 *
 * Note: MySQL treats NULLs as distinct inside a UNIQUE key, so
 * "ON DUPLICATE KEY UPDATE" never fires for the global settings
 * (which use user_id NULL). The row is therefore looked up first
 * and then updated or inserted explicitly.
 */
function set_setting($key, $value, $userId = null) {
    global $conn;

    // Does the setting already exist?
    if ($userId === null) {
        $stmt = $conn->prepare("SELECT id FROM settings WHERE setting_key = ? AND user_id IS NULL");
        $stmt->bind_param("s", $key);
    } else {
        $stmt = $conn->prepare("SELECT id FROM settings WHERE setting_key = ? AND user_id = ?");
        $stmt->bind_param("si", $key, $userId);
    }

    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE id = ?");
        $stmt->bind_param("si", $value, $existing['id']);
    } else {
        $stmt = $conn->prepare("INSERT INTO settings (user_id, setting_key, setting_value) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $key, $value);
    }

    $stmt->execute();
    $stmt->close();
}
