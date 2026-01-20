<?php
session_start();
include "../Connect/config.php";

date_default_timezone_set('Asia/Jakarta');
$tanggal_hari_ini = date("Y-m-d");
$error = null;
$status_sukses = null;

if (!isset($_SESSION['user_id'])) {
  die("User belum login! Silakan login terlebih dahulu.");
}

$user_id = $_SESSION['user_id'];
$nama = '';
$email = '';
$kelas = '';

try {
  $stmtSiswa = $conn->prepare("SELECT nama, email, kelas FROM login WHERE user_id = :user_id");
  $stmtSiswa->execute([':user_id' => $user_id]);
  $dataSiswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);

  if ($dataSiswa) {
    $nama  = $dataSiswa['nama'];
    $email = $dataSiswa['email'];
    $kelas = $dataSiswa['kelas'] ?? '-';
  } else {
    $error = "Data pengguna tidak ditemukan di database.";
  }
} catch (PDOException $e) {
  $error = "Kesalahan database saat ambil data siswa: " . $e->getMessage();
}

$tanggal_absen_lengkap = date('l, d F Y');
$waktu_absen = date('H:i') . ' WIB';
$lokasi = '';
$koordinat = '';
$motivasi_terpilih = 'Tetap semangat, besok lanjut lagi!';
$absen_berhasil = false;

// --- Cek apakah sudah absen masuk hari ini ---
if (!$error) {
  try {
    $stmtCek = $conn->prepare("
      SELECT waktu_masuk, alamat, latitude, longitude 
      FROM absensi 
      WHERE user_id = :user_id 
      AND tanggal = :tgl 
      AND waktu_masuk IS NOT NULL 
      LIMIT 1
    ");
    $stmtCek->execute([
      ':user_id' => $user_id,
      ':tgl'     => $tanggal_hari_ini
    ]);

    $absenData = $stmtCek->fetch(PDO::FETCH_ASSOC);

    if ($absenData) {
      $_SESSION['sudah_absen'] = true;
      $error = "Anda sudah absen MASUK hari ini!";
      $absen_berhasil = true;
      $waktu_absen = date('H:i', strtotime($absenData['waktu_masuk'])) . ' WIB';
      $lokasi = $absenData['alamat'] ?: 'Lokasi tidak terdeteksi';
      $koordinat = ($absenData['latitude'] && $absenData['longitude'])
        ? 'Koordinat: ' . number_format($absenData['latitude'], 6) . ', ' . number_format($absenData['longitude'], 6)
        : '';
    } else {
      $_SESSION['sudah_absen'] = false;
    }
  } catch (PDOException $e) {
    $error = "Kesalahan database saat cek absensi: " . $e->getMessage();
  }
}
// === BACKUP AUTO ===
$backup = $conn->prepare("
    INSERT INTO backup_absensi (user_id, tanggal, waktu_masuk, waktu_keluar, status, keterangan)
    VALUES (:user_id, :tanggal, :waktu_masuk, :waktu_keluar, :status, :keterangan)
");
// --- Proses Absen Masuk ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error && !$_SESSION['sudah_absen']) {
  $latitude  = $_POST['latitude']  ?? null;
  $longitude = $_POST['longitude'] ?? null;
  $alamat    = $_POST['alamat']    ?? 'Tidak terdeteksi';
  $waktu_absen = date("H:i:s");

  try {
    $stmtInsert = $conn->prepare("
      INSERT INTO absensi (user_id, nama, kelas, tanggal, waktu_masuk, latitude, longitude, alamat, status)
      VALUES (:user_id, :nama, :kelas, :tgl, :waktu, :lat, :lng, :alamat, 'Hadir')
    ");
    $stmtInsert->execute([
      ':user_id' => $user_id,
      ':nama'    => $nama,
      ':kelas'   => $kelas,
      ':tgl'     => $tanggal_hari_ini,
      ':waktu'   => $waktu_absen,
      ':lat'     => $latitude,
      ':lng'     => $longitude,
      ':alamat'  => $alamat
    ]);

    $_SESSION['sudah_absen'] = true;
    $absen_berhasil = true;
    $lokasi = $alamat;
    $koordinat = ($latitude && $longitude)
      ? 'Koordinat: ' . number_format($latitude, 6) . ', ' . number_format($longitude, 6)
      : '';
    $status_sukses = "Absensi MASUK berhasil dicatat pada " . date("H:i") . " WIB";
  } catch (PDOException $e) {
    $error = "Gagal merekam absensi: " . $e->getMessage();
  }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Absen Masuk - Absensi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
  <style>
    body {
      background: linear-gradient(to right, #5de0e6, #004aad);
      margin: 0;
      font-family: Poppins, sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    #map {
      width: 100%;
      height: 300px;
      margin-top: 10px;
      border-radius: 10px;
      border: 2px solid #e0e0e0;
    }

    .coordinate-badge {
      display: inline-block;
      background: #e7f3ff;
      color: #0d6efd;
      padding: 4px 10px;
      border-radius: 5px;
      font-size: 0.85rem;
      margin: 2px;
    }
  </style>
</head>

<body>

  <?php if (!$absen_berhasil): ?>
    <!-- FORM ABSENSI -->
    <div class="container py-5 text-center">
      <img src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo Sekolah" class="mb-3" style="width:80px;height:80px" onerror="this.style.display='none'">
      <h4 class="fw-bold">Form Absen Masuk</h4>
      <p class="fw-semibold">Silahkan absen masuk untuk hari ini</p>
      <hr class="mx-auto mb-4" style="width:60%">

      <?php if ($error): ?>
        <div class="alert alert-danger mx-auto" style="max-width:650px;">
          <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($status_sukses): ?>
        <div class="alert alert-success mx-auto" style="max-width:650px;">
          <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($status_sukses) ?>
        </div>
      <?php endif; ?>

      <div class="card shadow-lg rounded-4 mx-auto" style="max-width:650px">
        <div class="card-body">
          <form method="POST" id="formAbsen">
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">
            <input type="hidden" name="alamat" id="alamat">

            <div class="text-start mb-3">
              <label class="fw-bold mb-2"><i class="bi bi-geo-alt-fill text-danger"></i> Lokasi Anda</label>
              <div id="lokasiStatus" class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill"></i> Lokasi belum diaktifkan. Klik tombol "Nyalakan Lokasi".</div>
              <div id="lokasiInfo" class="lokasi-info d-none">
                <div class="mb-2"><strong><i class="bi bi-pin-map-fill"></i> Alamat:</strong>
                  <p id="alamatText" class="mb-1 text-muted">Memuat alamat...</p>
                </div>
                <div><strong><i class="bi bi-compass"></i> Koordinat:</strong><br>
                  <span class="coordinate-badge">Lat: <span id="latText">-</span></span>
                  <span class="coordinate-badge">Lng: <span id="lngText">-</span></span>
                </div>
              </div>
              <div id="map" class="d-none"></div>
            </div>

            <div class="d-grid gap-2 mb-3">
              <button id="btnLokasi" class="btn btn-primary fw-bold" type="button" onclick="getLocation()">
                <i class="bi bi-geo-alt-fill"></i> NYALAKAN LOKASI
              </button>
              <button id="btnVerifikasi" class="btn btn-success fw-bold" type="submit" disabled>
                <i class="bi bi-check-circle-fill"></i> Verifikasi & Kirim Absen Masuk
              </button>
            </div>

            <div class="d-grid">
              <a href="../Connect/homePage.php" class="btn btn-outline-primary fw-bold">
                <i class="bi bi-arrow-left"></i> Kembali Ke Beranda
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>

  <?php else: ?>
    <!-- HALAMAN BERHASIL ABSEN -->
    <div class="absen-card text-center bg-white p-4 rounded-4 shadow-lg" style="max-width:420px">
      <div class="mb-3">
        <i class="bi bi-check-circle-fill text-success" style="font-size:80px;"></i>
      </div>
      <h4 class="fw-bold text-success">Absensi Masuk Berhasil!</h4>
      <p class="mb-1"><b>Nama:</b> <?= htmlspecialchars($nama) ?></p>
      <p class="mb-1"><b>Kelas:</b> <?= htmlspecialchars($kelas) ?></p>
      <p class="mb-1"><b>Tanggal:</b> <?= $tanggal_absen_lengkap ?></p>
      <p class="mb-1"><b>Pukul:</b> <?= $waktu_absen ?></p>
      <p class="mb-1"><b>Lokasi:</b> <?= htmlspecialchars($lokasi) ?></p>
      <p class="text-muted"><?= htmlspecialchars($koordinat) ?></p>
      <hr>
      <p><i>Terima kasih sudah absen hari ini!</i></p>
      <a href="../Connect/homePage.php" class="btn btn-primary fw-bold mt-2">
        <i class="bi bi-house-door-fill"></i> Kembali ke Beranda
      </a>
    </div>
  <?php endif; ?>

  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script>
    let map, marker, isLocationSet = false;

    function getLocation() {
      const btnLokasi = document.getElementById("btnLokasi");
      const lokasiStatus = document.getElementById("lokasiStatus");
      btnLokasi.disabled = true;
      btnLokasi.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mencari lokasi...';
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(showPosition, showError, {
          enableHighAccuracy: true,
          timeout: 10000
        });
      } else {
        lokasiStatus.className = "alert alert-danger";
        lokasiStatus.innerHTML = "Browser Anda tidak mendukung geolokasi.";
        btnLokasi.disabled = false;
      }
    }

    function showPosition(pos) {
      const lat = pos.coords.latitude,
        lng = pos.coords.longitude;
      isLocationSet = true;
      document.getElementById("latitude").value = lat;
      document.getElementById("longitude").value = lng;
      document.getElementById("btnVerifikasi").disabled = false;
      document.getElementById("lokasiStatus").className = "alert alert-success";
      document.getElementById("lokasiStatus").innerHTML = "Lokasi berhasil ditemukan!";
      document.getElementById("lokasiInfo").classList.remove("d-none");
      document.getElementById("map").classList.remove("d-none");
      document.getElementById("latText").textContent = lat.toFixed(6);
      document.getElementById("lngText").textContent = lng.toFixed(6);
      initMap(lat, lng);
      getAddress(lat, lng);
    }

    function showError(err) {
      const lokasiStatus = document.getElementById("lokasiStatus");
      lokasiStatus.className = "alert alert-danger";
      lokasiStatus.innerHTML = "Gagal mengambil lokasi: " + err.message;
      document.getElementById("btnLokasi").disabled = false;
    }

    function initMap(lat, lng) {
      if (!map) {
        map = L.map("map").setView([lat, lng], 17);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          maxZoom: 19
        }).addTo(map);
        marker = L.marker([lat, lng]).addTo(map);
      } else {
        map.setView([lat, lng], 17);
        marker.setLatLng([lat, lng]);
      }
    }

    function getAddress(lat, lng) {
      fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
        .then(r => r.json()).then(d => {
          const alamat = d.display_name || "Alamat tidak ditemukan";
          document.getElementById("alamat").value = alamat;
          document.getElementById("alamatText").innerText = alamat;
        }).catch(() => {
          document.getElementById("alamatText").innerText = "Gagal memuat alamat";
        });
    }
  </script>
</body>

</html>