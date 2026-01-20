<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "../Connect/config.php";

date_default_timezone_set('Asia/Jakarta');
$tanggal_hari_ini = date("Y-m-d");
$jam_sekarang     = date("H:i:s");
$batas_pulang     = '15:00';
$error            = null;
$status_sukses    = null;

if (!isset($_SESSION['user_id'])) {
  die("User belum login! Silakan login terlebih dahulu.");
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$stmt = $conn->prepare("SELECT nama, email, kelas FROM login WHERE user_id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  die("Data user tidak ditemukan!");
}
// UPDATE backup ketika siswa absen pulang
$updateBackup = $conn->prepare("
    UPDATE backup_absensi 
    SET waktu_keluar = :keluar, keterangan = 'Absen Pulang'
    WHERE user_id = :user_id AND tanggal = :tanggal
");
$nama  = $user['nama'];
$email = $user['email'];
$kelas = $user['kelas'] ?? '-';

// Cek absensi hari ini
$stmt = $conn->prepare("SELECT * FROM absensi WHERE user_id = :id AND tanggal = :tanggal LIMIT 1");
$stmt->execute([':id' => $user_id, ':tanggal' => $tanggal_hari_ini]);
$absen = $stmt->fetch(PDO::FETCH_ASSOC);

// Logic absen keluar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $lat    = $_POST['latitude'] ?? null;
  $lng    = $_POST['longitude'] ?? null;
  $alamat = $_POST['alamat'] ?? null;
  $action = $_POST['action'] ?? 'checkout';

  if ($action === 'checkout') {
    if (!$absen) {
      $error = "Anda belum absen masuk hari ini!";
    } elseif (!empty($absen['waktu_keluar'])) {
      $error = "Anda sudah absen keluar hari ini!";
    } elseif ($jam_sekarang < $batas_pulang) {
      $error = "Belum waktunya pulang. Absen keluar bisa dilakukan setelah $batas_pulang.";
    } else {
      $stmt = $conn->prepare("UPDATE absensi 
        SET waktu_keluar = :jam,
            latitude_keluar = :lat,
            longitude_keluar = :lng,
            alamat_keluar = :alamat,
            status = 'Sudah Pulang'
        WHERE user_id = :user_id AND tanggal = :tanggal");
      $stmt->execute([
        ':jam'       => $jam_sekarang,
        ':lat'       => $lat,
        ':lng'       => $lng,
        ':alamat'    => $alamat,
        ':user_id'   => $user_id,
        ':tanggal'   => $tanggal_hari_ini
      ]);
      $status_sukses = "Absen keluar berhasil dicatat pada $jam_sekarang ✅";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Absen Keluar</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <style>
    body {
      background: linear-gradient(to right, #5de0e6, #004aad);
      margin: 0;
      font-family: Arial, sans-serif;
      display: flex;
      justify-content: center;
    }

    #map {
      width: 100%;
      height: 300px;
      margin-top: 10px;
      border-radius: 10px;
      border: 2px solid #e0e0e0;
    }

    .lokasi-info {
      background: #f8f9fa;
      padding: 12px;
      border-radius: 8px;
      margin-top: 10px;
      font-size: 0.9rem;
    }

    .loading-spinner {
      display: inline-block;
      width: 16px;
      height: 16px;
      border: 2px solid #f3f3f3;
      border-top: 2px solid #0d6efd;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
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
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
</head>

<body>
  <div class="container py-5 text-center">
    <img src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo Sekolah" class="mb-3" style="width:80px; height:80px" onerror="this.style.display='none'">
    <h4 class="fw-bold">Form Absen Keluar</h4>
    <p class="fw-semibold">Pastikan jam pulang telah tiba</p>
    <hr class="mx-auto mb-4" style="width:60%" />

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
          <input type="hidden" name="latitude" id="latitude" />
          <input type="hidden" name="longitude" id="longitude" />
          <input type="hidden" name="alamat" id="alamat" />

          <div class="text-start mb-3">
            <label class="fw-bold mb-2"><i class="bi bi-geo-alt-fill text-danger"></i> Lokasi Anda</label>
            <div id="lokasiStatus" class="alert alert-warning" role="alert">
              <i class="bi bi-exclamation-triangle-fill"></i> Lokasi belum diaktifkan.
            </div>
            <div id="lokasiInfo" class="lokasi-info d-none">
              <div class="mb-2"><strong><i class="bi bi-pin-map-fill"></i> Alamat:</strong>
                <p id="alamatText" class="mb-1 text-muted">Memuat alamat...</p>
              </div>
              <div><strong><i class="bi bi-compass"></i> Koordinat:</strong><br />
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

            <button id="btnVerifikasi" class="btn btn-danger fw-bold" type="submit" name="action" value="checkout" disabled>
              <a href="afterabsenkeluar.php"></a>
              <i class="bi bi-box-arrow-left"></i> Verifikasi & Kirim Absen Keluar
            </button>
          </div>
        </form>

        <div class="d-grid">
          <a href="../Connect/homePage.php" class="btn btn-outline-primary fw-bold">
            <i class="bi bi-arrow-left"></i> Kembali Ke Beranda
          </a>
        </div>
      </div>
    </div>
  </div>

  <script>
    let map, marker, currentLat, currentLng, isLocationSet = false;

    function getLocation() {
      const btn = document.getElementById("btnLokasi");
      const status = document.getElementById("lokasiStatus");
      btn.disabled = true;
      btn.innerHTML = '<span class="loading-spinner"></span> Mencari lokasi...';
      status.className = "alert alert-info";
      status.innerHTML = '<i class="bi bi-hourglass-split"></i> Sedang mengambil lokasi...';

      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(showPosition, showError, {
          enableHighAccuracy: true,
          timeout: 10000,
          maximumAge: 0
        });
      } else {
        status.className = "alert alert-danger";
        status.innerHTML = '<i class="bi bi-x-circle-fill"></i> Browser tidak mendukung geolokasi.';
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-geo-alt-fill"></i> NYALAKAN LOKASI';
      }
    }

    function showPosition(position) {
      currentLat = position.coords.latitude;
      currentLng = position.coords.longitude;
      isLocationSet = true;

      document.getElementById("latitude").value = currentLat;
      document.getElementById("longitude").value = currentLng;

      document.getElementById("lokasiStatus").className = "alert alert-success";
      document.getElementById("lokasiStatus").innerHTML = '<i class="bi bi-check-circle-fill"></i> Lokasi berhasil ditemukan!';
      document.getElementById("lokasiInfo").classList.remove("d-none");
      document.getElementById("map").classList.remove("d-none");
      document.getElementById("latText").textContent = currentLat.toFixed(6);
      document.getElementById("lngText").textContent = currentLng.toFixed(6);

      document.getElementById("btnLokasi").disabled = false;
      document.getElementById("btnLokasi").innerHTML = '<i class="bi bi-arrow-clockwise"></i> Perbarui Lokasi';
      document.getElementById("btnVerifikasi").disabled = false;

      if (!map) {
        map = L.map("map").setView([currentLat, currentLng], 17);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(map);
        marker = L.marker([currentLat, currentLng]).addTo(map);
      } else {
        map.setView([currentLat, currentLng], 17);
        marker.setLatLng([currentLat, currentLng]);
      }

      fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${currentLat}&lon=${currentLng}&zoom=18&addressdetails=1`)
        .then(res => res.json())
        .then(data => {
          const alamat = data.display_name || "Alamat tidak ditemukan";
          document.getElementById("alamat").value = alamat;
          document.getElementById("alamatText").innerHTML = `<i class="bi bi-house-door-fill text-primary"></i> ${alamat}`;
        });
    }

    function showError() {
      const status = document.getElementById("lokasiStatus");
      status.className = "alert alert-danger";
      status.innerHTML = '<i class="bi bi-x-circle-fill"></i> Tidak bisa mendapatkan lokasi.';
      document.getElementById("btnLokasi").disabled = false;
      document.getElementById("btnLokasi").innerHTML = '<i class="bi bi-geo-alt-fill"></i> NYALAKAN LOKASI';
    }

    window.addEventListener('load', () => {
      const form = document.getElementById("formAbsen");
      form.addEventListener("submit", e => {
        if (!isLocationSet && e.submitter.value === 'checkout') {
          e.preventDefault();
          alert("Mohon aktifkan lokasi terlebih dahulu!");
        }
      });
      document.getElementById("btnVerifikasi").disabled = true;
    });
  </script>
</body>

</html>