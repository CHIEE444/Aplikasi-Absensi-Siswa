<?php
define('DEBUG_MODE', false);

define('DB_HOST', 'localhost');
define('DB_NAME', 'absensi_sekolah');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        $options
    );

    $conn->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());

    die("
        <div style='font-family: Arial; padding: 50px; text-align: center;'>
            <h2>Terjadi Kesalahan Koneksi Database</h2>
            <p>Mohon hubungi administrator sistem.</p>
            <hr style='width: 200px; margin: 20px auto;'>
            <small style='color: #999;'>Error Code: DB_CONNECTION_FAILED</small>
        </div>
    ");
}

function debugQuery($stmt)
{
    if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
        ob_start();
        $stmt->debugDumpParams();
        $debug = ob_get_clean();
        error_log("SQL Debug: " . $debug);
    }
}
