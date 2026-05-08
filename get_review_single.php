<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'config.php';

if (empty($_SESSION['email']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_id']);
    exit();
}

// KEY FIX: use correct column names — description, image_path, status
// Alias them to what the JS edit modal expects: content, image, is_published
$res = pg_query_params(
    $conn,
    "SELECT
         id,
         title,
         description                AS content,
         rating,
         (status = 'published')     AS is_published,
         genres,
         image_path                 AS image,
         created_at,
         updated_at
     FROM reviews
     WHERE id = \$1",
    [$id]
);

if (!$res) {
    http_response_code(500);
    echo json_encode(['error' => 'db_error', 'detail' => pg_last_error($conn)]);
    exit();
}

$row = pg_fetch_assoc($res);
if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit();
}

// Normalise boolean
$row['is_published'] = ($row['is_published'] === 't' || $row['is_published'] === true);

// Parse PostgreSQL TEXT[] genres into array
$raw = trim($row['genres'] ?? '', '{}');
if ($raw === '') {
    $row['genres'] = [];
} else {
    preg_match_all('/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|([^,]+)/', $raw, $matches);
    $genres = [];
    foreach ($matches[0] as $m) {
        $g = trim(trim($m), '"');
        $g = str_replace('\\"', '"', $g);
        if ($g !== '') $genres[] = $g;
    }
    $row['genres'] = $genres;
}

echo json_encode($row);
exit();
?>
