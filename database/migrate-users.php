<?php
/**
 * StockSync - One-off user migration
 *
 * Copies the users that were left behind in the old SQLite file
 * (inventorymanagement/server/stocksync.db) into the real MySQL
 * `users` table, and makes sure a default admin account exists.
 *
 * The old passwords were hashed with bcrypt ($2b$) by Node.
 * PHP's password_verify() reads that format, so the existing
 * passwords keep working - nothing needs to be reset.
 *
 * Run once from the terminal:
 *     /opt/lampp/bin/php migrate-users.php
 */

require_once __DIR__ . '/../includes/db.php';

$sqlitePath = __DIR__ . '/../inventorymanagement/server/stocksync.db';

echo "StockSync user migration\n";
echo "========================\n\n";

// 1. Make sure a default admin account exists ----------------

$adminEmail    = 'admin@stocksync.com';
$adminPassword = 'admin123';

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $adminEmail);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$exists) {
    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $name = 'Admin';
    $role = 'admin';

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $adminEmail, $hash, $role);
    $stmt->execute();
    $stmt->close();

    echo "Created default admin:  $adminEmail  /  $adminPassword\n";
} else {
    echo "Default admin already exists: $adminEmail\n";
}

// 2. Copy the old SQLite users across -------------------------

if (!file_exists($sqlitePath)) {
    echo "\nNo SQLite file found - skipping import.\n";
    exit;
}

$sqlite = new PDO('sqlite:' . $sqlitePath);
$oldUsers = $sqlite->query("SELECT fullName, email, password FROM users")->fetchAll(PDO::FETCH_ASSOC);

echo "\nFound " . count($oldUsers) . " users in the old SQLite file.\n\n";

$imported = 0;
$skipped  = 0;

foreach ($oldUsers as $old) {
    $email = trim($old['email'] ?? '');
    if ($email === '') {
        $skipped++;
        continue;
    }

    // Skip anyone already in MySQL (email is unique).
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $already = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($already) {
        echo "  skipped (already exists): $email\n";
        $skipped++;
        continue;
    }

    // Some old rows stored the email in the name column - tidy that up.
    $name = trim($old['fullName'] ?? '');
    if ($name === '' || $name === $email) {
        $name = ucfirst(explode('@', $email)[0]);
    }

    $password = $old['password'];   // bcrypt hash, kept as-is
    $role     = 'user';

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);
    $stmt->execute();
    $stmt->close();

    echo "  imported: $email  ($name)\n";
    $imported++;
}

echo "\nDone. Imported $imported, skipped $skipped.\n";

$total = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
echo "Total users now in MySQL: $total\n";
