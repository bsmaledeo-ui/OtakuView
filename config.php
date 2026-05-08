<?php

$host     = 'localhost';
$port     = '5432';
$database = 'otakuview_db';
$user     = 'postgres';
$password = 'root';

$conn = pg_connect("host={$host} port={$port} dbname={$database} user={$user} password={$password}");

if (!$conn) {
    die(json_encode(['error' => 'Database connection failed: ' . pg_last_error()]));
}
?>