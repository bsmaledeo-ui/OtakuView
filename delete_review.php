<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'config.php';

// Only authenticated admins may delete
if (empty($_SESSION['email']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit();
}

// Parse JSON body sent by the JS fetch call
$body = json_decode(file_get_contents('php://input'), true);

// Validate CSRF token
$csrf = $body['csrf_token'] ?? '';
if (empty($csrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['error' => 'invalid_csrf']);
    exit();
}

// Validate review ID
$id = intval($body['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_id']);
    exit();
}

// Fetch image path before deleting so we can remove the file
$imgRes = pg_query_params($conn, 'SELECT image_path FROM reviews WHERE id = $1', [$id]);
$imgRow = $imgRes ? pg_fetch_assoc($imgRes) : null;

// Delete the review from the database
$res = pg_query_params($conn, 'DELETE FROM reviews WHERE id = $1', [$id]);

if ($res === false) {
    http_response_code(500);
    echo json_encode(['error' => 'db_error', 'detail' => pg_last_error($conn)]);
    exit();
}

// Remove the associated image file if it exists
if ($imgRow && !empty($imgRow['image_path'])) {
    $filePath = __DIR__ . DIRECTORY_SEPARATOR . $imgRow['image_path'];
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

echo json_encode(['success' => true]);
exit();
?>
