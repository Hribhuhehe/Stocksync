<?php
/**
 * StockSync API - Dashboard
 *
 * Actions:
 *   stats     - the counters shown on the admin dashboard cards
 *   activity  - the "Recent System Activities" list
 *   chart     - stock movement totals for the overview graph
 *   my_stats  - the counters shown on the user dashboard
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'stats';

switch ($action) {

    // ---- Admin dashboard counters --------------------------
    case 'stats':
        api_require_manager();

        // These four are the headline figures the proposal shows on the
        // dashboard: Total Products, Inventory Value, Low Stock, Suppliers.
        $totalProducts  = $conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];
        $lowStockCount  = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level")->fetch_assoc()['c'];
        $outOfStock     = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= 0")->fetch_assoc()['c'];
        $totalSuppliers = $conn->query("SELECT COUNT(*) AS c FROM suppliers")->fetch_assoc()['c'];
        $totalCategories= $conn->query("SELECT COUNT(*) AS c FROM categories")->fetch_assoc()['c'];
        $totalUsers     = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
        $totalUnits     = $conn->query("SELECT COALESCE(SUM(stock), 0) AS v FROM products")->fetch_assoc()['v'];
        $stockValue     = $conn->query("SELECT COALESCE(SUM(stock * price), 0) AS v FROM products")->fetch_assoc()['v'];

        // Restock pipeline
        $openRestocks   = $conn->query("SELECT COUNT(*) AS c FROM restock_orders WHERE status IN ('Pending','Ordered')")->fetch_assoc()['c'];
        $totalRestocks  = $conn->query("SELECT COUNT(*) AS c FROM restock_orders")->fetch_assoc()['c'];
        $openAudit      = $conn->query("SELECT COUNT(*) AS c FROM stock_audits WHERE status = 'In Progress'")->fetch_assoc()['c'];

        json_ok([
            'totalProducts'   => (int)$totalProducts,
            'lowStockCount'   => (int)$lowStockCount,
            'outOfStock'      => (int)$outOfStock,
            'totalSuppliers'  => (int)$totalSuppliers,
            'totalCategories' => (int)$totalCategories,
            'totalUsers'      => (int)$totalUsers,
            'totalUnits'      => (int)$totalUnits,
            'stockValue'      => (float)$stockValue,
            'openRestocks'    => (int)$openRestocks,
            'totalRestocks'   => (int)$totalRestocks,
            'openAudit'       => (int)$openAudit
        ]);
        break;

    // ---- Recent activity list ------------------------------
    case 'activity':
        api_require_manager();

        $result = $conn->query(
            "SELECT a.*, u.name AS user_name
             FROM activity_log a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC
             LIMIT 8"
        );

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $row['time_label'] = activity_time_ago($row['created_at']);
            $items[] = $row;
        }

        json_ok($items);
        break;

    // ---- Stock overview chart ------------------------------
    case 'chart':
        api_require_manager();

        // Units moved in and out over the last 7 days.
        $result = $conn->query(
            "SELECT DATE(created_at) AS d,
                    SUM(CASE WHEN type = 'in'  THEN quantity ELSE 0 END) AS stock_in,
                    SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END) AS stock_out
             FROM stock_movements
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC"
        );

        $points = [];
        while ($row = $result->fetch_assoc()) {
            $points[] = [
                'date'      => $row['d'],
                'stock_in'  => (int)$row['stock_in'],
                'stock_out' => (int)$row['stock_out']
            ];
        }

        json_ok($points);
        break;

    // ---- Floor Staff dashboard counters --------------------
    case 'my_stats':
        api_require_login();

        $userId = $_SESSION['user_id'];

        $totalProducts = $conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];
        $lowStock      = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level")->fetch_assoc()['c'];
        $outOfStock    = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= 0")->fetch_assoc()['c'];
        $totalUnits    = $conn->query("SELECT COALESCE(SUM(stock), 0) AS v FROM products")->fetch_assoc()['v'];

        // Deliveries this person can receive right now
        $awaiting = $conn->query(
            "SELECT COUNT(*) AS c FROM restock_orders WHERE status IN ('Pending','Ordered')"
        )->fetch_assoc()['c'];

        // What this person has received recently
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS c FROM stock_movements
             WHERE user_id = ? AND source = 'restock' AND type = 'in'"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $myReceipts = $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS c FROM notifications
             WHERE (user_id IS NULL OR user_id = ?) AND is_read = 0"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $unread = $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        json_ok([
            'totalProducts' => (int)$totalProducts,
            'lowStock'      => (int)$lowStock,
            'outOfStock'    => (int)$outOfStock,
            'totalUnits'    => (int)$totalUnits,
            'awaiting'      => (int)$awaiting,
            'myReceipts'    => (int)$myReceipts,
            'unread'        => (int)$unread
        ]);
        break;

    default:
        json_error('Unknown action.');
}

/**
 * Friendly relative time for the activity feed.
 */
function activity_time_ago($timestamp) {
    $diff = time() - strtotime($timestamp);

    if ($diff < 60)    return 'Just now';
    if ($diff < 3600)  return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';

    return date('M d, Y', strtotime($timestamp));
}
