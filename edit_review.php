<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'config.php';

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

$csrf = $_POST['csrf_token'] ?? '';
if (empty($csrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    http_response_code(403);
    echo json_encode(['error' => 'invalid_csrf']);
    exit();
}

$id          = intval($_POST['id'] ?? 0);
$title       = trim((string)($_POST['title']   ?? ''));
$description = trim((string)($_POST['content'] ?? $_POST['description'] ?? ''));
$ratingRaw   = $_POST['rating'] ?? null;

if ($id <= 0 || $title === '' || $description === '' || $ratingRaw === null) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_input']);
    exit();
}

$rating = (float)$ratingRaw;
if (!is_finite($rating) || $rating < 0 || $rating > 10) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_rating']);
    exit();
}

if (strlen($title) > 255 || strlen($description) > 10000) {
    http_response_code(400);
    echo json_encode(['error' => 'input_too_long']);
    exit();
}

// Status: checkbox "is_published" checked = published
$status = isset($_POST['is_published']) ? 'published' : 'draft';

// Genres (TEXT[] in DB)
$genres = [];
if (isset($_POST['genres']) && is_array($_POST['genres'])) {
    $genres = array_values(array_filter(array_map('trim', $_POST['genres']), fn($g) => $g !== ''));
}
$genresQuoted = array_map(function ($g) {
    $g = str_replace('\\', '\\\\', $g);
    $g = str_replace('"', '\\"', $g);
    return '"' . $g . '"';
}, $genres);
$genresPg = '{' . implode(',', $genresQuoted) . '}';

// Optional image upload
$imagePath = null;
if (!empty($_FILES['image']) && isset($_FILES['image']['tmp_name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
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

// Update query
if ($imagePath !== null) {
    $sql = 'UPDATE reviews
            SET title=$1, rating=$2, genres=$3::TEXT[], description=$4,
                image_path=$5, status=$6, updated_at=now()
            WHERE id=$7';
    $params = [$title, $rating, $genresPg, $description, $imagePath, $status, $id];
} else {
    $sql = 'UPDATE reviews
            SET title=$1, rating=$2, genres=$3::TEXT[], description=$4,
                status=$5, updated_at=now()
            WHERE id=$6';
    $params = [$title, $rating, $genresPg, $description, $status, $id];
}

$res = pg_query_params($conn, $sql, $params);
if ($res === false) {
    http_response_code(500);
    echo json_encode(['error' => 'db_error', 'detail' => pg_last_error($conn)]);
    exit();
}

echo json_encode(['success' => true]);
exit();
?>
