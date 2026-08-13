<?php
/**
 * StockSync - API Bootstrap
 *
 * Every file in this folder starts with:
 *     require_once '_init.php';
 *
 * It sets up the JSON response, the database connection, the session,
 * and the guards used to protect endpoints.
 *
 * All endpoints answer in the same shape so the JavaScript on the
 * pages can always read the result the same way:
 *
 *     { "success": true,  "data": ... }
 *     { "success": false, "message": "..." }
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Sends a successful response and stops.
 */
function json_ok($data = null, $message = '') {
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data'    => $data
    ]);
    exit();
}

/**
 * Sends an error response and stops.
 */
function json_error($message, $status = 400) {
    http_response_code($status);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit();
}

/**
 * Reads the request body. Accepts both a JSON body and a normal
 * form post, so the pages can use whichever is simpler.
 */
function request_input() {
    $raw = file_get_contents('php://input');

    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_merge($_GET, $decoded);
        }
    }

    return array_merge($_GET, $_POST);
}

/**
 * Blocks the endpoint unless somebody is signed in.
 */
function api_require_login() {
    if (!is_logged_in()) {
        json_error('You must be signed in to do that.', 401);
    }
}

/**
 * Blocks the endpoint unless the signed-in user is an admin.
 * Reserved for the things only an administrator may do, such as
 * managing user accounts and company settings.
 */
function api_require_admin() {
    api_require_login();

    if (!is_admin()) {
        json_error('You do not have permission to perform this action.', 403);
    }
}

/**
 * Blocks the endpoint unless the signed-in user is a Store Manager
 * (admins pass too). This guards the management operations from the
 * proposal: products, categories, suppliers, audits, restock orders
 * and reports.
 */
function api_require_manager() {
    api_require_login();

    if (!is_manager()) {
        json_error('Only a Store Manager can perform this action.', 403);
    }
}

/**
 * Makes sure the request used the expected HTTP method.
 */
function require_method($method) {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        json_error('Invalid request method.', 405);
    }
}

// Any uncaught database error becomes a clean JSON error instead of
// an HTML fatal error that JavaScript cannot read.
set_exception_handler(function ($e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
});
