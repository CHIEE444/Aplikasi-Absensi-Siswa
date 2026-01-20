<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$start_db = microtime(true);

$host = "localhost";
$username = "root";
$password = "";
$database = "absensi_sekolah";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $end_db = microtime(true);
    $duration = round($end_db - $start_db, 4);

    error_log("Koneksi ke DB butuh waktu: {$duration} detik");
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
