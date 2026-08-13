<?php
/**
 * StockSync API - Users
 *
 * Admin only. Password hashes are never sent to the browser.
 * An admin cannot delete or demote their own account, which stops
 * the system being locked out by accident.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List users ----------------------------------------
    case 'list':
        api_require_admin();

        $search = trim($input['search'] ?? '');

        $sql    = "SELECT id, name, email, role, status, company_name, phone, profile_pic, created_at FROM users WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR email LIKE ? OR role LIKE ?)";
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

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();

        json_ok($users);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_admin();

        $name     = trim($input['name'] ?? '');
        $email    = trim($input['email'] ?? '');
        $role     = trim($input['role'] ?? 'user');
        $password = $input['password'] ?? '';

        if ($name === '') {
            json_error('Full name is required.');
        }
        $emailProblem = check_email_allowed($email);
        if ($emailProblem !== '') {
            json_error($emailProblem);
        }
        if (!in_array($role, ['admin', 'user'], true)) {
            json_error('Role must be admin or user.');
        }
        if (strlen($password) < 8) {
            json_error('Password must be at least 8 characters long.');
        }

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            json_error('That email is already registered.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hash, $role);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_activity('User added', "$email ($role)");

        json_ok(['id' => $newId], 'User added successfully.');
        break;

    // ---- Update --------------------------------------------
    case 'update':
        require_method('POST');
        api_require_admin();

        $id       = (int)($input['id'] ?? 0);
        $name     = trim($input['name'] ?? '');
        $email    = trim($input['email'] ?? '');
        $role     = trim($input['role'] ?? 'user');
        $status   = trim($input['status'] ?? 'Active');
        $password = $input['password'] ?? '';

        if ($id <= 0) {
            json_error('Invalid user.');
        }
        if ($name === '') {
            json_error('Full name is required.');
        }
        $emailProblem = check_email_allowed($email);
        if ($emailProblem !== '') {
            json_error($emailProblem);
        }
        if (!in_array($role, ['admin', 'user'], true)) {
            json_error('Role must be admin or user.');
        }

        // An admin must not remove their own admin rights.
        if ($id === (int)$_SESSION['user_id'] && $role !== 'admin') {
            json_error('You cannot remove your own admin access.');
        }

        // The email has to stay unique across everyone else.
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($taken) {
            json_error('That email belongs to another user.');
        }

        if ($password !== '') {
            if (strlen($password) < 8) {
                json_error('Password must be at least 8 characters long.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ?, password = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $name, $email, $role, $status, $hash, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $name, $email, $role, $status, $id);
        }

        $stmt->execute();
        $stmt->close();

        log_activity('User updated', $email);

        json_ok(null, 'User updated successfully.');
        break;

    // ---- Delete --------------------------------------------
    case 'delete':
        require_method('POST');
        api_require_admin();

        $id = (int)($input['id'] ?? 0);

        // Never let an admin delete themselves.
        if ($id === (int)$_SESSION['user_id']) {
            json_error('You cannot delete your own account.');
        }

        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            json_error('User not found.', 404);
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        log_activity('User deleted', $user['email']);

        json_ok(null, 'User deleted successfully.');
        break;

    default:
        json_error('Unknown action.');
}
