<?php
session_start();
require_once 'config.php';

$isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
          || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false
              && !empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'admin_page') !== false);
$viaFetch = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit();
}

$email = $_SESSION['email'] ?? null;
if (!$email) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit();
}

// ADMIN
$role = strtolower($_SESSION['role'] ?? 'user');
if ($role !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden', 'message' => 'Only administrators can post reviews.']);
    exit();
}

// CSRF check
$csrf = $_POST['csrf_token'] ?? '';
if (empty($csrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['error' => 'invalid_csrf']);
    exit();
}

$title     = trim((string)($_POST['title']   ?? ''));
$content   = trim((string)($_POST['content'] ?? $_POST['description'] ?? ''));
$ratingRaw = $_POST['rating'] ?? null;

if ($title === '' || $content === '' || $ratingRaw === null) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_input', 'message' => 'Title, review, and rating are required.']);
    exit();
}

$rating = (float)$ratingRaw;
if (!is_finite($rating) || $rating < 0 || $rating > 10) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_rating', 'message' => 'Rating must be between 0 and 10.']);
    exit();
}

if (strlen($title) > 255 || strlen($content) > 10000) {
    http_response_code(400);
    echo json_encode(['error' => 'input_too_long']);
    exit();
}

// Status
$status = 'draft';
if (isset($_POST['status'])) {
    $s      = strtolower((string)$_POST['status']);
    $status = ($s === 'published') ? 'published' : 'draft';
}

// Genres
$genres = [];
if (isset($_POST['genres']) && is_array($_POST['genres'])) {
    $genres = array_values(array_filter(array_map('trim', $_POST['genres']), fn($g) => $g !== ''));
}
$genresQuoted = array_map(function ($g) {
    $g = str_replace('\\', '\\\\', $g);
    $g = str_replace('"',  '\\"',  $g);
    return '"' . $g . '"';
}, $genres);
$genresPg = '{' . implode(',', $genresQuoted) . '}';

// Image
$imagePath = null;
if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $img = $_FILES['image'];
    if ($img['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'image_upload_error']);
        exit();
    }
    $tmp  = $img['tmp_name'];
    $info = @getimagesize($tmp);
    if (!$info) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid_image']);
        exit();
    }
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (!isset($allowed[$info[2]])) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid_image_type']);
        exit();
    }
    $ext       = $allowed[$info[2]];
    $targetDir = __DIR__ . DIRECTORY_SEPARATOR . 'poster';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $filename  = uniqid('rimg_', true) . '.' . $ext;
    $dest      = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmp, $dest)) {
        http_response_code(500);
        echo json_encode(['error' => 'upload_failed']);
        exit();
    }
    $imagePath = 'poster/' . $filename;
}

// Get admin ID
$userRow = pg_fetch_assoc(pg_query_params($conn, 'SELECT id FROM users WHERE email = $1', [$email]));
$userId  = $userRow ? $userRow['id'] : null;

$sql    = 'INSERT INTO reviews (user_id, title, rating, genres, description, image_path, status, created_at)
           VALUES ($1, $2, $3, $4::TEXT[], $5, $6, $7, now())
           RETURNING id';
$params = [$userId, $title, $rating, $genresPg, $content, $imagePath, $status];
$result = pg_query_params($conn, $sql, $params);

if ($result === false) {
    http_response_code(500);
    echo json_encode(['error' => 'db_error', 'detail' => pg_last_error($conn)]);
    exit();
}

$newRow = pg_fetch_assoc($result);
$newId  = $newRow['id'] ?? null;

echo json_encode(['success' => true, 'id' => $newId, 'redirect' => 'admin_page.php']);
exit();
?>