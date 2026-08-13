<?php
/**
 * StockSync API - Settings
 *
 * Company / system settings are global (user_id NULL) and only an
 * admin may change them. Profile and notification preferences are
 * saved per user.
 *
 * Actions: get, save_company, save_system, save_notifications,
 *          save_profile, change_password
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'get';

switch ($action) {

    // ---- Read every setting this user needs ----------------
    case 'get':
        api_require_login();

        $me = current_user();

        json_ok([
            'profile' => [
                'name'         => $me['name'],
                'email'        => $me['email'],
                'phone'        => get_setting('phone', '', $me['id']),
                'role'         => $me['role'],
                'avatar'       => $me['profile_pic'] ?? '',
                'company_name' => get_setting('company_name', '', $me['id'])
            ],
            'company' => [
                'name'    => get_setting('company_name', 'StockSync'),
                'email'   => get_setting('company_email', ''),
                'phone'   => get_setting('company_phone', ''),
                'address' => get_setting('company_address', '')
            ],
            'system' => [
                'currency' => get_setting('currency', 'Rs'),
                'language' => get_setting('language', 'English'),
                'timezone' => get_setting('timezone', 'Asia/Kathmandu')
            ],
            'notifications' => [
                'email'     => get_setting('notif_email', '1', $me['id']) === '1',
                'lowStock'  => get_setting('notif_low_stock', '1', $me['id']) === '1',
                'orders'    => get_setting('notif_orders', '1', $me['id']) === '1',
                'reports'   => get_setting('notif_reports', '1', $me['id']) === '1',
                'suppliers' => get_setting('notif_suppliers', '0', $me['id']) === '1'
            ]
        ]);
        break;

    // ---- Company details (admin only) ----------------------
    case 'save_company':
        require_method('POST');
        api_require_admin();

        set_setting('company_name',    trim($input['name'] ?? ''));
        set_setting('company_email',   trim($input['email'] ?? ''));
        set_setting('company_phone',   trim($input['phone'] ?? ''));
        set_setting('company_address', trim($input['address'] ?? ''));

        log_activity('Settings updated', 'Company details');

        json_ok(null, 'Company settings saved');
        break;

    // ---- System preferences (admin only) -------------------
    case 'save_system':
        require_method('POST');
        api_require_admin();

        set_setting('currency', trim($input['currency'] ?? 'Rs'));
        set_setting('language', trim($input['language'] ?? 'English'));
        set_setting('timezone', trim($input['timezone'] ?? 'Asia/Kathmandu'));

        log_activity('Settings updated', 'System preferences');

        json_ok(null, 'System settings saved');
        break;

    // ---- Notification preferences (per user) ---------------
    case 'save_notifications':
        require_method('POST');
        api_require_login();

        $userId = $_SESSION['user_id'];

        // Checkboxes arrive as true/false or "1"/"0".
        $flag = function ($value) {
            return ($value === true || $value === '1' || $value === 1 || $value === 'true') ? '1' : '0';
        };

        set_setting('notif_email',     $flag($input['email'] ?? '0'),     $userId);
        set_setting('notif_low_stock', $flag($input['lowStock'] ?? '0'),  $userId);
        set_setting('notif_orders',    $flag($input['orders'] ?? '0'),    $userId);
        set_setting('notif_reports',   $flag($input['reports'] ?? '0'),   $userId);
        set_setting('notif_suppliers', $flag($input['suppliers'] ?? '0'), $userId);

        json_ok(null, 'Notification preferences saved');
        break;

    // ---- The signed-in user's own profile ------------------
    case 'save_profile':
        require_method('POST');
        api_require_login();

        $userId = $_SESSION['user_id'];
        $name   = trim($input['name'] ?? '');
        $email  = trim($input['email'] ?? '');
        $phone  = trim($input['phone'] ?? '');

        if ($name === '') {
            json_error('Name is required.');
        }
        $emailProblem = check_email_allowed($email);
        if ($emailProblem !== '') {
            json_error($emailProblem);
        }

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($taken) {
            json_error('That email belongs to another user.');
        }

        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $email, $phone, $userId);
        $stmt->execute();
        $stmt->close();

        set_setting('phone', $phone, $userId);

        // Keep the name shown in the navbar up to date.
        $_SESSION['user_name'] = $name;

        log_activity('Profile updated', $email);

        json_ok(null, 'Profile saved');
        break;

    // ---- Change own password -------------------------------
    case 'change_password':
        require_method('POST');
        api_require_login();

        $userId      = $_SESSION['user_id'];
        $current     = $input['current_password'] ?? '';
        $newPassword = $input['new_password'] ?? '';

        if (strlen($newPassword) < 8) {
            json_error('New password must be at least 8 characters long.');
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($current, $row['password'])) {
            json_error('Your current password is not correct.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $userId);
        $stmt->execute();
        $stmt->close();

        log_activity('Password changed', 'User #' . $userId);

        json_ok(null, 'Password changed successfully');
        break;

    // ---- Reset this user's preferences ---------------------
    case 'reset':
        require_method('POST');
        api_require_login();

        $userId = $_SESSION['user_id'];

        $stmt = $conn->prepare("DELETE FROM settings WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();

        log_activity('Settings reset', 'User #' . $userId);

        json_ok(null, 'Settings reset to default');
        break;

    // ---- Delete own account --------------------------------
    case 'delete_account':
        require_method('POST');
        api_require_login();

        $userId = $_SESSION['user_id'];

        // The last remaining admin must not be able to delete
        // themselves, or nobody could administer the system.
        if (is_admin()) {
            $adminCount = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'admin'")->fetch_assoc()['c'];
            if ((int)$adminCount <= 1) {
                json_error('You are the only administrator - this account cannot be deleted.');
            }
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();

        logout_user();

        json_ok(null, 'Account deleted');
        break;

    default:
        json_error('Unknown action.');
}
