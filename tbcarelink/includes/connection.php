<?php
require_once __DIR__ . '/env.php';

$host = (string) envValue('DB_HOST', '127.0.0.1');
$username = (string) envValue('DB_USERNAME', 'root');
$password = (string) envValue('DB_PASSWORD', '');
$database = (string) envValue('DB_DATABASE', 'tbcarelink');
$port = (int) envValue('DB_PORT', 3306);

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
