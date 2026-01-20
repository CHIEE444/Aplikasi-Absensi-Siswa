<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

$DB_HOST = "localhost";
$DB_NAME = "absensi_sekolah";
$DB_USER = "root";
$DB_PASS = "";

$conn = new PDO(
  "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8",
  $DB_USER,
  $DB_PASS,
  [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
  ]
);

date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

$class_filter = $_GET['kelas'] ?? '';
$whereClass = '';
$params = [':t' => $today];

if ($class_filter !== '') {
  $whereClass = " AND s.kelas = :kelas ";
  $params[':kelas'] = $class_filter;
}

$rekapSql = "
SELECT
    s.nis,
    s.nama,
    s.kelas,
    CASE
        WHEN a.user_id IS NOT NULL AND a.waktu_masuk IS NOT NULL THEN 'Hadir'
        WHEN i.user_id IS NOT NULL THEN
            CASE
                WHEN LOWER(i.jenis_izin) LIKE '%sakit%' THEN 'Sakit'
                ELSE 'Izin'
            END
        ELSE 'Alfa'
    END AS status,
    CASE
        WHEN a.user_id IS NOT NULL AND a.waktu_masuk IS NOT NULL
            THEN COALESCE(a.waktu_masuk, a.waktu, '-')
        WHEN i.user_id IS NOT NULL
            THEN COALESCE(i.alasan_izin, '-')
        ELSE '-'
    END AS waktu_alasan
FROM siswa s
LEFT JOIN absensi a
    ON a.user_id = s.user_id
    AND DATE(a.tanggal) = :t
LEFT JOIN izin i
    ON i.user_id = s.user_id
    AND DATE(i.tanggal_izin) = :t
WHERE 1=1
{$whereClass}
ORDER BY s.kelas, s.nama
";

$stmt = $conn->prepare($rekapSql);
$stmt->execute($params);
$hadir_today = $stmt->fetchAll();

$stmt7 = $conn->prepare("
    SELECT DATE(tanggal) AS tanggal, COUNT(*) AS total
    FROM absensi
    WHERE waktu_masuk IS NOT NULL
    GROUP BY DATE(tanggal)
    ORDER BY tanggal DESC
    LIMIT 7
");
$stmt7->execute();
$rekap7 = $stmt7->fetchAll();

if (isset($_GET['export'])) {
  $type = $_GET['export'];

  if ($type === 'excel') {
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=rekap_$today.xls");
    echo "<table border='1'>";
    echo "<tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Waktu / Alasan</th></tr>";
    foreach ($hadir_today as $r) {
      echo "<tr>";
      echo "<td>{$r['nis']}</td>";
      echo "<td>{$r['nama']}</td>";
      echo "<td>{$r['kelas']}</td>";
      echo "<td>{$r['status']}</td>";
      echo "<td>{$r['waktu_alasan']}</td>";
      echo "</tr>";
    }
    echo "</table>";
    exit;
  }

  if ($type === 'csv') {
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=rekap_$today.csv");
    $out = fopen('php://output', 'w');
    fputcsv($out, ['NIS', 'Nama', 'Kelas', 'Status', 'Waktu / Alasan']);
    foreach ($hadir_today as $r) {
      fputcsv($out, [
        $r['nis'],
        $r['nama'],
        $r['kelas'],
        $r['status'],
        $r['waktu_alasan']
      ]);
    }
    fclose($out);
    exit;
  }
}

?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Backup & Rekap Absensi (Admin)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: sans-serif;
      background: #f7f7f7;
      margin: 0;
      padding: 0;
    }

    .topbar {
      background: #007bff;
      color: white;
      padding: 12px;
      display: flex;
      align-items: center;
    }

    .container {
      padding: 16px;
    }

    .grid {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .card {
      background: white;
      border-radius: 8px;
      padding: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .card.large {
      flex: 2;
      min-width: 400px;
    }

    .card.side {
      flex: 1;
      min-width: 260px;
      max-height: 700px;
      overflow: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 8px;
    }

    table th,
    table td {
      border: 1px solid #ccc;
      padding: 6px;
      text-align: left;
      font-size: 14px;
    }

    .badge {
      padding: 2px 6px;
      border-radius: 4px;
      color: white;
      font-size: 12px;
    }

    .badge.hadir {
      background: green;
    }

    .badge.izin {
      background: orange;
    }

    .badge.sakit {
      background: red;
    }

    .badge.alfa {
      background: #666;
    }

    .btn {
      padding: 6px 12px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      margin: 2px;
    }

    .btn.primary {
      background: #007bff;
      color: white;
    }

    .btn.ghost {
      background: transparent;
      border: 1px solid #007bff;
      color: #007bff;
    }

    .center {
      text-align: center;
    }

    .right {
      text-align: right;
    }

    .muted {
      color: #888;
    }
  </style>
</head>

<body>
  <div class="topbar">
    <a class="btn-back" href="homepageadmin.php" style="color:white;text-decoration:none;margin-right:12px;">
      <i class="bi bi-arrow-left"></i> Beranda
    </a>
    <div style="font-weight:700;font-size:18px;color:white">Backup Absensi & Rekap (Admin)</div>
    <div style="margin-left:auto;color:white;font-weight:600">
      Tanggal: <?= date('d M Y', strtotime($today)) ?>
    </div>
  </div>

  <div class="container">
    <div class="grid">
      <!-- Left: Rekap Hari Ini -->
      <div class="card large">
        <h2>Rekap Kehadiran Hari Ini</h2>
        <div style="margin-bottom:8px;">
          Total siswa ditampilkan: <strong><?= count($hadir_today) ?></strong>
        </div>

        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
          <a class="btn primary" href="?export=excel&mode=rekap<?= $class_filter ? '&kelas=' . urlencode($class_filter) : '' ?>">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
          <a class="btn ghost" href="?export=csv&mode=rekap<?= $class_filter ? '&kelas=' . urlencode($class_filter) : '' ?>">
            <i class="bi bi-file-earmark-csv"></i> CSV
          </a>
          <div style="flex:1"></div>
          <label class="muted">Filter kelas:</label>
          <select onchange="location.href='?kelas='+encodeURIComponent(this.value)">
            <option value="">Semua Kelas</option>
            <?php foreach ($kelas_list as $k): ?>
              <option value="<?= htmlspecialchars($k) ?>" <?= ($k === $class_filter) ? 'selected' : '' ?>>
                <?= htmlspecialchars($k) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <table>
          <thead>
            <tr>
              <th>NIS</th>
              <th>Nama</th>
              <th>Kelas</th>
              <th>Status</th>
              <th>Waktu / Alasan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($hadir_today)): ?>
              <tr>
                <td colspan="5" class="center muted">Belum ada data untuk hari ini.</td>
              </tr>
              <?php else: foreach ($hadir_today as $r):
                $s = strtolower($r['status'] ?? '');
                $badge = 'alfa';
                if (strpos($s, 'sakit') !== false) $badge = 'sakit';
                elseif (strpos($s, 'izin') !== false) $badge = 'izin';
                elseif (strpos($s, 'hadir') !== false) $badge = 'hadir';
              ?>
                <tr data-kelas="<?= htmlspecialchars($r['kelas']) ?>">
                  <td><?= htmlspecialchars($r['nis']) ?></td>
                  <td><?= htmlspecialchars($r['nama']) ?></td>
                  <td><?= htmlspecialchars($r['kelas']) ?></td>
                  <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                  <td><?= htmlspecialchars($r['waktu_alasan']) ?></td>
                </tr>
            <?php endforeach;
            endif; ?>
          </tbody>
        </table>

        <hr style="margin:12px 0;">
        <h4>Rekap 7 Hari Terakhir (Hadir saja)</h4>
        <table>
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Jumlah Hadir</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rekap7)): ?>
              <tr>
                <td colspan="2" class="center muted">Tidak ada data</td>
              </tr>
              <?php else: foreach ($rekap7 as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['tanggal']) ?></td>
                  <td class="right"><?= htmlspecialchars($r['total']) ?></td>
                </tr>
            <?php endforeach;
            endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Right: Izin & Backup -->
      <div class="card side">
        <h3>Daftar Izin (Hari Ini)</h3>
        <div style="max-height:220px; overflow:auto;">
          <table>
            <thead>
              <tr>
                <th>NIS</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Jenis</th>
                <th>Alasan</th>
                <th>Tanggal</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($izin_today)): ?>
                <tr>
                  <td colspan="7" class="center muted">Tidak ada permohonan izin hari ini.</td>
                </tr>
                <?php else: foreach ($izin_today as $iz): ?>
                  <tr data-kelas="<?= htmlspecialchars($iz['kelas']) ?>">
                    <td><?= htmlspecialchars($iz['nis']) ?></td>
                    <td><?= htmlspecialchars($iz['nama']) ?></td>
                    <td><?= htmlspecialchars($iz['kelas']) ?></td>
                    <td><?= htmlspecialchars($iz['jenis_izin']) ?></td>
                    <td><?= htmlspecialchars($iz['alasan']) ?></td>
                    <td><?= htmlspecialchars($iz['tanggal']) ?></td>
                    <td><?= htmlspecialchars($iz['status_izin'] ?? '') ?></td>
                  </tr>
              <?php endforeach;
              endif; ?>
            </tbody>
          </table>
        </div>

        <hr style="margin:12px 0;">
        <h3>Backup Absensi (Tanggal <?= htmlspecialchars($today) ?>)</h3>
        <?php if (!empty($backup_error ?? '')): ?>
          <div style="padding:8px;border-radius:6px;background:#fff3cd;color:#856404;margin-bottom:8px;">
            <?= htmlspecialchars($backup_error) ?>
          </div>
        <?php endif; ?>

        <div style="margin-bottom:8px;">
          <a class="btn primary" href="?export=excel&mode=backup<?= $class_filter ? '&kelas=' . urlencode($class_filter) : '' ?>">Export Backup Excel</a>
          <a class="btn ghost" href="?export=csv&mode=backup<?= $class_filter ? '&kelas=' . urlencode($class_filter) : '' ?>">Export Backup CSV</a>
        </div>

        <div style="max-height:220px; overflow:auto;">
          <table>
            <thead>
              <tr>
                <th>NIS</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Status</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($data_backup)): ?>
                <tr>
                  <td colspan="7" class="center muted">Tidak ada backup untuk tanggal ini.</td>
                </tr>
                <?php else: foreach ($data_backup as $b): ?>
                  <tr>
                    <td><?= htmlspecialchars($b['nis']) ?></td>
                    <td><?= htmlspecialchars($b['nama']) ?></td>
                    <td><?= htmlspecialchars($b['kelas']) ?></td>
                    <td><?= htmlspecialchars($b['waktu_masuk']) ?></td>
                    <td><?= htmlspecialchars($b['waktu_keluar']) ?></td>
                    <td><?= htmlspecialchars($b['status']) ?></td>
                    <td><?= htmlspecialchars($b['keterangan']) ?></td>
                  </tr>
              <?php endforeach;
              endif; ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</body>

</html>