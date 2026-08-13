<?php
/**
 * StockSync API - Suppliers
 *
 * Actions: list, get, create, update, delete
 * Suppliers carry an address, which the supplier page uses for the
 * location/map lookup.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List suppliers ------------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');

        $sql    = "SELECT * FROM suppliers WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR contact_person LIKE ? OR email LIKE ? OR phone LIKE ? OR code LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $like];
            $types  = "sssss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $suppliers = [];
        while ($row = $result->fetch_assoc()) {
            $suppliers[] = $row;
        }
        $stmt->close();

        json_ok($suppliers);
        break;

    // ---- Single supplier -----------------------------------
    case 'get':
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $supplier = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$supplier) {
            json_error('Supplier not found.', 404);
        }

        json_ok($supplier);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $name    = trim($input['name'] ?? '');
        $contact = trim($input['contact_person'] ?? '');
        $email   = trim($input['email'] ?? '');
        $phone   = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $status  = trim($input['status'] ?? 'active');

        if ($name === '') {
            json_error('Supplier name is required.');
        }
        if ($contact === '') {
            json_error('Contact person is required.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Enter a valid email.');
        }
        if ($phone === '') {
            json_error('Phone number is required.');
        }

        $code = next_code('suppliers', 'SUP');

        $stmt = $conn->prepare(
            "INSERT INTO suppliers (code, name, contact_person, email, phone, address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssss", $code, $name, $contact, $email, $phone, $address, $status);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_activity('Supplier added', "$code - $name");

        json_ok(['id' => $newId, 'code' => $code], 'Supplier added successfully.');
        break;

    // ---- Update --------------------------------------------
    case 'update':
        require_method('POST');
        api_require_manager();

        $id      = (int)($input['id'] ?? 0);
        $name    = trim($input['name'] ?? '');
        $contact = trim($input['contact_person'] ?? '');
        $email   = trim($input['email'] ?? '');
        $phone   = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $status  = trim($input['status'] ?? 'active');

        if ($id <= 0) {
            json_error('Invalid supplier.');
        }
        if ($name === '') {
            json_error('Supplier name is required.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Enter a valid email.');
        }

        $stmt = $conn->prepare(
            "UPDATE suppliers
             SET name = ?, contact_person = ?, email = ?, phone = ?, address = ?, status = ?
             WHERE id = ?"
        );
        $stmt->bind_param("ssssssi", $name, $contact, $email, $phone, $address, $status, $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Supplier updated', $name);

        json_ok(null, 'Supplier updated successfully.');
        break;

    // ---- Delete --------------------------------------------
    case 'delete':
        require_method('POST');
        api_require_manager();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT code, name FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $supplier = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$supplier) {
            json_error('Supplier not found.', 404);
        }

        $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Supplier deleted', $supplier['code'] . ' - ' . $supplier['name']);

        json_ok(null, 'Supplier deleted successfully.');
        break;

    default:
        json_error('Unknown action.');
}
