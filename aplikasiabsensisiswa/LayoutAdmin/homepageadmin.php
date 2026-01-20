<?php
session_start();
if (!isset($_SESSION['guru_piket_nip'])) {
  header("Location: loginpageadmin.php");
  exit();
}
require_once '../Connect/config.php';
$today = date('Y-m-d');

// ==== Fungsi Data Hari Ini ====
function getTotalSakitHariIni($conn)
{
  $today = date('Y-m-d');
  $sql = "SELECT COUNT(*) FROM izin WHERE tanggal_izin = :today AND jenis_izin = 'Sakit' AND status_izin IN ('Approved', 'Pending')";
  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':today', $today);
  $stmt->execute();
  return (int)$stmt->fetchColumn();
}

function getTotalIzinOnlyHariIni($conn)
{
  $today = date('Y-m-d');
  $sql = "SELECT COUNT(*) FROM izin WHERE tanggal_izin = :today AND jenis_izin = 'Izin' AND status_izin IN ('Approved', 'Pending')";
  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':today', $today);
  $stmt->execute();
  return (int)$stmt->fetchColumn();
}

function getTotalPendingIzin($conn)
{
  $today = date('Y-m-d');
  $sql = "SELECT COUNT(*) FROM izin WHERE status_izin = 'Pending' AND tanggal_izin >= :today";
  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':today', $today);
  $stmt->execute();
  return (int)$stmt->fetchColumn();
}

function getTotalSiswaHadirHariIni($conn)
{
  $today = date('Y-m-d');
  $sql = "SELECT COUNT(DISTINCT user_id) FROM absensi WHERE tanggal = :today AND status = 'Hadir' AND waktu_masuk IS NOT NULL";
  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':today', $today);
  $stmt->execute();
  return (int)$stmt->fetchColumn();
}

// ==== Data Grafik 7 Hari ====
function getDataGrafik7Hari($conn)
{
  $data = [];
  for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));

    $stmt1 = $conn->prepare("SELECT COUNT(DISTINCT user_id) FROM absensi WHERE tanggal = :tgl AND status = 'Hadir'");
    $stmt1->bindParam(':tgl', $tgl);
    $stmt1->execute();
    $hadir = (int)$stmt1->fetchColumn();

    $stmt2 = $conn->prepare("SELECT COUNT(*) FROM izin WHERE tanggal_izin = :tgl AND jenis_izin = 'Sakit'");
    $stmt2->bindParam(':tgl', $tgl);
    $stmt2->execute();
    $sakit = (int)$stmt2->fetchColumn();

    $stmt3 = $conn->prepare("SELECT COUNT(*) FROM izin WHERE tanggal_izin = :tgl AND jenis_izin = 'Izin'");
    $stmt3->bindParam(':tgl', $tgl);
    $stmt3->execute();
    $izin = (int)$stmt3->fetchColumn();

    $data[] = [
      'tanggal' => date('d M', strtotime($tgl)),
      'hadir' => $hadir,
      'sakit' => $sakit,
      'izin' => $izin
    ];
  }
  return $data;
}

// ==== Ambil Data ====
$total_siswa = 1500;
$siswa_izin_only = getTotalIzinOnlyHariIni($conn);
$siswa_sakit = getTotalSakitHariIni($conn);
$permintaan_izin_pending = getTotalPendingIzin($conn);
$siswa_hadir = getTotalSiswaHadirHariIni($conn);

$siswa_izin_sakit_total = $siswa_izin_only + $siswa_sakit;
$siswa_tidak_hadir = max(0, $total_siswa - $siswa_hadir - $siswa_izin_sakit_total);

$persen_hadir = round(($siswa_hadir / $total_siswa) * 100);
$persen_izin_sakit = round(($siswa_izin_sakit_total / $total_siswa) * 100);
$persen_pending = round(($permintaan_izin_pending / $total_siswa) * 100);

$dataGrafik = getDataGrafik7Hari($conn);
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Guru Piket</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #f8f9fa;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      padding-bottom: 80px;
    }

    .header-card {
      background-color: #35b9dd;
      color: black;
    }

    .menu-card {
      background: linear-gradient(135deg, #0d6efd, #35b9dd);
      border-radius: 12px;
      padding: 25px 15px;
      text-align: center;
      color: white;
      font-weight: 500;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
      transition: 0.3s;
      height: 100%;
    }

    .menu-card:hover {
      transform: scale(1.07);
      opacity: 0.9;
    }

    .feature-card {
      background-color: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
    }

    .progress-bar {
      transition: width 1.5s ease-in-out;
    }


    /* HOME BAR */
    .bottom-nav {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: white;
      border-top: 1px solid #ddd;
      display: flex;
      justify-content: space-around;
      padding: 10px 0;
      box-shadow: 0 -3px 10px rgba(0, 0, 0, 0.1);
      z-index: 1000;
    }

    .bottom-nav a {
      text-decoration: none;
      color: gray;
      font-size: 14px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .bottom-nav a.active {
      color: #0d6efd;
    }

    .bottom-nav i {
      font-size: 1.4rem;
    }
  </style>
</head>

<body>
  <div class="container my-3 pb-5">
    <!-- HEADER -->
    <div class="card header-card p-3 mb-3">
      <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
          <img src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo Sekolah" class="rounded-circle me-2" style="width:45px; height:45px;">
          <div>
            <h6>Selamat Datang</h6>
            <h5 class="fw-bold">Guru Piket</h5>
          </div>
        </div>
        <i class="bi bi-list fs-3"></i>
      </div>
      <div class="search-bar mt-3">
        <input type="text" class="form-control" placeholder="Cari Siswa atau Guru..." style="border-radius:50px;">
      </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-3">
      <div class="col-md-4 col-12">
        <div class="d-flex align-items-center p-3 rounded shadow-sm" style="background: #e8f9f1">
          <div class="me-3 text-success"><i class="bi bi-people-fill" style="font-size: 2.5rem"></i></div>
          <div class="flex-grow-1">
            <h6 class="mb-1">Siswa Hadir</h6>
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold fs-5"><?= $siswa_hadir ?></span>
              <small class="text-muted">dari <?= $total_siswa ?></small>
            </div>
            <div class="progress mt-2" style="height: 6px">
              <div class="progress-bar bg-success" data-value="<?= $persen_hadir ?>" style="width: 0%"></div>
            </div>

          </div>
        </div>
      </div>
      <div class="col-md-4 col-12">
        <div class="d-flex align-items-center p-3 rounded shadow-sm" style="background: #fff8e1">
          <div class="me-3 text-warning"><i class="bi bi-person-dash-fill" style="font-size: 2.5rem"></i></div>
          <div class="flex-grow-1">
            <h6 class="mb-1">Siswa Izin/Sakit</h6>
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold fs-5"><?= $siswa_izin_sakit_total ?></span>
              <small class="text-muted"><?= $persen_izin_sakit ?>%</small>
            </div>
            <div class="progress mt-2" style="height: 6px">
              <div class="progress-bar bg-warning" data-value="<?= $persen_izin_sakit ?>" style="width: 0%"></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4 col-12">
        <div class="d-flex align-items-center p-3 rounded shadow-sm" style="background: #fdecea">
          <div class="me-3 text-danger"><i class="bi bi-envelope-open" style="font-size: 2.5rem"></i></div>
          <div class="flex-grow-1">
            <h6 class="mb-1">Permintaan Izin</h6>
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold fs-5"><?= $permintaan_izin_pending ?></span>
              <small class="text-muted">butuh verifikasi</small>
            </div>
            <div class="progress mt-2" style="height: 6px">
              <div class="progress-bar bg-danger" data-value="<?= min(100, $persen_pending) ?>" style="width: 0%"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- FITUR UTAMA -->
    <div class="row g-3 mb-3">
      <div class="col-6">
        <a href="backupabsensi.php" class="text-decoration-none text-dark">
          <div class="menu-card"><i class="bi bi-upload fs-1"></i>
            <p class="mb-0">Backup Absensi</p>
          </div>
        </a>
      </div>
      <div class="col-6">
        <a href="aturjadwalpiket.php" class="text-decoration-none text-dark">
          <div class="menu-card"><i class="bi bi-calendar-week fs-1"></i>
            <p class="mb-0">Atur Jadwal Piket</p>
          </div>
        </a>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-6">
        <a href="verifikasiizin.php" class="text-decoration-none text-dark">
          <div class="menu-card" style="background: linear-gradient(135deg, #dc3545, #ff7e7e);">
            <p class="mb-0">Verifikasi Izin</p>
          </div>
        </a>
      </div>
      <div class="col-6">
        <a href="daftarizinperkelas.php" class="text-decoration-none text-dark">
          <div class="menu-card" style="background: linear-gradient(135deg, #ffc107, #fff3cd);">
            <p class="mb-0">Daftar Izin per Kelas</p>
          </div>
        </a>
      </div>
    </div>

    <!-- LAPORAN + GRAFIK -->
    <div class="feature-card mb-4">
      <h6 class="fw-bold mb-3">
        <i class="bi bi-clipboard-data"></i> Laporan Hari Ini
        <small class="text-muted float-end"><?= date('d M Y') ?></small>
      </h6>
      <ul class="list-group mb-4">
        <li class="list-group-item d-flex justify-content-between align-items-center">
          Siswa Hadir <span class="badge bg-success rounded-pill"><?= $siswa_hadir ?></span>
        </li>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          Siswa Sakit (S) <span class="badge bg-danger rounded-pill"><?= $siswa_sakit ?></span>
        </li>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          Siswa Izin (I) <span class="badge bg-warning text-dark rounded-pill"><?= $siswa_izin_only ?></span>
        </li>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          Tanpa Keterangan <span class="badge bg-danger rounded-pill"><?= $siswa_tidak_hadir ?></span>
        </li>
      </ul>

      <h6 class="fw-bold mt-4"><i class="bi bi-graph-up"></i> Statistik 7 Hari Terakhir</h6>
      <canvas id="grafikAbsensi" height="120"></canvas>
    </div>
  </div>

  <!-- HOME BAR -->
  <div class="bottom-nav">
    <a href="homepageadmin.php" class="active">
      <i class="bi bi-house-fill"></i><span>Home</span>
    </a>
    <a href="profileadminn.php">
      <i class="bi bi-person"></i><span>Profile</span>
    </a>
    <a href="../LayoutSiswa/loginsis_guru.php">
      <i class="bi bi-box-arrow-right"></i><span>Logout</span>
    </a>
  </div>

  <script>
    const dataGrafik = <?= json_encode($dataGrafik) ?>;
    const labels = dataGrafik.map(d => d.tanggal);
    const dataHadir = dataGrafik.map(d => d.hadir);
    const dataSakit = dataGrafik.map(d => d.sakit);
    const dataIzin = dataGrafik.map(d => d.izin);

    new Chart(document.getElementById('grafikAbsensi'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
            label: 'Hadir',
            data: dataHadir,
            borderColor: 'green',
            tension: 0.3,
            fill: false
          },
          {
            label: 'Sakit',
            data: dataSakit,
            borderColor: 'red',
            tension: 0.3,
            fill: false
          },
          {
            label: 'Izin',
            data: dataIzin,
            borderColor: 'orange',
            tension: 0.3,
            fill: false
          }
        ]
      },
      options: {
        responsive: true,
        plugins: {
          legend: {
            position: 'top'
          }
        },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  </script>
  <script>
    // Animasi progress bar
    window.addEventListener("load", () => {
      const bars = document.querySelectorAll(".progress-bar");
      bars.forEach(bar => {
        const value = bar.getAttribute("data-value");
        setTimeout(() => {
          bar.style.width = value + "%";
        }, 300);
      });
    });
  </script>

</body>

</html>