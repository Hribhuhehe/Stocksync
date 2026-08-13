<?php
/**
 * StockSync API - Categories
 *
 * Actions: list, create, update, delete
 * The product count for each category is worked out live from the
 * products table, so it is always accurate.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List categories -----------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');

        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM products p WHERE p.category = c.name) AS products
                FROM categories c
                WHERE 1";

        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (c.name LIKE ? OR c.description LIKE ? OR c.code LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
            $types  = "sss";
        }

        $sql .= " ORDER BY c.id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        $stmt->close();

        json_ok($categories);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $name        = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $status      = trim($input['status'] ?? 'Active');

        if ($name === '') {
            json_error('Category name is required.');
        }

        // Category names must stay unique.
        $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            json_error('A category with that name already exists.');
        }

        $code = next_code('categories', 'CAT');

        $stmt = $conn->prepare("INSERT INTO categories (code, name, description, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $code, $name, $description, $status);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_activity('Category added', "$code - $name");

        json_ok(['id' => $newId, 'code' => $code], 'Category added successfully.');
        break;

    // ---- Update --------------------------------------------
    case 'update':
        require_method('POST');
        api_require_manager();

        $id          = (int)($input['id'] ?? 0);
        $name        = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $status      = trim($input['status'] ?? 'Active');

        if ($id <= 0) {
            json_error('Invalid category.');
        }
        if ($name === '') {
            json_error('Category name is required.');
        }

        // Keep products pointing at the right category if it was renamed.
        $stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$old) {
            json_error('Category not found.', 404);
        }

        $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $description, $status, $id);
        $stmt->execute();
        $stmt->close();

        if ($old['name'] !== $name) {
            $stmt = $conn->prepare("UPDATE products SET category = ? WHERE category = ?");
            $stmt->bind_param("ss", $name, $old['name']);
            $stmt->execute();
            $stmt->close();
        }

        log_activity('Category updated', $name);

        json_ok(null, 'Category updated successfully.');
        break;

    // ---- Delete --------------------------------------------
    case 'delete':
        require_method('POST');
        api_require_manager();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $category = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$category) {
            json_error('Category not found.', 404);
        }

        // Refuse to delete a category that still has products in it.
        $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM products WHERE category = ?");
        $stmt->bind_param("s", $category['name']);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        if ($count > 0) {
            json_error("Cannot delete - $count product(s) still use this category.");
        }

        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Category deleted', $category['name']);

        json_ok(null, 'Category deleted successfully.');
        break;

    default:
        json_error('Unknown action.');
}
