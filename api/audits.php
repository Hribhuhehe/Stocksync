<?php
/**
 * StockSync API - Stock Audits
 *
 * This implements "Perform Stock Audit" exactly as the proposal's
 * use case scenario describes it:
 *
 *   1. Store Manager starts an audit
 *   2. The system lists every product with its database count
 *   3. The manager enters the physical count for each item
 *   4. The system compares the two and works out the discrepancy
 *   5. The manager reviews and saves the audit log
 *   6. The system produces the report and updates the inventory
 *
 * Actions: list, get, start, save_counts, complete, cancel, delete
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List audits ----------------------------------------
    case 'list':
        api_require_manager();

        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS performed_by_name
             FROM stock_audits a
             LEFT JOIN users u ON u.id = a.performed_by
             ORDER BY a.id DESC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $audits = [];
        while ($row = $result->fetch_assoc()) {
            $audits[] = $row;
        }
        $stmt->close();

        json_ok($audits);
        break;

    // ---- One audit with every counted line ------------------
    case 'get':
        api_require_manager();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS performed_by_name
             FROM stock_audits a
             LEFT JOIN users u ON u.id = a.performed_by
             WHERE a.id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }

        $stmt = $conn->prepare(
            "SELECT ai.*, p.code AS product_code, p.warehouse
             FROM stock_audit_items ai
             LEFT JOIN products p ON p.id = ai.product_id
             WHERE ai.audit_id = ?
             ORDER BY ai.id ASC"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();

        $audit['items'] = $items;

        json_ok($audit);
        break;

    // ---- Start a new audit ----------------------------------
    // Step 5 of the scenario: the system takes a snapshot of every
    // product so the counts are compared against a fixed baseline.
    case 'start':
        require_method('POST');
        api_require_manager();

        // Only one audit may be open at a time, or counts get muddled.
        $open = $conn->query("SELECT id, code FROM stock_audits WHERE status = 'In Progress' LIMIT 1")->fetch_assoc();
        if ($open) {
            json_error('Audit ' . $open['code'] . ' is still in progress. Finish or cancel it first.');
        }

        $note   = trim($input['note'] ?? '');
        $code   = next_code('stock_audits', 'AUD');
        $userId = $_SESSION['user_id'];

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("INSERT INTO stock_audits (code, performed_by, note) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $code, $userId, $note);
            $stmt->execute();
            $auditId = $stmt->insert_id;
            $stmt->close();

            // Snapshot every product's current system count.
            $result = $conn->query("SELECT id, name, stock FROM products ORDER BY id ASC");

            $count = 0;
            while ($product = $result->fetch_assoc()) {
                $stmt = $conn->prepare(
                    "INSERT INTO stock_audit_items (audit_id, product_id, product_name, system_count)
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("iisi", $auditId, $product['id'], $product['name'], $product['stock']);
                $stmt->execute();
                $stmt->close();
                $count++;
            }

            $stmt = $conn->prepare("UPDATE stock_audits SET total_items = ? WHERE id = ?");
            $stmt->bind_param("ii", $count, $auditId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

        } catch (Exception $ex) {
            $conn->rollback();
            json_error('Could not start the audit. Please try again.');
        }

        log_activity('Stock audit started', $code . " covering $count products");

        json_ok(['id' => $auditId, 'code' => $code, 'total_items' => $count], 'Audit ' . $code . ' started.');
        break;

    // ---- Save the physical counts ---------------------------
    // Steps 6-8: the manager types what is on the shelf and the
    // system works out each discrepancy.
    case 'save_counts':
        require_method('POST');
        api_require_manager();

        $auditId = (int)($input['audit_id'] ?? 0);
        $counts  = $input['counts'] ?? [];   // [{item_id, physical_count, note}]

        $stmt = $conn->prepare("SELECT id, code, status FROM stock_audits WHERE id = ?");
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }
        if ($audit['status'] !== 'In Progress') {
            json_error('This audit is closed and can no longer be edited.');
        }
        if (!is_array($counts) || empty($counts)) {
            json_error('No counts were submitted.');
        }

        foreach ($counts as $entry) {
            $itemId = (int)($entry['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }

            // An empty box means "not counted yet", which is different from zero.
            $raw = $entry['physical_count'] ?? '';
            if ($raw === '' || $raw === null) {
                $stmt = $conn->prepare(
                    "UPDATE stock_audit_items SET physical_count = NULL, discrepancy = 0
                     WHERE id = ? AND audit_id = ?"
                );
                $stmt->bind_param("ii", $itemId, $auditId);
                $stmt->execute();
                $stmt->close();
                continue;
            }

            $physical = max(0, (int)$raw);
            $note     = trim($entry['note'] ?? '');

            // discrepancy = what is really there minus what we believed
            $stmt = $conn->prepare(
                "UPDATE stock_audit_items
                 SET physical_count = ?, discrepancy = ? - system_count, note = ?
                 WHERE id = ? AND audit_id = ?"
            );
            $stmt->bind_param("iisii", $physical, $physical, $note, $itemId, $auditId);
            $stmt->execute();
            $stmt->close();
        }

        // Refresh the headline discrepancy count.
        $stmt = $conn->prepare(
            "UPDATE stock_audits
             SET discrepancies = (SELECT COUNT(*) FROM stock_audit_items
                                  WHERE audit_id = ? AND physical_count IS NOT NULL AND discrepancy <> 0)
             WHERE id = ?"
        );
        $stmt->bind_param("ii", $auditId, $auditId);
        $stmt->execute();
        $stmt->close();

        json_ok(null, 'Counts saved.');
        break;

    // ---- Complete the audit ---------------------------------
    // Step 10: the inventory is corrected to match the physical count.
    case 'complete':
        require_method('POST');
        api_require_manager();

        $auditId = (int)($input['audit_id'] ?? 0);

        $stmt = $conn->prepare("SELECT id, code, status FROM stock_audits WHERE id = ?");
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }
        if ($audit['status'] !== 'In Progress') {
            json_error('This audit has already been closed.');
        }

        // Only lines that were actually counted are applied.
        $stmt = $conn->prepare(
            "SELECT id, product_id, product_name, system_count, physical_count, discrepancy
             FROM stock_audit_items
             WHERE audit_id = ? AND physical_count IS NOT NULL"
        );
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $result = $stmt->get_result();

        $counted = [];
        while ($row = $result->fetch_assoc()) {
            $counted[] = $row;
        }
        $stmt->close();

        if (empty($counted)) {
            json_error('Enter at least one physical count before completing the audit.');
        }

        $userId    = $_SESSION['user_id'];
        $corrected = 0;

        $conn->begin_transaction();

        try {
            foreach ($counted as $line) {
                $difference = (int)$line['discrepancy'];

                if ($difference === 0 || !$line['product_id']) {
                    continue;
                }

                // The shelf is the truth - correct the database to match.
                $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stmt->bind_param("ii", $line['physical_count'], $line['product_id']);
                $stmt->execute();
                $stmt->close();

                // Record the correction so the history explains itself.
                $type   = $difference > 0 ? 'in' : 'out';
                $amount = abs($difference);
                $source = 'audit';
                $note   = 'Audit ' . $audit['code'] . ' correction (system ' . $line['system_count']
                        . ' -> counted ' . $line['physical_count'] . ')';

                $stmt = $conn->prepare(
                    "INSERT INTO stock_movements (product_id, type, source, quantity, note, user_id)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("issisi", $line['product_id'], $type, $source, $amount, $note, $userId);
                $stmt->execute();
                $stmt->close();

                $corrected++;
            }

            $completed = 'Completed';
            $stmt = $conn->prepare("UPDATE stock_audits SET status = ?, completed_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $completed, $auditId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

        } catch (Exception $ex) {
            $conn->rollback();
            json_error('Could not complete the audit. Please try again.');
        }

        log_activity('Stock audit completed', $audit['code'] . " - $corrected product(s) corrected");
        add_notification('info', 'Stock Audit Completed',
            'Audit ' . $audit['code'] . ' is finished. ' . $corrected . ' product(s) were corrected.');

        // Any product now below its threshold should alert.
        foreach ($counted as $line) {
            if ($line['product_id']) {
                check_low_stock($line['product_id']);
            }
        }

        json_ok(['corrected' => $corrected], 'Audit completed. ' . $corrected . ' product(s) corrected.');
        break;

    // ---- Cancel ---------------------------------------------
    case 'cancel':
        require_method('POST');
        api_require_manager();

        $auditId = (int)($input['audit_id'] ?? 0);

        $stmt = $conn->prepare("SELECT code, status FROM stock_audits WHERE id = ?");
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }
        if ($audit['status'] !== 'In Progress') {
            json_error('Only an audit in progress can be cancelled.');
        }

        $cancelled = 'Cancelled';
        $stmt = $conn->prepare("UPDATE stock_audits SET status = ?, completed_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $cancelled, $auditId);
        $stmt->execute();
        $stmt->close();

        log_activity('Stock audit cancelled', $audit['code']);

        json_ok(null, 'Audit cancelled. No stock was changed.');
        break;

    // ---- Delete ---------------------------------------------
    case 'delete':
        require_method('POST');
        api_require_manager();

        $auditId = (int)($input['audit_id'] ?? 0);

        $stmt = $conn->prepare("SELECT code, status FROM stock_audits WHERE id = ?");
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }
        if ($audit['status'] === 'Completed') {
            json_error('A completed audit is a permanent record and cannot be deleted.');
        }

        $stmt = $conn->prepare("DELETE FROM stock_audits WHERE id = ?");
        $stmt->bind_param("i", $auditId);
        $stmt->execute();
        $stmt->close();

        log_activity('Stock audit deleted', $audit['code']);

        json_ok(null, 'Audit deleted.');
        break;

    default:
        json_error('Unknown action.');
}
