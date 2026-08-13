<?php
/**
 * StockSync API - Reports
 *
 * Replaces the mock report data the reports page used to hold.
 * Actions: inventory, low-stock, sales, summary, export (CSV download)
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'inventory';

// The CSV export sends a file, not JSON, so it is handled first.
if ($action === 'export') {
    api_require_manager();
    export_csv($conn, trim($input['type'] ?? 'inventory'));
    exit();
}

switch ($action) {

    // ---- Inventory valuation -------------------------------
    case 'inventory':
        api_require_manager();

        $result = $conn->query(
            "SELECT code, name, category, stock, price, (stock * price) AS valuation
             FROM products
             ORDER BY id ASC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Items that need reordering ------------------------
    case 'low-stock':
        // Floor Staff need this one - "Receive Low Stock Alert" is
        // their use case, so it stays open to any signed-in user.
        api_require_login();

        $result = $conn->query(
            "SELECT code, name, category, stock, reorder_level,
                    CASE WHEN stock = 0 THEN 'Critical' ELSE 'Warning' END AS urgency
             FROM products
             WHERE stock <= reorder_level
             ORDER BY stock ASC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Restock spend per supplier ------------------------
    case 'restock':
        api_require_manager();

        $result = $conn->query(
            "SELECT r.code, r.supplier_name, r.status, r.total_cost, r.created_at,
                    COALESCE(SUM(ri.quantity_ordered), 0)  AS units_ordered,
                    COALESCE(SUM(ri.quantity_received), 0) AS units_received
             FROM restock_orders r
             LEFT JOIN restock_order_items ri ON ri.restock_order_id = r.id
             GROUP BY r.id
             ORDER BY r.id DESC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Stock movement per product ------------------------
    case 'product-movement':
        api_require_manager();

        $result = $conn->query(
            "SELECT p.code, p.name, p.category, p.stock,
                    COALESCE(SUM(CASE WHEN m.type = 'in'  THEN m.quantity ELSE 0 END), 0) AS units_in,
                    COALESCE(SUM(CASE WHEN m.type = 'out' THEN m.quantity ELSE 0 END), 0) AS units_out,
                    (p.stock * p.price) AS stock_value
             FROM products p
             LEFT JOIN stock_movements m ON m.product_id = p.id
             GROUP BY p.id
             ORDER BY units_out DESC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Headline totals for the report cards ---------------
    case 'summary':
        api_require_manager();

        $totalValue  = $conn->query("SELECT COALESCE(SUM(stock * price), 0) AS v FROM products")->fetch_assoc()['v'];
        $totalItems  = $conn->query("SELECT COALESCE(SUM(stock), 0) AS v FROM products")->fetch_assoc()['v'];
        $lowStock    = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level")->fetch_assoc()['c'];
        $restockSpend = $conn->query("SELECT COALESCE(SUM(total_cost), 0) AS v FROM restock_orders WHERE status = 'Received'")->fetch_assoc()['v'];
        $restockCount = $conn->query("SELECT COUNT(*) AS c FROM restock_orders")->fetch_assoc()['c'];
        $auditCount   = $conn->query("SELECT COUNT(*) AS c FROM stock_audits WHERE status = 'Completed'")->fetch_assoc()['c'];

        json_ok([
            'stockValue'   => (float)$totalValue,
            'totalUnits'   => (int)$totalItems,
            'lowStock'     => (int)$lowStock,
            'restockSpend' => (float)$restockSpend,
            'restockCount' => (int)$restockCount,
            'auditCount'   => (int)$auditCount
        ]);
        break;

    default:
        json_error('Unknown action.');
}

/**
 * Streams a report straight to the browser as a CSV download.
 * This replaces the front-end only CSV builder the inventory page had.
 */
function export_csv($conn, $type) {
    $filename = 'stocksync-' . $type . '-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    if ($type === 'low-stock') {
        fputcsv($out, ['Code', 'Product Name', 'Category', 'Stock', 'Reorder Level', 'Urgency']);
        $result = $conn->query(
            "SELECT code, name, category, stock, reorder_level,
                    CASE WHEN stock = 0 THEN 'Critical' ELSE 'Warning' END AS urgency
             FROM products WHERE stock <= reorder_level ORDER BY stock ASC"
        );

    } elseif ($type === 'restock') {
        fputcsv($out, ['Order', 'Supplier', 'Status', 'Total Cost', 'Raised']);
        $result = $conn->query(
            "SELECT code, supplier_name, status, total_cost, created_at
             FROM restock_orders ORDER BY id DESC"
        );

    } elseif ($type === 'audit') {
        fputcsv($out, ['Audit', 'Product', 'System Count', 'Physical Count', 'Discrepancy']);
        $result = $conn->query(
            "SELECT a.code, ai.product_name, ai.system_count, ai.physical_count, ai.discrepancy
             FROM stock_audit_items ai
             JOIN stock_audits a ON a.id = ai.audit_id
             WHERE a.status = 'Completed'
             ORDER BY a.id DESC, ai.id ASC"
        );

    } else {
        fputcsv($out, ['Code', 'Product Name', 'Category', 'Warehouse', 'Stock', 'Reorder Level', 'Price', 'Valuation']);
        $result = $conn->query(
            "SELECT code, name, category, warehouse, stock, reorder_level, price, (stock * price) AS valuation
             FROM products ORDER BY id ASC"
        );
    }

    while ($row = $result->fetch_assoc()) {
        fputcsv($out, $row);
    }

    fclose($out);
}
