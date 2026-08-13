<?php
/**
 * StockSync - Authentication & Session Handling
 *
 * Every protected page and every API endpoint includes this file.
 * It starts the session and gives the page a few simple guards:
 *
 *     require_login();    // any signed-in user
 *     require_admin();    // admin accounts only
 *     current_user();     // array of the signed-in user, or null
 *
 * Permissions are checked here on the server, not in JavaScript,
 * so hiding a button in the UI is never the only protection.
 */

require_once __DIR__ . '/db.php';

// Harden the session cookie a little before starting the session.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // JavaScript cannot read the cookie
        'samesite' => 'Lax'   // not sent on cross-site requests
    ]);
    session_start();
}

/**
 * Returns the signed-in user as an associative array, or null.
 */
function current_user() {
    global $conn;

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $cached = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $cached;
}

/**
 * True when somebody is signed in.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * The three roles from the proposal, and what each one may do.
 *
 *   admin    - everything, plus managing user accounts and settings
 *   manager  - Store Manager: products, categories, suppliers,
 *              stock audits, restock orders, reports
 *   staff    - Floor Staff: view products, update product records,
 *              receive incoming stock, see low-stock alerts
 */
function user_role() {
    $user = current_user();
    return $user ? $user['role'] : '';
}

/**
 * True when the signed-in user is an administrator.
 */
function is_admin() {
    return user_role() === 'admin';
}

/**
 * True for a Store Manager. Admins count as managers too, because
 * an admin is allowed to do everything a manager can.
 */
function is_manager() {
    $role = user_role();
    return $role === 'manager' || $role === 'admin';
}

/**
 * True for Floor Staff. Managers and admins also pass, since they
 * can do anything a staff member can.
 */
function is_staff() {
    $role = user_role();
    return $role === 'staff' || $role === 'manager' || $role === 'admin';
}

/**
 * A friendly label for the role, used in the interface.
 */
function role_label($role = null) {
    $role = $role ?? user_role();

    switch ($role) {
        case 'admin':   return 'Administrator';
        case 'manager': return 'Store Manager';
        case 'staff':   return 'Floor Staff';
        default:        return 'Unknown';
    }
}

/**
 * Signs a user in - stores the id and a few display details.
 */
function login_user($user) {
    session_regenerate_id(true);   // prevents session fixation

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Signs the current user out completely.
 */
function logout_user() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * Blocks the page unless somebody is signed in.
 * $loginPage lets the admin side and the user side send people
 * back to their own login screen.
 */
function require_login($loginPage = 'userlogin.php') {
    if (!is_logged_in()) {
        header("Location: $loginPage");
        exit();
    }
}

/**
 * Blocks the page unless the signed-in user is an administrator.
 * Used by the pages only an admin may open, such as user accounts.
 */
function require_admin($loginPage = 'admin-login.php') {
    if (!is_logged_in()) {
        header("Location: $loginPage");
        exit();
    }

    if (!is_admin()) {
        // Signed in but not an admin - send them to the staff portal.
        header("Location: ../staff side/dashboard.php");
        exit();
    }
}

/**
 * Blocks the page unless the signed-in user is a Store Manager
 * (or an admin). This guards most of the management screens:
 * products, categories, suppliers, audits, restock orders, reports.
 */
function require_manager($loginPage = 'admin-login.php') {
    if (!is_logged_in()) {
        header("Location: $loginPage");
        exit();
    }

    if (!is_manager()) {
        // Floor Staff belong in the staff portal.
        header("Location: ../staff side/dashboard.php");
        exit();
    }
}
