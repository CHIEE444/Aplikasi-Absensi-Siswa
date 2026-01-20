<?php
require_once '../Connect/config.php';
session_start();

date_default_timezone_set('Asia/Jakarta');
$tanggal = date('Y-m-d');
$waktu_masuk = date('H:i:s');

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$kelas = $_SESSION['kelas'];
$status = $_POST['status'];

if ($status === 'hadir') {
    $sql = "INSERT INTO absensi (user_id, nama, kelas, tanggal, waktu_masuk, status)
            VALUES (:user_id, :nama, :kelas, :tanggal, :waktu_masuk, :status)";
} elseif ($status === 'izin') {
    $sql = "INSERT INTO izin (nama_siswa, kelas_siswa, jenis_izin, tanggal_izin, status_izin)
            VALUES (:nama, :kelas, 'Izin', :tanggal, 'Pending')";
} elseif ($status === 'sakit') {
    $sql = "INSERT INTO izin (nama_siswa, kelas_siswa, jenis_izin, tanggal_izin, status_izin)
            VALUES (:nama, :kelas, 'Sakit', :tanggal, 'Pending')";
} else {
    die("Status tidak valid!");
}

$stmt = $conn->prepare($sql);
$stmt->bindParam(':nama', $nama);
$stmt->bindParam(':kelas', $kelas);
$stmt->bindParam(':tanggal', $tanggal);

if ($status === 'hadir') {
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':waktu_masuk', $waktu_masuk);
    $stmt->bindParam(':status', $status);
}

$stmt->execute();

$sql_backup = "INSERT INTO daftar_hadir_kelas (user_id, nama, kelas, tanggal, status)
               VALUES (:user_id, :nama, :kelas, :tanggal, :status)";
$stmt_backup = $conn->prepare($sql_backup);
$stmt_backup->execute([
    ':user_id' => $user_id,
    ':nama' => $nama,
    ':kelas' => $kelas,
    ':tanggal' => $tanggal,
    ':status' => ucfirst($status) 
]);

header("Location: absensi_berhasil.php");
exit();
