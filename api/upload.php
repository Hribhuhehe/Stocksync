<?php
/**
 * StockSync API - File uploads
 *
 * Handles the profile picture upload used by the settings page.
 * Files are checked by their real MIME type, renamed, and stored
 * under /uploads/profiles/ - the original filename is never used.
 */

require_once '_init.php';

require_method('POST');
api_require_login();

// Which kind of upload is this? 'avatar' (any user) or 'product' (admin only)
$kind = $_POST['kind'] ?? 'avatar';

if ($kind === 'product') {
    api_require_admin();
    handle_product_image($conn);
    exit();
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    json_error('No file was uploaded.');
}

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp'
];

$mimeType = mime_content_type($_FILES['avatar']['tmp_name']);

if (!isset($allowed[$mimeType])) {
    json_error('Please choose a JPG, PNG, GIF or WEBP image.');
}

if ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
    json_error('Image must be under 2MB.');
}

$userId    = $_SESSION['user_id'];
$uploadDir = __DIR__ . '/../uploads/profiles/';
$fileName  = 'user_' . $userId . '_' . time() . '.' . $allowed[$mimeType];

if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $fileName)) {
    json_error('Could not save the uploaded file.');
}

$path = '../uploads/profiles/' . $fileName;

// Remove the previous picture so old files do not pile up.
$stmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($old && !empty($old['profile_pic'])) {
    $oldFile = __DIR__ . '/../' . str_replace('../', '', $old['profile_pic']);
    if (is_file($oldFile)) {
        unlink($oldFile);
    }
}

$stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
$stmt->bind_param("si", $path, $userId);
$stmt->execute();
$stmt->close();

log_activity('Profile picture updated', 'User #' . $userId);

json_ok(['path' => $path], 'Photo updated');

/**
 * Saves a product picture and stores its path on the product row.
 * Old pictures are removed so the uploads folder does not fill up.
 */
function handle_product_image($conn) {
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($productId <= 0) {
        json_error('Invalid product.');
    }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        json_error('No image was uploaded.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];

    $mimeType = mime_content_type($_FILES['image']['tmp_name']);

    if (!isset($allowed[$mimeType])) {
        json_error('Please choose a JPG, PNG, GIF or WEBP image.');
    }

    if ($_FILES['image']['size'] > 3 * 1024 * 1024) {
        json_error('Image must be under 3MB.');
    }

    $uploadDir = __DIR__ . '/../uploads/products/';
    $fileName  = 'product_' . $productId . '_' . time() . '.' . $allowed[$mimeType];

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
        json_error('Could not save the uploaded image.');
    }

    // Paths are stored relative to the project root so both the admin
    // side and the user side can build a correct URL from them.
    $path = 'uploads/products/' . $fileName;

    $stmt = $conn->prepare("SELECT image, name FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        unlink($uploadDir . $fileName);
        json_error('Product not found.', 404);
    }

    if (!empty($product['image'])) {
        $oldFile = __DIR__ . '/../' . $product['image'];
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
    $stmt->bind_param("si", $path, $productId);
    $stmt->execute();
    $stmt->close();

    log_activity('Product image updated', $product['name']);

    json_ok(['path' => $path], 'Image uploaded');
}
