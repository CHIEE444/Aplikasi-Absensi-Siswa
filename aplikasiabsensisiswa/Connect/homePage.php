  <?php
  session_start();
  require_once "../Connect/config.php";

  if (!isset($_SESSION['user_id'])) {
    header("Location: ../LayoutSiswa/loginsis_guru.php");
    exit;
  }

  $user_id = $_SESSION['user_id'];
  $nama = $_SESSION['nama'] ?? 'Siswa';
  $tanggal_hari_ini = date("Y-m-d");
  $status_kehadiran = "Belum Absen";
  $waktu_absen = "--:--:--";
  $koordinat = "-";
  $absen_hari_ini = [];

  try {
    $stmt = $conn->prepare("
      SELECT waktu_masuk, waktu_keluar, latitude, longitude 
      FROM absensi 
      WHERE user_id = :user_id AND tanggal = :tgl
      LIMIT 1
    ");
    $stmt->execute([
      ':user_id' => $user_id,
      ':tgl'     => $tanggal_hari_ini
    ]);

    $absen_hari_ini = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($absen_hari_ini) {
      if (!empty($absen_hari_ini['waktu_masuk']) && empty($absen_hari_ini['waktu_keluar'])) {
        $status_kehadiran = "Hadir";
        $waktu_absen = date('H:i:s', strtotime($absen_hari_ini['waktu_masuk']));
      } elseif (!empty($absen_hari_ini['waktu_keluar'])) {
        $status_kehadiran = "Sudah Pulang";
        $waktu_absen = date('H:i:s', strtotime($absen_hari_ini['waktu_keluar']));
      }

      if (!empty($absen_hari_ini['latitude']) && !empty($absen_hari_ini['longitude'])) {
        $lat = htmlspecialchars($absen_hari_ini['latitude']);
        $lng = htmlspecialchars($absen_hari_ini['longitude']);
        $koordinat = "<a href='https://www.google.com/maps?q=$lat,$lng' target='_blank'>$lat, $lng</a>";
      }
    }
  } catch (PDOException $e) {
    die("Kesalahan database: " . $e->getMessage());
  }

  try {
    $stmt_total_hari = $conn->prepare("SELECT COUNT(DISTINCT tanggal) FROM absensi WHERE user_id = :user_id");
    $stmt_total_hari->execute([':user_id' => $user_id]);
    $total_hari = (int)$stmt_total_hari->fetchColumn();

    $stmt_hadir = $conn->prepare("SELECT COUNT(*) FROM absensi WHERE user_id = :user_id AND status = 'Hadir'");
    $stmt_hadir->execute([':user_id' => $user_id]);
    $total_hadir = (int)$stmt_hadir->fetchColumn();

    if ($total_hari > 0) {
      $persen_kehadiran = round(($total_hadir / $total_hari) * 100);
    } else {
      $persen_kehadiran = 0;
    }
  } catch (PDOException $e) {
    $total_hari = 0;
    $total_hadir = 0;
    $persen_kehadiran = 0;
  }

  $hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
  $bulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
  $tanggal_php = $hari[date('w')] . ", " . date('d') . " " . $bulan[date('n') - 1] . " " . date('Y');

  $statistik = ['total_hadir' => $total_hadir, 'total_hari' => $total_hari, 'persen_kehadiran' => $persen_kehadiran];
  $siswa_hadir_hari_ini = [];
  $data = ['nama' => $nama];
  ?>

  <!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Absensi Siswa - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
    <style>
      body {
        font-family: "Gill Sans", "Gill Sans MT", Calibri, "Trebuchet MS", sans-serif;
        padding-bottom: 80px;
        
      }

      .card:not(.no-hover):hover {
        transform: scale(1.05);
        transition: 0.3s;
      }

      .menu-card {
        cursor: pointer;
        transition: all 0.3s;
      }

      .menu-card:hover {
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
      }

      .hidden {
        display: none !important;
      }

      .alert-custom {
        animation: pulse 2s infinite;
      }

      @keyframes pulse {

        0%,
        100% {
          opacity: 1;
        }

        50% {
          opacity: 0.8;
        }
      }

      .search-result-item {
        padding: 10px;
        border-bottom: 1px solid #eee;
        cursor: pointer;
        transition: background 0.2s;
      }

      .search-result-item:hover {
        background: #f8f9fa;
      }

      .no-results {
        padding: 20px;
        text-align: center;
        color: #6c757d;
      }
    </style>
  </head>

  <body class="bg-light">
    <div class="container my-3 pb-5">
      <div class="card p-3 mb-3 shadow-sm no-hover">
        <div class="d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center">
            <img src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo Sekolah" class="me-2 rounded-circle" style="width:40px;height:40px" onerror="this.style.display='none'" />
            <div>
              <h6 class="mb-0">Selamat Datang</h6>
              <h5 class="fw-bold" id="namaUser"><?= htmlspecialchars($nama); ?></h5>
            </div>
          </div>
          <i class="bi bi-list fs-3"></i>
        </div>
        <div class="mt-3 position-relative">
          <input type="text" class="form-control rounded-pill" id="searchInput" placeholder="Cari menu absensi..." />
          <div id="searchResults" class="position-absolute w-100 bg-white shadow-lg rounded mt-2 hidden" style="z-index:1000;max-height:300px;overflow-y:auto"></div>
        </div>
      </div>

      <p class="mb-1">
        <?php if ($status_kehadiran === "Hadir"): ?>
          <i class="bi bi-check-circle-fill me-2 text-success"></i> Hari ini: <strong class="text-success">Hadir</strong><br>
          <small class="text-muted"><i class="bi bi-clock"></i> Masuk: <strong><?= $waktu_absen; ?> WIB</strong><br>
            <i class="bi bi-geo-alt"></i> Lokasi: <?= $koordinat; ?></small>
        <?php elseif ($status_kehadiran === "Sudah Pulang"): ?>
          <i class="bi bi-door-open-fill me-2 text-warning"></i> Hari ini: <strong class="text-warning">Sudah Pulang</strong><br>
          <small class="text-muted"><i class="bi bi-clock"></i> Keluar: <strong><?= $waktu_absen; ?> WIB</strong></small>
        <?php else: ?>
          <i class="bi bi-x-circle-fill me-2 text-danger"></i> Hari ini: <strong class="text-danger">Belum Absen</strong>
        <?php endif; ?>
      </p>

      <p class="mb-1"><i class="bi bi-calendar-event me-2"></i><?= $tanggal_php; ?></p>

      <?php if ($absen_hari_ini && !empty($absen_hari_ini['waktu_masuk']) && empty($absen_hari_ini['waktu_keluar'])): ?>
        <div class="alert alert-info alert-custom py-3 mb-3 text-center shadow-sm" id="notifAbsenKeluar">
          <i class="bi bi-bell-fill"></i> Kamu belum melakukan absen keluar<br />
          <small>Jangan lupa absen keluar sebelum pulang!</small>
        </div>
      <?php endif; ?>

      <div class="row text-center g-3 mb-3">
        <div class="col-6 col-md-3">
          <div class="card p-3 shadow-sm menu-card"><a href="../LayoutSiswa/absenMasuk.php" class="text-decoration-none text-dark"><i class="bi bi-box-arrow-in-right fs-1 text-success"></i>
              <p class="mb-0 fw-semibold">Absen Masuk</p>
            </a></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card p-3 shadow-sm menu-card"><a href="../LayoutSiswa/absenKeluar.php" class="text-decoration-none text-dark"><i class="bi bi-box-arrow-left fs-1 text-danger"></i>
              <p class="mb-0 fw-semibold">Absen Keluar</p>
            </a></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card p-3 shadow-sm menu-card"><a href="../LayoutSiswa/IzinTidakHadir.php" class="text-decoration-none text-dark"><i class="bi bi-calendar-x fs-1 text-warning"></i>
              <p class="mb-0 fw-semibold">Izin Tidak Hadir</p>
            </a></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card p-3 shadow-sm menu-card"><a href="../LayoutAdmin/profileadmin.php" class="text-decoration-none text-dark"><i class="bi bi-people fs-1 text-primary"></i>
              <p class="mb-0 fw-semibold">Info Guru Piket</p>
            </a></div>
        </div>
      </div>

      <div class="text-center my-3">
        <h6 class="mb-2">Statistik Kehadiran Bulan Ini</h6>
        <div class="progress" style="height:25px">
          <div class="progress-bar bg-success" id="progressKehadiran"
            style="width:<?= $statistik['persen_kehadiran']; ?>%"
            role="progressbar">
            <span id="persenKehadiran"><?= $statistik['persen_kehadiran']; ?>%</span>
          </div>
        </div>
        <small class="text-muted mt-1 d-block">
          <span id="jumlahHadir"><?= $statistik['total_hadir']; ?></span> dari
          <span id="jumlahTotal"><?= $statistik['total_hari']; ?></span> hari
        </small>
      </div>


      <div class="card p-3 shadow-sm">
        <div class="d-flex align-items-center">
          <img src="muka guru.jpeg" class="rounded-circle me-2" alt="guru" style="width:50px;height:50px;object-fit:cover" onerror="this.src='https://via.placeholder.com/50'" />
          <div>
            <h6 class="mb-0">Aurora Belleza, S.Kom. SI</h6>
            <small class="text-muted">DDPK - RPL
              <i class="bi bi-star-fill text-warning"></i>
              <i class="bi bi-star-fill text-warning"></i>
              <i class="bi bi-star-fill text-warning"></i>
              <i class="bi bi-star-fill text-warning"></i>
              <i class="bi bi-star-fill text-warning"></i>
            </small>
          </div>
        </div>
        <p class="mt-2 mb-0"><?= htmlspecialchars($data['nama']); ?> adalah siswa yang sangat rajin dan pandai di kelasnya, juga sangat aktif dalam kegiatan pembelajaran.</p>
      </div>
    </div>

    <div class="fixed-bottom bg-white border-top shadow-sm">
      <div class="d-flex justify-content-around py-2">
        <a href="homePage.php" class="nav-link text-center text-primary"><i class="bi bi-house-fill fs-3"></i>
          <div class="small fw-semibold">Home</div>
        </a>
        <a href="../LayoutSiswa/profilepage.php" class="nav-link text-center text-secondary"><i class="bi bi-person fs-3"></i>
          <div class="small">Profile</div>
        </a>
      </div>
    </div>
  </body>

  </html>