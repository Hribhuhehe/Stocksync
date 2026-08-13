<?php
/**
 * StockSync - Database Connection
 *
 * Single source of truth for database credentials.
 * Connects to the SAME MySQL/MariaDB database that phpMyAdmin shows at
 * http://localhost/phpmyadmin/?db=stocksync_db
 *
 * Any page that needs the database should do:
 *     require_once 'db.php';
 * and then use the $conn object.
 */

// --- Connection settings (XAMPP defaults) ---
define('DB_HOST', '127.0.0.1');   // MariaDB listens here on port 3306
define('DB_USER', 'root');        // XAMPP default user
define('DB_PASS', '');            // XAMPP default: no password
define('DB_NAME', 'stocksync_db');

// Make mysqli throw exceptions instead of failing silently,
// so mistakes surface immediately during development.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // utf8mb4 matches the tables' charset and supports emoji / all languages.
    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {
    // Never print credentials or raw SQL errors to the browser.
    http_response_code(500);
    die(
        '<h2 style="font-family:sans-serif;color:#b91c1c;">Database connection failed</h2>' .
        '<p style="font-family:sans-serif;">Check that <strong>MySQL</strong> is running in the XAMPP control panel, ' .
        'and that the database <strong>' . DB_NAME . '</strong> exists.</p>'
    );
}
