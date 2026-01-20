<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../Connect/config.php';

$nama                  = 'Siswa';
$kelas                 = '-';
$tanggal_absen_lengkap = date('l, d F Y');
$waktu_absen           = date('H:i') . ' WIB';
$lokasi                = 'Lokasi tidak terdeteksi';
$koordinat             = '';
$motivasi_terpilih     = 'Selamat datang di hari yang baru, semangat!';

// --- Ambil data dari database (opsional, atau dari session) ---
if (isset($_SESSION['user_id'])) {
  $user_id = $_SESSION['user_id'];

  try {
    $stmt = $conn->prepare("SELECT nama, kelas FROM login WHERE user_id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $nama = $row['nama'];
      $kelas = $row['kelas'] ?? '-';
    }
  } catch (PDOException $e) {
    // kalau gagal ambil data, biarin aja tampil default
  }
}

// --- Cek data absen terakhir (buat tampilan lokasi & jam) ---
try {
  $stmtLast = $conn->prepare("
    SELECT waktu_masuk, alamat, latitude, longitude, tanggal 
    FROM absensi 
    WHERE user_id = :id 
    ORDER BY id DESC LIMIT 1
  ");
  $stmtLast->execute([':id' => $_SESSION['user_id'] ?? 0]);
  if ($absen = $stmtLast->fetch(PDO::FETCH_ASSOC)) {
    $tanggal_absen_lengkap = date('l, d F Y', strtotime($absen['tanggal']));
    $waktu_absen = date('H:i', strtotime($absen['waktu_masuk'])) . ' WIB';
    $lokasi = $absen['alamat'] ?: 'Lokasi tidak terdeteksi';
    $koordinat = ($absen['latitude'] && $absen['longitude'])
      ? 'Koordinat: ' . number_format($absen['latitude'], 6) . ', ' . number_format($absen['longitude'], 6)
      : '';
  }
} catch (PDOException $e) {
  // kalau error, lanjut aja
}

// --- Motivasi random ---
$motivasi = [
  "Hebat! Kamu sudah memulai hari dengan baik.",
  "Disiplin itu keren — terus pertahankan!",
  "Langkah kecil hari ini, hasil besar nanti!",
  "Semangat! Hari ini pasti produktif 💪",
];
$motivasi_terpilih = $motivasi[array_rand($motivasi)];
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Konfirmasi Absen Keluar - Absensi Siswa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />
  <style>
    body {
      min-height: 100vh;
      font-family: "Poppins", sans-serif;
      background: linear-gradient(135deg, #5de0e6, #004aad);
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
      background-size: 200% 200%;
      animation: bgMove 8s infinite alternate;
    }

    @keyframes bgMove {
      0% {
        background-position: 0% 50%;
      }

      100% {
        background-position: 100% 50%;
      }
    }

    .absen-card {
      background: #fff;
      border-radius: 20px;
      max-width: 420px;
      width: 100%;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
      overflow: hidden;
      animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(30px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .absen-header {
      background: #004aad;
      color: #fff;
      padding: 14px 20px;
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 600;
    }

    .absen-header img {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: #fff;
      padding: 5px;
    }

    .absen-title {
      text-align: center;
      padding: 20px 10px 10px;
      font-size: 22px;
      font-weight: 600;
      color: #004aad;
    }

    .absen-check {
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 10px 0 25px;
      animation: popIn 1s ease;
    }

    .absen-check i {
      font-size: 85px;
      color: #28a745;
      background: #d4fcd7;
      border-radius: 50%;
      padding: 28px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    @keyframes popIn {
      0% {
        transform: scale(0);
      }

      70% {
        transform: scale(1.2);
      }

      100% {
        transform: scale(1);
      }
    }

    .absen-info {
      background: #f0f6ff;
      margin: 0 20px 20px;
      border-radius: 12px;
      padding: 15px;
      font-size: 14px;
    }

    .absen-info div {
      margin-bottom: 6px;
      display: flex;
      align-items: flex-start;
      gap: 8px;
    }

    .absen-info i {
      font-size: 18px;
      color: #004aad;
      width: 20px;
      text-align: center;
      margin-top: 2px;
    }

    .absen-message {
      text-align: center;
      font-size: 15px;
      margin-bottom: 25px;
      font-weight: 500;
      color: #333;
      padding: 0 15px;
      animation: fadeIn 1.5s ease;
    }

    .btn-back {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin: 0 auto 25px;
      background: #004aad;
      color: #fff;
      font-weight: 600;
      padding: 12px 18px;
      border-radius: 30px;
      width: 85%;
      text-decoration: none;
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
      transition: transform 0.2s, background 0.3s;
    }

    .btn-back:hover {
      background: #003080;
      color: #fff;
      transform: translateY(-2px);
    }

    .info-text {
      flex: 1;
      word-wrap: break-word;
    }

    .koordinat-text {
      font-size: 12px;
      color: #6c757d;
      margin-top: 2px;
    }
  </style>
</head>

<body>
  <div class="absen-card">
    <div class="absen-header">
      <img src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo Sekolah" onerror="this.style.display='none'" />
      <span>Form Absen Keluar</span>
    </div>

    <h4 class="absen-title">Absen Sudah Keluar</h4>

    <div class="absen-check">
      <i class="bi bi-check-lg"></i>
    </div>

    <div class="absen-info">
      <div><i class="bi bi-person-fill"></i><span class="info-text"><b>Nama:</b> <?php echo $nama; ?></span></div>
      <div><i class="bi bi-book-fill"></i><span class="info-text"><b>Kelas:</b> <?php echo $kelas; ?></span></div>
      <div><i class="bi bi-calendar-event"></i><span class="info-text"><b>Status:</b> Pulang</span></div>
      <div><i class="bi bi-calendar3"></i><span class="info-text"><?php echo $tanggal_absen_lengkap; ?></span></div>
      <div><i class="bi bi-clock"></i><span class="info-text"><b>Pukul:</b> <?php echo $waktu_absen; ?></span></div>
      <div>
        <i class="bi bi-geo-alt"></i>
        <span class="info-text"><b>Lokasi:</b> <?php echo $lokasi; ?>
          <div class="koordinat-text"><?php echo $koordinat; ?></div>
        </span>
      </div>
    </div>

    <div class="absen-message">
      Terimakasih Sudah Absen Pulang Hari Ini <br />
      <span><?php echo $motivasi_terpilih; ?></span>
      <small id="clock" class="d-block mt-2 text-muted"></small>
    </div>

    <a href="../Connect/homePage.php" class="btn-back">
      <i class="bi bi-arrow-left"></i> Kembali Ke Beranda
    </a>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
  <script>
    function fireConfetti() {
      confetti({
        particleCount: 100,
        spread: 70,
        origin: {
          y: 0.6
        },
        colors: ["#ff4d6d", "#ff9e00", "#ffffff"],
      });
    }
    window.onload = fireConfetti;

    function updateClock() {
      const now = new Date();
      const timeString = now.toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit"
      });
      document.getElementById("clock").textContent =
        "Waktu sekarang: " + timeString + " WIB";
    }
    setInterval(updateClock, 1000);
    updateClock();
  </script>
</body>

</html>