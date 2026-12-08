<?php
// ====== PENGATURAN ======
$host = 'localhost';
$db   = 'tahfidz';
$user = 'root';
$pass = '';

// Nama folder proyek di htdocs. Kalau folder kamu bukan "tahfidz", ganti di sini.
define('BASE_URL', '/tahfidz/');
date_default_timezone_set('Asia/Jakarta');
// ========================

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah menyala dan database 'tahfidz' sudah dibuat.");
}
