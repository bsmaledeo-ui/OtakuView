<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$sql = "SELECT
            id,
            title,
            rating,
            created_at,
            description AS content,
            image_path  AS image,
            genres
        FROM reviews
        WHERE status = 'published'
        ORDER BY created_at DESC";

$res = pg_query($conn, $sql);
$out = [];

if ($res) {
    while ($row = pg_fetch_assoc($res)) {
        // Parse genres TEXT[] into array
        if (isset($row['genres']) && $row['genres'] !== null) {
            $raw = trim($row['genres'], '{}');
            if ($raw === '') {
                $row['genres'] = [];
            } else {
                preg_match_all('/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|([^,]+)/', $raw, $matches);
                $genres = [];
                foreach ($matches[0] as $m) {
                    $g = trim($m, '"');
                    $g = str_replace('\\"', '"', $g);
                    if ($g !== '') $genres[] = $g;
                }
                $row['genres'] = $genres;
            }
        } else {
            $row['genres'] = [];
        }
        $out[] = $row;
    }
}

echo json_encode($out);
exit();
?>
