<?php
// Kalau project ditaruh di subfolder (mis. hosting), isi misal '/kost-pintar'
define('BASE_URL', '/kost-pintar');

$host = 'localhost';
$db   = 'kost_pintar';
$user = '';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal.');
}