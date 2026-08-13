<?php
/**
 * StockSync API - Notifications
 *
 * A notification with user_id NULL is a system message everybody
 * sees. A notification with a user_id belongs to that person only.
 *
 * Actions: list, unread_count, mark_read, mark_all_read, delete, clear
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';
$userId = $_SESSION['user_id'] ?? 0;

switch ($action) {

    // ---- List notifications --------------------------------
    case 'list':
        api_require_login();

        $stmt = $conn->prepare(
            "SELECT * FROM notifications
             WHERE user_id IS NULL OR user_id = ?
             ORDER BY id DESC
             LIMIT 50"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $row['is_read']    = (int)$row['is_read'];
            $row['time_label'] = time_ago($row['created_at']);
            $items[] = $row;
        }
        $stmt->close();

        json_ok($items);
        break;

    // ---- Unread badge count --------------------------------
    case 'unread_count':
        api_require_login();

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS c FROM notifications
             WHERE (user_id IS NULL OR user_id = ?) AND is_read = 0"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        json_ok(['count' => (int)$count]);
        break;

    // ---- Mark one as read ----------------------------------
    case 'mark_read':
        require_method('POST');
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE id = ? AND (user_id IS NULL OR user_id = ?)"
        );
        $stmt->bind_param("ii", $id, $userId);
        $stmt->execute();
        $stmt->close();

        json_ok(null, 'Notification marked as read.');
        break;

    // ---- Mark everything as read ---------------------------
    case 'mark_all_read':
        require_method('POST');
        api_require_login();

        $stmt = $conn->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE user_id IS NULL OR user_id = ?"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();

        json_ok(null, 'All notifications marked as read.');
        break;

    // ---- Delete one ----------------------------------------
    case 'delete':
        require_method('POST');
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        // Users may only remove their own notifications; an admin
        // may also clear system-wide ones.
        if (is_admin()) {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ?");
            $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $id, $userId);
        }

        $stmt->execute();
        $stmt->close();

        json_ok(null, 'Notification removed.');
        break;

    // ---- Clear the list ------------------------------------
    case 'clear':
        require_method('POST');
        api_require_login();

        if (is_admin()) {
            $conn->query("DELETE FROM notifications");
        } else {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stmt->close();
        }

        json_ok(null, 'Notifications cleared.');
        break;

    default:
        json_error('Unknown action.');
}

/**
 * Turns a timestamp into "10 minutes ago" style text,
 * matching the labels the notification pages already showed.
 */
function time_ago($timestamp) {
    $diff = time() - strtotime($timestamp);

    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hours ago';
    if ($diff < 172800) return 'Yesterday';

    return date('M d, Y', strtotime($timestamp));
}
