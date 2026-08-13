<?php
/**
 * StockSync API - Inventory
 *
 * Actions:
 *   list     - stock levels with warehouse + reorder level
 *   adjust   - add or remove stock (admin only), recorded in stock_movements
 *   history  - the movement history for one product
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- Stock levels --------------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');
        $status = trim($input['status'] ?? 'all');

        $sql    = "SELECT * FROM products WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR code LIKE ? OR warehouse LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
            $types  = "sss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $state = stock_status((int)$row['stock'], (int)$row['reorder_level']);
            $row['status_label'] = $state['label'];
            $row['status_class'] = $state['cls'];
            $row['last_updated'] = date('M d, Y', strtotime($row['updated_at']));

            if ($status !== 'all' && $status !== '' && $state['cls'] !== $status) {
                continue;
            }

            $items[] = $row;
        }
        $stmt->close();

        json_ok($items);
        break;

    // ---- Adjust stock in / out -----------------------------
    case 'adjust':
        require_method('POST');
        api_require_manager();

        $productId = (int)($input['product_id'] ?? 0);
        $type      = trim($input['type'] ?? 'in');
        $qty       = (int)($input['quantity'] ?? 0);
        $note      = trim($input['note'] ?? '');

        if ($productId <= 0) {
            json_error('Please choose a product.');
        }
        if ($qty <= 0) {
            json_error('Enter a valid quantity.');
        }
        if (!in_array($type, ['in', 'out'], true)) {
            json_error('Adjustment type must be in or out.');
        }

        $stmt = $conn->prepare("SELECT id, name, stock FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            json_error('Product not found.', 404);
        }

        // Stock never goes below zero - same rule the page used before.
        $current = (int)$product['stock'];
        $newQty  = $type === 'in' ? $current + $qty : max(0, $current - $qty);

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmt->bind_param("ii", $newQty, $productId);
            $stmt->execute();
            $stmt->close();

            $userId = $_SESSION['user_id'];
            $stmt = $conn->prepare(
                "INSERT INTO stock_movements (product_id, type, quantity, note, user_id) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("isisi", $productId, $type, $qty, $note, $userId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

        } catch (Exception $ex) {
            $conn->rollback();
            json_error('Could not adjust the stock.');
        }

        log_activity('Stock adjusted', $product['name'] . " $type $qty (now $newQty)");
        check_low_stock($productId);

        json_ok(['stock' => $newQty], 'Stock updated successfully.');
        break;

    // ---- Movement history ----------------------------------
    case 'history':
        api_require_login();

        $productId = (int)($input['product_id'] ?? 0);

        $stmt = $conn->prepare(
            "SELECT m.*, u.name AS user_name
             FROM stock_movements m
             LEFT JOIN users u ON u.id = m.user_id
             WHERE m.product_id = ?
             ORDER BY m.id DESC
             LIMIT 50"
        );
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();

        $moves = [];
        while ($row = $result->fetch_assoc()) {
            $row['created_label'] = date('M d, Y H:i', strtotime($row['created_at']));
            $moves[] = $row;
        }
        $stmt->close();

        json_ok($moves);
        break;

    default:
        json_error('Unknown action.');
}
