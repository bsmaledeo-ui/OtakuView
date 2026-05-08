<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'config.php';

if (empty($_SESSION['email']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit();
}

$sql = "SELECT
            r.id,
            r.title,
            r.description                   AS content,
            r.rating,
            (r.status = 'published')        AS is_published,
            r.genres,
            r.image_path                    AS image,
            r.status,
            r.created_at,
            r.updated_at,
            u.id                            AS user_id,
            u.name                          AS author_name
        FROM reviews r
        LEFT JOIN users u ON r.user_id = u.id
        ORDER BY r.created_at DESC";

$res = pg_query($conn, $sql);
$out = [];

if ($res) {
    while ($row = pg_fetch_assoc($res)) {
        // PostgreSQL returns booleans as 't'/'f' strings — convert to real bool
        $row['is_published'] = ($row['is_published'] === 't' || $row['is_published'] === true);

        // Parse PostgreSQL TEXT[] genres into a PHP/JSON array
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

        $out[] = $row;
    }
}

echo json_encode($out);
exit();
?>
