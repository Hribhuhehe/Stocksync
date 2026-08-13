<?php
/**
 * StockSync API - Products
 *
 * Actions:
 *   list    (GET)   - all products, with optional search + status filter
 *   get     (GET)   - a single product by id
 *   create  (POST)  - admin only
 *   update  (POST)  - admin only
 *   delete  (POST)  - admin only
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List products -------------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');
        $status = trim($input['status'] ?? 'all');

        $sql    = "SELECT * FROM products WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR code LIKE ? OR category LIKE ? OR supplier LIKE ?)";
            $like = '%' . $search . '%';
            $params = array_merge($params, [$like, $like, $like, $like]);
            $types .= "ssss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $state = stock_status((int)$row['stock'], (int)$row['reorder_level']);
            $row['status_label'] = $state['label'];
            $row['status_class'] = $state['cls'];
            // Pages live one folder deep, so the stored path needs ../ in front.
            $row['image_url'] = !empty($row['image']) ? '../' . $row['image'] : '';

            // Status filter is applied after the label is worked out.
            if ($status !== 'all' && $status !== '' && $state['cls'] !== $status) {
                continue;
            }

            $products[] = $row;
        }
        $stmt->close();

        json_ok($products);
        break;

    // ---- Single product ------------------------------------
    case 'get':
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            json_error('Product not found.', 404);
        }

        $state = stock_status((int)$product['stock'], (int)$product['reorder_level']);
        $product['status_label'] = $state['label'];
        $product['status_class'] = $state['cls'];
        $product['image_url']    = !empty($product['image']) ? '../' . $product['image'] : '';

        json_ok($product);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $name         = trim($input['name'] ?? '');
        $description  = trim($input['description'] ?? '');
        $category     = trim($input['category'] ?? '');
        $supplier     = trim($input['supplier'] ?? '');
        $price        = (float)($input['price'] ?? 0);
        $stock        = (int)($input['stock'] ?? 0);
        $reorderLevel = (int)($input['reorder_level'] ?? 10);
        $warehouse    = trim($input['warehouse'] ?? 'Warehouse A');

        if ($name === '') {
            json_error('Product name is required.');
        }
        if ($price < 0) {
            json_error('Enter a valid price.');
        }
        if ($stock < 0) {
            json_error('Enter a valid stock quantity.');
        }

        // The product code is generated here so it is always unique.
        $code   = next_code('products', 'P');
        $status = 'Active';

        $stmt = $conn->prepare(
            "INSERT INTO products (code, name, description, category, supplier, stock, reorder_level, warehouse, price, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssiisds", $code, $name, $description, $category, $supplier, $stock, $reorderLevel, $warehouse, $price, $status);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_activity('Product added', "$code - $name");
        check_low_stock($newId);

        json_ok(['id' => $newId, 'code' => $code], 'Product added successfully.');
        break;

    // ---- Update --------------------------------------------
    case 'update':
        require_method('POST');
        api_require_manager();

        $id           = (int)($input['id'] ?? 0);
        $name         = trim($input['name'] ?? '');
        $description  = trim($input['description'] ?? '');
        $category     = trim($input['category'] ?? '');
        $supplier     = trim($input['supplier'] ?? '');
        $price        = (float)($input['price'] ?? 0);
        $stock        = (int)($input['stock'] ?? 0);
        $reorderLevel = (int)($input['reorder_level'] ?? 10);
        $warehouse    = trim($input['warehouse'] ?? 'Warehouse A');

        if ($id <= 0) {
            json_error('Invalid product.');
        }
        if ($name === '') {
            json_error('Product name is required.');
        }

        $stmt = $conn->prepare(
            "UPDATE products
             SET name = ?, description = ?, category = ?, supplier = ?, stock = ?, reorder_level = ?, warehouse = ?, price = ?
             WHERE id = ?"
        );
        $stmt->bind_param("ssssiisdi", $name, $description, $category, $supplier, $stock, $reorderLevel, $warehouse, $price, $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Product updated', $name);
        check_low_stock($id);

        json_ok(null, 'Product updated successfully.');
        break;

    // ---- Update the operational part of a product record ----
    // This is the Floor Staff "Update Product Record" use case.
    // Price and cost are deliberately not editable here.
    case 'update_record':
        require_method('POST');
        api_require_login();

        $id           = (int)($input['id'] ?? 0);
        $description  = trim($input['description'] ?? '');
        $warehouse    = trim($input['warehouse'] ?? '');
        $reorderLevel = (int)($input['reorder_level'] ?? 0);

        if ($id <= 0) {
            json_error('Invalid product.');
        }
        if ($reorderLevel < 0) {
            json_error('Reorder level cannot be negative.');
        }

        $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            json_error('Product not found.', 404);
        }

        $stmt = $conn->prepare(
            "UPDATE products SET description = ?, warehouse = ?, reorder_level = ? WHERE id = ?"
        );
        $stmt->bind_param("ssii", $description, $warehouse, $reorderLevel, $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Product record updated', $product['name']);
        check_low_stock($id);

        json_ok(null, 'Product record updated.');
        break;

    // ---- Delete --------------------------------------------
    case 'delete':
        require_method('POST');
        api_require_manager();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT code, name, image FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            json_error('Product not found.', 404);
        }

        // Remove the picture file too, so uploads do not pile up.
        if (!empty($product['image'])) {
            $imageFile = __DIR__ . '/../' . $product['image'];
            if (is_file($imageFile)) {
                unlink($imageFile);
            }
        }

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        log_activity('Product deleted', $product['code'] . ' - ' . $product['name']);

        json_ok(null, 'Product deleted successfully.');
        break;

    default:
        json_error('Unknown action.');
}
