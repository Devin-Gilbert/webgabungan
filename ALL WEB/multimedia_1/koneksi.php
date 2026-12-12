<?php
$host = 'localhost';
$dbname = 'multimedia_2';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Buat database otomatis jika belum ada
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");

} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>