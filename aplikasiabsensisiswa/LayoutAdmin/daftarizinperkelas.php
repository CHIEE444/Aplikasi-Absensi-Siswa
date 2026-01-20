<?php
session_start();
if (!isset($_SESSION['guru_piket_nip'])) {
    header("Location: loginpageadmin.php");
    exit();
}
require_once '../Connect/config.php';

date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

// Ambil filter dari user (kalau ada)
$selected_date = $_GET['tanggal'] ?? $today;
$selected_kelas = $_GET['kelas'] ?? '';

// Fungsi normalisasi penamaan kelas
function normalisasiKelas($kelas)
{
    $kelas = strtoupper(trim($kelas));
    $kelas = str_replace(["XII", "XI", "X"], ["12", "11", "10"], $kelas);
    return $kelas;
}

//Daftar jurusan dan subkelas 
$jurusan_kelas = [
    'DPB' => [
        '10' => ['A', 'B'],
        '11' => [''], // tanpa subclass
        '12' => ['']  // tanpa subclass
    ],
    'TPL' => [
        '10' => ['A', 'B'],
        '11' => [''],
        '12' => ['']
    ],
    'TKR' => [
        '10' => ['A', 'B', 'C'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ],
    'TKJ' => [
        '10' => ['A', 'B'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ],
    'RPL' => [
        '10' => ['A', 'B'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ],
    'DKV' => [
        '10' => ['A', 'B'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ],
    'TP'  => [
        '10' => ['A', 'B'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ],
    'AK'  => [
        '10' => ['A', 'B'],
        '11' => ['A', 'B'],
        '12' => ['A', 'B']
    ]
];

$all_kelas = [];
foreach ($jurusan_kelas as $jurusan => $tingkatan) {
    foreach ($tingkatan as $tingkat => $subs) {
        foreach ($subs as $sub) {
            // Jika tidak ada subclass, jangan kasih spasi ekstra
            $kelas = trim($sub) === '' ? "$tingkat $jurusan" : "$tingkat $jurusan $sub";
            $all_kelas[] = $kelas;
        }
    }
}

// Normalisasi kelas terpilih kalau ada
$selected_kelas_normal = !empty($selected_kelas) ? normalisasiKelas($selected_kelas) : '';

// Query data berdasarkan filter
$where = "WHERE tanggal = :tanggal";
$params = [':tanggal' => $selected_date];

if (!empty($selected_kelas)) {
    $where .= " AND REPLACE(REPLACE(REPLACE(kelas, 'XII', '12'), 'XI', '11'), 'X', '10') = :kelas";
    $params[':kelas'] = $selected_kelas_normal;
}

$sql_absen = "SELECT user_id, nama, kelas, waktu_masuk, waktu_keluar, status 
               FROM absensi $where";
$stmt_absen = $conn->prepare($sql_absen);
$stmt_absen->execute($params);
$absensi_data = $stmt_absen->fetchAll(PDO::FETCH_ASSOC);

$sql_izin = "SELECT nama_siswa AS nama, kelas_siswa AS kelas, jenis_izin, alasan_izin, bukti_izin, status_izin 
             FROM izin 
             WHERE tanggal_izin = :tanggal"
    . (!empty($selected_kelas) ? " AND REPLACE(REPLACE(REPLACE(kelas_siswa, 'XII', '12'), 'XI', '11'), 'X', '10') = :kelas" : "");
$stmt_izin = $conn->prepare($sql_izin);
$stmt_izin->execute($params);
$izin_data = $stmt_izin->fetchAll(PDO::FETCH_ASSOC);
?>
<?php

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Daftar Absensi & Izin per Kelas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .card-header {
            background: linear-gradient(135deg, #0d6efd, #3b82f6);
        }

        .table thead {
            background-color: #e0edff;
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h3 class="text-primary fw-bold">Daftar Absensi & Izin (<?= date('d-m-Y', strtotime($selected_date)) ?>)</h3>
            <a href="homepageadmin.php" class="btn btn-primary">Kembali</a>
        </div>

        <!-- FILTER SECTION -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-4">
                <label for="tanggal" class="form-label fw-bold">Tanggal</label>
                <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= htmlspecialchars($selected_date) ?>">
            </div>
            <div class="col-md-4">
                <label for="kelas" class="form-label fw-bold">Kelas</label>
                <select class="form-select" id="kelas" name="kelas">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($all_kelas as $kelas): ?>
                        <option value="<?= $kelas ?>" <?= $kelas === $selected_kelas ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kelas) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 align-self-end">
                <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
            </div>
        </form>

        <!-- DATA ABSENSI -->
        <div class="card mb-3 shadow-sm">
            <div class="card-header text-white"><strong>Data Absensi</strong></div>
            <div class="card-body">
                <?php if (count($absensi_data) > 0): ?>
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Waktu Masuk</th>
                                <th>Waktu Keluar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1;
                            foreach ($absensi_data as $a): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($a['nama']) ?></td>
                                    <td><?= htmlspecialchars($a['kelas']) ?></td>
                                    <td><?= htmlspecialchars($a['waktu_masuk']) ?></td>
                                    <td><?= htmlspecialchars($a['waktu_keluar'] ?? '-') ?></td>
                                    <td><span class="badge bg-success"><?= htmlspecialchars($a['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted mb-0">Tidak ada data absensi untuk filter ini.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- DATA IZIN -->
        <div class="card shadow-sm">
            <div class="card-header text-white"><strong>Data Izin & Sakit</strong></div>
            <div class="card-body">
                <?php if (count($izin_data) > 0): ?>
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Bukti Izin</th>
                                <th>Alasan Izin</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($izin_data as $i): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($i['nama']) ?></td>
                                    <td><?= htmlspecialchars($i['kelas']) ?></td>
                                    <td><?= htmlspecialchars($i['bukti_izin']) ?></td>
                                    <td>
                                        <!-- Menampilkan keterangan izin dari siswa -->
                                        <?php 
                                        if (!empty($i['alasan_izin'])) {
                                            echo htmlspecialchars($i['alasan_izin']);
                                        } else {
                                            echo "<span class='text-muted'>Tidak ada alasan izin</span>";
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($i['status_izin'] === 'Approved'): ?>
                                            <span class="badge bg-success">Disetujui</span>
                                        <?php elseif ($i['status_izin'] === 'Pending'): ?>
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted mb-0">Tidak ada data izin/sakit untuk filter ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>
