<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

//SESSION START
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start([
    'cookie_lifetime' => 86400,
    'cookie_path' => '/',
  ]);
}

//KONEKSI DATABASE 
require_once '../Connect/config.php';

if (!isset($conn) || !($conn instanceof PDO)) {
  die('Database connection error: pastikan $conn adalah instance PDO.');
}

// Pastikan PDO melempar exception
try {
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
  // lanjutkan walau gagal set attribute
}

// ====== LOGOUT ======
if (isset($_GET['logout'])) {
  session_unset();
  session_destroy();
  header('Location: loginsis_guru.php');
  exit;
}

//CEK LOGIN
if (!isset($_SESSION['user_id'])) {
  header('Location: loginsis_guru.php');
  exit;
}

// Helper: JS alert
function js_alert($msg, $redirect = null)
{
  $m = addslashes($msg);
  echo "<script>alert('{$m}');";
  if ($redirect) echo "window.location.href='{$redirect}';";
  echo "</script>";
}

//
// HANDLE UPLOAD FOTO (AJAX or normal POST works)
//
if (isset($_POST['upload_foto']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
  // Accept either normal post or AJAX (we'll handle file same way)
  if (!empty($_FILES['foto_baru']['name'])) {

    // server folder: project root /uploads/
    $uploadDirServer = realpath(__DIR__ . '/../uploads/');
    if (!$uploadDirServer) {
      if (!mkdir(__DIR__ . '/../uploads/', 0777, true) && !is_dir(__DIR__ . '/../uploads/')) {
        // cannot create uploads folder
        $resp = ['ok' => false, 'msg' => 'Gagal membuat folder uploads. Periksa permission.'];
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
          header('Content-Type: application/json');
          echo json_encode($resp);
          exit;
        } else {
          js_alert($resp['msg']);
        }
      }
      $uploadDirServer = realpath(__DIR__ . '/../uploads/');
    }

    $originalName = basename($_FILES['foto_baru']['name']);
    $safeName = time() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
    $targetServerPath = $uploadDirServer . DIRECTORY_SEPARATOR . $safeName;
    $targetRelativePath = 'uploads/' . $safeName; // saved in DB

    // move upload
    if (move_uploaded_file($_FILES['foto_baru']['tmp_name'], $targetServerPath)) {
      // ensure foto column exists (try to add if not)
      try {
        $check = $conn->prepare("
          SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'login'
            AND COLUMN_NAME = 'foto'
        ");
        $check->execute();
        $exists = (bool)$check->fetchColumn();
        if (!$exists) {
          // try to alter
          $conn->exec("ALTER TABLE login ADD foto VARCHAR(255) NULL");
        }
      } catch (Exception $e) {
        // ignore: lack of permission to ALTER
      }

      try {
        $stmtUpdate = $conn->prepare("UPDATE login SET foto = :foto WHERE user_id = :user_id");
        $stmtUpdate->execute([
          ':foto' => $targetRelativePath,
          ':user_id' => $_SESSION['user_id']
        ]);
        // respond
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
          header('Content-Type: application/json');
          echo json_encode(['ok' => true, 'msg' => 'Upload sukses']);
          exit;
        } else {
          js_alert('Upload foto berhasil!', $_SERVER['REQUEST_URI']);
        }
      } catch (Exception $e) {
        // rollback file if db failed
        if (file_exists($targetServerPath)) @unlink($targetServerPath);
        $msg = 'Gagal menyimpan info foto ke DB: ' . $e->getMessage();
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
          header('Content-Type: application/json');
          echo json_encode(['ok' => false, 'msg' => $msg]);
          exit;
        } else {
          js_alert($msg);
        }
      }
    } else {
      $msg = 'Upload gagal: tidak dapat memindahkan file. Periksa permission folder.';
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'msg' => $msg]);
        exit;
      } else {
        js_alert($msg);
      }
    }
  } else {
    $msg = 'Silakan pilih file foto terlebih dahulu.';
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
      header('Content-Type: application/json');
      echo json_encode(['ok' => false, 'msg' => $msg]);
      exit;
    } else {
      js_alert($msg);
    }
  }
}

// ====== AMBIL DATA USER ======
try {
  $stmt = $conn->prepare("SELECT * FROM login WHERE user_id = :user_id LIMIT 1");
  $stmt->execute([':user_id' => $_SESSION['user_id']]);
  $data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  die('DB Error: ' . $e->getMessage());
}

if (!$data) {
  $data = [
    'user_id' => $_SESSION['user_id'],
    'nama' => $_SESSION['nama'] ?? 'Belum Login',
    'kelas' => $_SESSION['kelas'] ?? '-',
    'email' => '-',
    'foto' => '' // will fallback to default
  ];
}

// compute foto path for browser: DB stores 'uploads/file.jpg' -> we serve '../uploads/file.jpg' from LayoutSiswa
$foto = (!empty($data['foto']) && file_exists(__DIR__ . '/../' . $data['foto'])) ? '../' . $data['foto'] : 'assets/img/default-avatar.png';

// ====== FILTER PERIODE (GET param) ======
$filter = $_GET['filter'] ?? 'month'; // options: today, week, month
$today = date('Y-m-d');
if ($filter === 'today') {
  $startDate = $today;
  $endDate = $today;
} elseif ($filter === 'week') {
  $startDate = date('Y-m-d', strtotime('monday this week'));
  $endDate = date('Y-m-d');
} else {
  $startDate = date('Y-m-01');
  $endDate = date('Y-m-t');
}

// ====== STATUS KEHADIRAN HARI INI ======
try {
  $tanggalHariIni = date('Y-m-d');
  $stmtAbsen = $conn->prepare("SELECT * FROM absensi WHERE nama = :nama AND kelas = :kelas AND tanggal = :tanggal");
  $stmtAbsen->execute([':nama' => $data['nama'], ':kelas' => $data['kelas'], ':tanggal' => $tanggalHariIni]);
  $absen = $stmtAbsen->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $absen = false;
}

// ====== RIWAYAT & CHART ======
try {
  $stmtRiwayat = $conn->prepare("SELECT tanggal, status FROM absensi WHERE nama = :nama AND kelas = :kelas AND tanggal BETWEEN :start AND :end ORDER BY tanggal DESC");
  $stmtRiwayat->execute([':nama' => $data['nama'], ':kelas' => $data['kelas'], ':start' => $startDate, ':end' => $endDate]);
  $riwayat = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $riwayat = [];
}

try {
  $stmtCounts = $conn->prepare("SELECT status, COUNT(*) AS cnt FROM absensi WHERE nama = :nama AND kelas = :kelas AND tanggal BETWEEN :start AND :end GROUP BY status");
  $stmtCounts->execute([':nama' => $data['nama'], ':kelas' => $data['kelas'], ':start' => $startDate, ':end' => $endDate]);
  $rows = $stmtCounts->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $rows = [];
}

$categories = ['hadir' => 0, 'pulang' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'lainnya' => 0];
foreach ($rows as $r) {
  $s = strtolower($r['status']);
  if (isset($categories[$s])) $categories[$s] = (int)$r['cnt'];
  else $categories['lainnya'] += (int)$r['cnt'];
}

$chartLabels = ['Hadir', 'Pulang', 'Izin', 'Sakit', 'Alfa', 'Lainnya'];
$chartData = [$categories['hadir'], $categories['pulang'], $categories['izin'], $categories['sakit'], $categories['alfa'], $categories['lainnya']];

$statusColor = function ($s) {
  $s = strtolower($s);
  return match ($s) {
    'masuk', 'hadir' => 'text-green-700 bg-green-100',
    'pulang' => 'text-blue-700 bg-blue-100',
    'izin' => 'text-yellow-700 bg-yellow-100',
    'sakit', 'alfa' => 'text-red-700 bg-red-100',
    default => 'text-gray-700 bg-gray-100'
  };
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Profil Siswa</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* avatar circle + glow */
    .avatar-wrap {
      width: 96px;
      height: 96px;
      border-radius: 9999px;
      overflow: hidden;
      box-shadow: 0 6px 20px rgba(59, 130, 246, 0.18);
      border: 4px solid rgba(255, 255, 255, 0.9);
    }

    .avatar-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    /* preview crop area */
    .crop-area {
      width: 320px;
      height: 320px;
      border-radius: 50%;
      overflow: hidden;
      position: relative;
      touch-action: none;
      background: #fafafa;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .crop-area img {
      position: absolute;
      top: 0;
      left: 0;
      transform-origin: center center;
      user-select: none;
      -webkit-user-drag: none;
    }

    /* dark mode */
    .dark body {
      background: #0f172a;
      color: #e6eef8;
    }

    .dark .bg-white {
      background: #0b1220;
      color: #e6eef8;
    }

    /* small responsive */
    @media (max-width:768px) {
      .crop-area {
        width: 260px;
        height: 260px;
      }
    }
  </style>
</head>

<body class="bg-gray-100 pb-8">

  <!-- HEADER -->
  <div class="relative bg-gradient-to-r from-blue-500 to-indigo-600 py-8 flex flex-col items-center text-white">
    <!-- subtle decorative blurred circle -->
    <div style="position:absolute;left:10%;top:0;width:300px;height:300px;border-radius:50%;filter:blur(40px);opacity:0.12;background:radial-gradient(circle at center,#ffffff,#7dd3fc);pointer-events:none;"></div>

    <div class="avatar-wrap">
      <img id="profileAvatar" src="<?php echo htmlspecialchars($foto); ?>"
        onerror="this.onerror=null;this.src='assets/img/default-avatar.png';" alt="Foto Profil">
    </div>

    <button onclick="openFotoModal()" class="mt-3 px-4 py-1 bg-white text-blue-600 rounded-lg text-sm font-semibold">
      Ganti Foto Profil
    </button>

    <h1 class="mt-2 text-2xl font-bold"><?= htmlspecialchars($data['nama']); ?></h1>
    <p class="text-sm font-light opacity-80"><?= htmlspecialchars($data['kelas']); ?></p>
  </div>

  <div class="px-6 mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- kiri -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl p-4 mb-4">
        <h2 class="text-lg font-semibold text-gray-700 mb-2">Informasi Pribadi</h2>
        <p class="text-xs text-gray-500">NIS</p>
        <p class="text-sm font-medium text-gray-800 mb-2"><?= htmlspecialchars($data['user_id']); ?></p>
        <p class="text-xs text-gray-500">Kelas</p>
        <p class="text-sm font-medium text-gray-800 mb-2"><?= htmlspecialchars($data['kelas']); ?></p>
        <p class="text-xs text-gray-500">Email</p>
        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($data['email']); ?></p>
      </div>

      <div class="bg-white rounded-2xl p-4 mb-4">
        <h2 class="text-lg font-semibold text-gray-700 mb-2">Status Hari Ini</h2>
        <div class="p-2 rounded-lg bg-blue-50 text-blue-700 text-center">
          <?php
          if (!$absen) {
            echo "<p class='text-sm text-red-500 font-medium'>Belum absen masuk</p>";
          } else {
            $s = strtolower($absen['status']);
            if ($s === 'masuk' || $s === 'hadir') echo "<p class='text-sm text-green-600 font-medium'>Hadir</p>";
            elseif ($s === 'pulang') echo "<p class='text-sm text-gray-600 font-medium'>Sudah pulang</p>";
            else echo "<p class='text-sm text-blue-600 font-medium'>" . htmlspecialchars($absen['status']) . "</p>";
          }
          ?>
        </div>
      </div>
    </div>

    <!-- tengah & kanan -->
    <div class="lg:col-span-2">
      <div class="bg-white rounded-2xl p-4 mb-4">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-semibold text-gray-700 mb-2">Statistik Kehadiran</h2>
          <div class="flex gap-2">
            <button onclick="changeFilter('today')" class="px-3 py-1 rounded-md text-sm <?= $filter === 'today' ? 'bg-blue-600 text-white' : 'bg-gray-100' ?>">Hari Ini</button>
            <button onclick="changeFilter('week')" class="px-3 py-1 rounded-md text-sm <?= $filter === 'week' ? 'bg-blue-600 text-white' : 'bg-gray-100' ?>">Minggu Ini</button>
            <button onclick="changeFilter('month')" class="px-3 py-1 rounded-md text-sm <?= $filter === 'month' ? 'bg-blue-600 text-white' : 'bg-gray-100' ?>">Bulan Ini</button>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
          <div>
            <canvas id="attendanceChart" width="400" height="300"></canvas>
          </div>
          <div>
            <div class="space-y-2">
              <?php
              foreach ($chartLabels as $i => $label) {
                $count = $chartData[$i] ?? 0;
                $bg = match ($label) {
                  'Hadir' => 'bg-green-100 text-green-800',
                  'Pulang' => 'bg-blue-100 text-blue-800',
                  'Izin' => 'bg-yellow-100 text-yellow-800',
                  'Sakit' => 'bg-red-100 text-red-800',
                  'Alfa' => 'bg-red-100 text-red-800',
                  default => 'bg-gray-100 text-gray-800'
                };
                echo "<div class='flex items-center justify-between p-2 rounded-lg border'>
                          <div class='flex items-center gap-3'>
                            <div class='w-3 h-3 rounded-full $bg'></div>
                            <div class='text-sm font-medium'>{$label}</div>
                          </div>
                          <div class='text-sm'>{$count}</div>
                        </div>";
              }
              ?>
              <p class="text-xs text-gray-500 mt-2">Periode: <strong><?= ucfirst($filter) ?></strong> (<?= $startDate ?> - <?= $endDate ?>)</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Riwayat -->
      <div class="bg-white rounded-2xl p-4 mb-4">
        <h2 class="text-lg font-semibold text-gray-700 mb-2">Riwayat Absensi (<?= ucfirst($filter) ?>)</h2>
        <div class="max-h-64 overflow-y-auto rounded-lg p-2 bg-gray-50 shadow-inner">
          <?php
          if (!$riwayat) {
            echo "<p class='text-center text-gray-500 text-sm'>Belum ada absensi pada periode ini.</p>";
          } else {
            foreach ($riwayat as $row) {
              $tgl = date("d M Y", strtotime($row['tanggal']));
              $status = htmlspecialchars($row['status']);
              $badge = $statusColor($row['status']);
              echo "
                  <div class='flex items-center justify-between border-b py-2'>
                    <div>
                      <p class='text-sm font-medium text-gray-800'>{$tgl}</p>
                      <p class='text-xs text-gray-500'>Siswa: " . htmlspecialchars($data['nama']) . "</p>
                    </div>
                    <div class='px-3 py-1 rounded-full text-xs font-semibold {$badge}'>{$status}</div>
                  </div>
                ";
            }
          }
          ?>
        </div>
      </div>

      <!-- PENGATURAN (PALING BAWAH) -->
      <div class="bg-white rounded-2xl p-4 mt-6 mb-8">
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-semibold text-gray-700 mb-2">Pengaturan</h2>
          <div>
            <button id="darkToggle" class="px-3 py-1 bg-gray-100 rounded text-sm">Toggle Dark</button>
          </div>
        </div>

        <ul class="mt-3">
          <li class="flex items-center py-2 border-b cursor-pointer" onclick="alert('Aplikasi Absensi Versi 1.0.0')">
            <span class="text-sm font-medium text-gray-700">Tentang Aplikasi</span>
          </li>
          <li class="flex items-center py-2 cursor-pointer text-red-500 font-medium" onclick="window.location.href='?logout=true'">
            Logout
          </li>
          <li class="flex items-center py-2 cursor-pointer text-blue-500 font-medium">
            <a href="../Connect/homePage.php">← Kembali ke Beranda</a>
          </li>
        </ul>
      </div>

    </div>
  </div>

  <!-- MODAL UPLOAD FOTO (with pan+zoom crop) -->
  <div id="fotoModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white p-6 rounded-xl w-[90%] max-w-2xl relative">
      <h2 class="text-lg font-semibold text-gray-700 mb-3 text-center">Ganti Foto Profil (Crop & Zoom)</h2>

      <div class="flex flex-col md:flex-row gap-4 items-center justify-center">
        <!-- crop preview circular -->
        <div class="crop-area" id="cropArea">
          <img id="cropImage" src="" alt="preview">
        </div>

        <div class="w-full max-w-xs">
          <label class="block text-xs text-gray-500 mb-1">Pilih gambar</label>
          <input type="file" id="fileInput" accept="image/*" class="block w-full text-sm border rounded p-2">

          <label class="block text-xs text-gray-500 mt-3 mb-1">Zoom</label>
          <input type="range" id="zoomRange" min="1" max="3" step="0.01" value="1" class="w-full">

          <div id="previewInfo" class="text-xs text-gray-500 mt-2">Drag untuk memindahkan gambar, atur zoom untuk crop.</div>

          <div class="flex gap-2 mt-4">
            <button id="cancelBtn" class="px-4 py-2 bg-gray-300 rounded">Batal</button>
            <button id="uploadBtn" class="px-4 py-2 bg-blue-600 text-white rounded">Upload</button>
          </div>

          <div id="loading" class="hidden mt-3 text-center">
            <div class="border-4 border-blue-400 border-t-transparent rounded-full w-8 h-8 animate-spin mx-auto"></div>
            <p class="text-sm mt-2 text-blue-600">Mengupload...</p>
          </div>
        </div>
      </div>

    </div>
  </div>

  <script>
    // FILTER
    function changeFilter(f) {
      const url = new URL(window.location.href);
      url.searchParams.set('filter', f);
      window.location.href = url.toString();
    }

    // Chart
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    const chartData = <?php echo json_encode($chartData, JSON_NUMERIC_CHECK); ?>;
    new Chart(ctx, {
      type: 'pie',
      data: {
        labels: <?php echo json_encode($chartLabels); ?>,
        datasets: [{
          data: chartData,
          backgroundColor: ['rgba(34,197,94,0.9)', 'rgba(59,130,246,0.9)', 'rgba(234,179,8,0.9)', 'rgba(239,68,68,0.9)', 'rgba(220,38,38,0.9)', 'rgba(107,114,128,0.9)'],
          borderWidth: 0
        }]
      },
      options: {
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });

    // DARK MODE
    const darkToggle = document.getElementById('darkToggle');

    function applyDark(v) {
      if (v) document.documentElement.classList.add('dark');
      else document.documentElement.classList.remove('dark');
      localStorage.setItem('darkMode', v ? '1' : '0');
    }
    darkToggle.addEventListener('click', () => {
      applyDark(localStorage.getItem('darkMode') !== '1');
    });
    // load preference
    applyDark(localStorage.getItem('darkMode') === '1');

    // ==== CROP + PAN + ZOOM LOGIC ====
    const fotoModal = document.getElementById('fotoModal');
    const cropArea = document.getElementById('cropArea');
    const cropImage = document.getElementById('cropImage');
    const fileInput = document.getElementById('fileInput');
    const zoomRange = document.getElementById('zoomRange');
    const cancelBtn = document.getElementById('cancelBtn');
    const uploadBtn = document.getElementById('uploadBtn');
    const loadingEl = document.getElementById('loading');

    let imgNaturalWidth = 0,
      imgNaturalHeight = 0;
    let pos = {
        x: 0,
        y: 0
      },
      lastPos = {
        x: 0,
        y: 0
      };
    let dragging = false;
    let scale = 1;

    // open modal
    function openFotoModal() {
      fotoModal.classList.remove('hidden');
      // reset
      cropImage.src = '';
      cropImage.style.transform = '';
      pos = {
        x: 0,
        y: 0
      };
      lastPos = {
        x: 0,
        y: 0
      };
      scale = 1;
      zoomRange.value = 1;
    }

    // close modal
    function closeFotoModal() {
      fotoModal.classList.add('hidden');
    }
    document.querySelector('button[onclick="openFotoModal()"]').addEventListener('click', openFotoModal);
    cancelBtn.addEventListener('click', closeFotoModal);

    // load file into cropImage
    fileInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function(ev) {
        cropImage.src = ev.target.result;
        cropImage.onload = function() {
          imgNaturalWidth = cropImage.naturalWidth;
          imgNaturalHeight = cropImage.naturalHeight;
          // reset transforms
          pos = {
            x: 0,
            y: 0
          };
          lastPos = {
            x: 0,
            y: 0
          };
          scale = 1;
          zoomRange.value = 1;
          cropImage.style.transform = `translate(0px,0px) scale(1)`;
        }
      };
      reader.readAsDataURL(file);
    });

    // pointer events for pan (works for touch & mouse)
    cropArea.addEventListener('pointerdown', (e) => {
      if (!cropImage.src) return;
      dragging = true;
      cropArea.setPointerCapture(e.pointerId);
      lastPos = {
        x: e.clientX,
        y: e.clientY
      };
    });
    cropArea.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - lastPos.x;
      const dy = e.clientY - lastPos.y;
      lastPos = {
        x: e.clientX,
        y: e.clientY
      };
      pos.x += dx;
      pos.y += dy;
      cropImage.style.transform = `translate(${pos.x}px, ${pos.y}px) scale(${scale})`;
    });
    cropArea.addEventListener('pointerup', (e) => {
      dragging = false;
    });
    cropArea.addEventListener('pointerleave', (e) => {
      dragging = false;
    });

    // zoom
    zoomRange.addEventListener('input', () => {
      scale = zoomRange.value;
      cropImage.style.transform = `translate(${pos.x}px, ${pos.y}px) scale(${scale})`;
    });

    // create blob from canvas crop
    async function getCroppedBlob(size = 600) {
      // canvas is square (size x size)
      const canvas = document.createElement('canvas');
      canvas.width = size;
      canvas.height = size;
      const ctx = canvas.getContext('2d');

      // draw white bg transparent to avoid black edges (optional)
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);

      // compute the transform we applied in DOM to image relative to crop area center
      // cropArea is square and image is positioned absolute; we'll compute scale & translation
      const areaRect = cropArea.getBoundingClientRect();
      const imgRect = cropImage.getBoundingClientRect();

      // image drawn size in canvas should reflect naturalSize * scale
      const drawWidth = imgNaturalWidth * scale;
      const drawHeight = imgNaturalHeight * scale;

      // compute offset between image's top-left in screen and area's top-left
      const offsetX = imgRect.left - areaRect.left;
      const offsetY = imgRect.top - areaRect.top;
      const factor = canvas.width / areaRect.width;

      // compute destination x,y (in canvas) where image's top-left should be
      const dx = offsetX * factor;
      const dy = offsetY * factor;
      const dw = imgRect.width * factor;
      const dh = imgRect.height * factor;

      // draw image (we need an Image object)
      const image = new Image();
      image.crossOrigin = "anonymous";
      image.src = cropImage.src;
      await new Promise((res) => image.onload = res);

      // draw scaled image at negative dx,dy so that the circular area corresponds to canvas center
      ctx.drawImage(image, -dx, -dy, dw, dh);

      // create circular mask to make it circle (for preview only, but server can get square; we will export png with transparent corners)
      const mask = document.createElement('canvas');
      mask.width = canvas.width;
      mask.height = canvas.height;
      const mctx = mask.getContext('2d');
      mctx.fillStyle = '#000';
      mctx.fillRect(0, 0, mask.width, mask.height);
      mctx.globalCompositeOperation = 'destination-out';
      mctx.beginPath();
      mctx.arc(mask.width / 2, mask.height / 2, mask.width / 2, 0, Math.PI * 2);
      mctx.fill();

      // apply mask to main canvas (clip)
      ctx.globalCompositeOperation = 'destination-out';
      ctx.drawImage(mask, 0, 0);

      // convert to blob (png to preserve transparency)
      return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), 'image/png', 0.95);
      });
    }

    // UPLOAD flow (AJAX)
    uploadBtn.addEventListener('click', async () => {
      if (!cropImage.src) {
        alert('Pilih gambar terlebih dahulu');
        return;
      }
      loadingEl.classList.remove('hidden');
      uploadBtn.disabled = true;
      cancelBtn.disabled = true;

      try {
        const blob = await getCroppedBlob(800);
        // create formdata
        const fd = new FormData();
        const filename = 'profile_' + Date.now() + '.png';
        fd.append('foto_baru', blob, filename);
        fd.append('upload_foto', '1');

        const res = await fetch(window.location.href, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
        const data = await res.json();
        if (data && data.ok) {
          // reload page to reflect new avatar
          location.reload();
        } else {
          alert((data && data.msg) ? data.msg : 'Upload gagal');
          loadingEl.classList.add('hidden');
          uploadBtn.disabled = false;
          cancelBtn.disabled = false;
        }
      } catch (err) {
        console.error(err);
        alert('Terjadi kesalahan saat memproses gambar.');
        loadingEl.classList.add('hidden');
        uploadBtn.disabled = false;
        cancelBtn.disabled = false;
      }
    });

    // allow Esc to close modal
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !fotoModal.classList.contains('hidden')) {
        closeFotoModal();
      }
    });
  </script>

</body>

</html>