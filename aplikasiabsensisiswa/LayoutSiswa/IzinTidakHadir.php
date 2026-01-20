<?php
session_start();
require_once '../Connect/config.php';

$pesan_sukses = "";
$pesan_error = "";
$izin_terakhir = "";

if (isset($_SESSION['pesan_sukses'])) {
  $pesan_sukses = $_SESSION['pesan_sukses'];
  unset($_SESSION['pesan_sukses']);
}

$id_nis = trim($_POST['nis_siswa'] ?? '');
$nama = trim($_POST['nama'] ?? '');
$kelas = trim($_POST['kelas'] ?? '');
$tanggal_izin = $_POST['tanggal'] ?? '';
$alasan = trim($_POST['alasan'] ?? '');
$jenis_izin = trim($_POST['jenis_izin'] ?? '');

function get_latest_izin_status($conn, $nis)
{
  if (empty($nis) || !is_numeric($nis)) return null;
  try {
    $stmt_check = $conn->prepare("
      SELECT tanggal_izin, jenis_izin, status_izin
      FROM izin
      WHERE id_nis = :nis
      ORDER BY id_izin DESC
      LIMIT 1
    ");
    $stmt_check->bindParam(':nis', $nis, PDO::PARAM_INT);
    $stmt_check->execute();
    return $stmt_check->fetch(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    return null;
  }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_izin'])) {

  if (empty($id_nis) || !is_numeric($id_nis)) {
    $pesan_error = "NIS Siswa wajib diisi dengan angka yang valid.";
  } elseif (empty($jenis_izin)) {
    $pesan_error = "Harap pilih Jenis Izin (Sakit/Izin).";
  }

  $bukti_filename = null;
  $target_dir = "uploads/bukti_izin/";

  if (isset($_FILES["bukti"]) && $_FILES["bukti"]["error"] == 0 && empty($pesan_error)) {
    $file_info = pathinfo($_FILES["bukti"]["name"]);
    $ekstensi = strtolower($file_info['extension']);
    $nama_file_unik = uniqid("bukti_") . "." . $ekstensi;
    $target_file = $target_dir . $nama_file_unik;

    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png', 'gif', 'pdf'])) {
      $pesan_error = "Hanya file JPG, JPEG, PNG, GIF, dan PDF yang diizinkan.";
    } else {
      if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
      if (!move_uploaded_file($_FILES["bukti"]["tmp_name"], $target_file)) {
        $pesan_error = "Gagal mengunggah file bukti.";
      } else {
        $bukti_filename = $nama_file_unik;
      }
    }
  }

  if (empty($pesan_error)) {
    try {
      $sql = "INSERT INTO izin 
              (user_id, tanggal_izin, alasan_izin, jenis_izin, status_izin, nama_siswa, kelas_siswa, bukti_izin) 
              VALUES 
              (:nis, :tanggal, :alasan, :jenis, 'Pending', :nama, :kelas, :bukti)";
      $stmt = $conn->prepare($sql);
      $stmt->bindParam(':nis', $id_nis, PDO::PARAM_INT);
      $stmt->bindParam(':tanggal', $tanggal_izin);
      $stmt->bindParam(':alasan', $alasan);
      $stmt->bindParam(':jenis', $jenis_izin);
      $stmt->bindParam(':nama', $nama);
      $stmt->bindParam(':kelas', $kelas);
      $stmt->bindParam(':bukti', $bukti_filename);

      if ($stmt->execute()) {
        $_SESSION['pesan_sukses'] = "Pengajuan berhasil dikirim! Status: <b>Pending</b>. Cek status di atas formulir.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
      } else {
        $error_info = $stmt->errorInfo();
        $pesan_error = "Error saat menyimpan data: " . $error_info[2];
      }
    } catch (PDOException $e) {
      $pesan_error = "Kesalahan database: " . $e->getMessage();
    }
  }
}

if (!empty($id_nis)) {
  $izin_terakhir = get_latest_izin_status($conn, $id_nis);
  if ($izin_terakhir) {
    switch ($izin_terakhir['status_izin']) {
      case 'Approved':
        $pesan_sukses = "Permintaan izin Anda sudah <b>disetujui</b>";
        break;
      case 'Rejected':
        $pesan_error = "Permintaan izin Anda <b>ditolak</b>";
        break;
      case 'Pending':
        $pesan_sukses = "Pengajuan masih menunggu persetujuan";
        break;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Form Izin Tidak Hadir</title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
  <style>
    body {
      font-family: "Poppins", -apple-system, BlinkMacSystemFont, sans-serif;
      background: linear-gradient(135deg, #4fd0d9 0%, #007bff 100%);
      margin: 0;
      padding: 20px;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    .container {
      background: #fff;
      padding: 30px;
      border-radius: 15px;
      max-width: 550px;
      width: 100%;
      box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.3);
    }

    h2 {
      text-align: center;
      margin-bottom: 25px;
      color: #333;
      font-weight: 700;
    }

    .status-box {
      padding: 15px;
      border-radius: 10px;
      text-align: center;
      font-weight: 600;
      margin-bottom: 20px;
      border: 2px solid;
    }

    .status-Pending {
      background: #fff3cd;
      color: #856404;
      border-color: #ffeeba;
    }

    .status-Approved {
      background: #d4edda;
      color: #155724;
      border-color: #c3e6cb;
    }

    .status-Rejected {
      background: #f8d7da;
      color: #721c24;
      border-color: #f5c6cb;
    }

    label {
      font-weight: 600;
      display: block;
      margin-top: 12px;
      margin-bottom: 6px;
      color: #555;
    }

    input,
    textarea {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 2px solid #e0e0e0;
      border-radius: 8px;
      font-size: 14px;
      transition: border-color 0.3s;
    }

    select.form-select {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 2px solid #e0e0e0;
      border-radius: 8px;
      font-size: 14px;
      transition: border-color 0.3s;
    }

    input:focus,
    textarea:focus {
      outline: none;
      border-color: #007bff;
    }

    textarea {
      resize: none;
      height: 100px;
      font-family: inherit;
    }

    .file-input-wrapper {
      position: relative;
      margin-bottom: 15px;
    }

    input[type="file"] {
      padding: 10px;
      cursor: pointer;
    }

    .file-name {
      margin-top: 5px;
      font-size: 13px;
      color: #666;
    }

    button[type="submit"] {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
      color: #fff;
      font-weight: 700;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      font-size: 16px;
      transition: all 0.3s;
      box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    }

    button[type="submit"]:hover {
      background: linear-gradient(135deg, #0056b3 0%, #003d82 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 123, 255, 0.5);
    }

    button[type="submit"]:disabled {
      background: #ccc;
      cursor: not-allowed;
      transform: none;
    }

    .success,
    .error {
      margin-top: 20px;
      padding: 15px;
      border-radius: 10px;
      text-align: center;
      font-weight: 600;
      display: block;
    }

    .success {
      background: #d4edda;
      color: #155724;
      border: 2px solid #c3e6cb;
    }

    .error {
      background: #f8d7da;
      color: #721c24;
      border: 2px solid #f5c6cb;
    }

    .btn-back {
      margin-top: 15px;
      width: 100%;
      padding: 12px;
      background: #6c757d;
      color: #fff;
      text-decoration: none;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border-radius: 10px;
      font-weight: 600;
      transition: all 0.3s;
    }

    .btn-back:hover {
      background: #545b62;
      color: #fff;
      transform: translateY(-2px);
    }

    .required {
      color: #dc3545;
    }

    .form-icon {
      text-align: center;
      margin-bottom: 20px;
      font-size: 50px;
      color: #007bff;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="form-icon">
      <i class="bi bi-file-earmark-text"></i>
    </div>
    <h2>Form Izin Tidak Hadir</h2>

    <?php if (!empty($pesan_sukses)): ?>
      <div class="success">
        <i class="bi bi-check-circle-fill"></i> <?php echo $pesan_sukses; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesan_error)): ?>
      <div class="error">
        <i class="bi bi-x-octagon-fill"></i> <?php echo $pesan_error; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($izin_terakhir)):
      $status = htmlspecialchars($izin_terakhir['status_izin']);
      $tanggal_izin_format = date('d M Y', strtotime($izin_terakhir['tanggal_izin']));
      $pesan_status = "";
      $icon = 'bi-info-circle-fill';

      if ($status === 'Approved') {
        $pesan_status = "Permintaan izin Anda untuk tanggal $tanggal_izin telah **DISETUJUI**!";
        $icon = 'bi-check-circle-fill';
      } elseif ($status === 'Rejected') {
        $pesan_status = "Permintaan izin Anda untuk tanggal $tanggal_izin telah **DITOLAK** oleh Guru Piket. ";
        $icon = 'bi-x-octagon-fill';
      } else {
        $pesan_status = "Permintaan izin Anda untuk tanggal $tanggal_izin sedang **DIPROSES (Pending)**. Mohon tunggu.";
        $icon = 'bi-clock-history';
      }
    ?>
      <div class="status-box status-<?php echo $status; ?>">
        <p class="mb-1 fw-bold">Status Pengajuan Terakhir:</p>
        <h5 class="mb-0">
          <i class="bi <?php echo $icon; ?>"></i>
          <?php echo $pesan_status; ?>
        </h5>
      </div>
    <?php elseif (!empty($id_nis)): ?>
      <div class="status-box status-Pending">
        <p class="mb-0">
          <i class="bi bi-info-circle-fill"></i> Belum ada riwayat pengajuan izin yang terdaftar untuk NIS ini.
        </p>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <label for="nis_siswa">NIS Siswa (ID Siswa) <span class="required">*</span></label>
      <input
        type="text"
        name="nis_siswa"
        id="nis_siswa"
        placeholder="Masukkan NIS Siswa yang Valid"
        required
        value="<?php echo htmlspecialchars($id_nis); ?>" />

      <label for="nama">Nama <span class="required">*</span></label>
      <input
        type="text"
        name="nama"
        id="nama"
        placeholder="Masukkan nama lengkap"
        required
        value="<?php echo htmlspecialchars($nama); ?>" />
          <select name="kelas" class="form-select mt-3" required>
            <option value="" disabled selected hidden>-- Pilih Kelas --</option>

            <optgroup label="Akuntansi">
              <option value="X AK A" <?= ($kelas == 'X AK A') ? 'selected' : '' ?>>X AK A</option>
              <option value="X AK B" <?= ($kelas == 'X AK B') ? 'selected' : '' ?>>X AK B</option>
              <option value="XI AK A" <?= ($kelas == 'XI AK A') ? 'selected' : '' ?>>XI AK A</option>
              <option value="XI AK B" <?= ($kelas == 'XI AK B') ? 'selected' : '' ?>>XI AK B</option>
              <option value="XII AK A" <?= ($kelas == 'XII AK A') ? 'selected' : '' ?>>XII AK A</option>
              <option value="XII AK B" <?= ($kelas == 'XII AK B') ? 'selected' : '' ?>>XII AK B</option>
            </optgroup>

            <optgroup label="Desain Produksi Busana">
              <option value="X DPB" <?= ($kelas == 'X DPB') ? 'selected' : '' ?>>X DPB</option>
              <option value="XI DPB" <?= ($kelas == 'XI DPB') ? 'selected' : '' ?>>XI DPB</option>
              <option value="XII DPB" <?= ($kelas == 'XII DPB') ? 'selected' : '' ?>>XII DPB</option>
            </optgroup>

            <optgroup label="Teknik Komputer Jaringan">
              <option value="X TKJ A" <?= ($kelas == 'X TKJ A') ? 'selected' : '' ?>>X TKJ A</option>
              <option value="X TKJ B" <?= ($kelas == 'X TKJ B') ? 'selected' : '' ?>>X TKJ B</option>
              <option value="XI TKJ A" <?= ($kelas == 'XI TKJ A') ? 'selected' : '' ?>>XI TKJ A</option>
              <option value="XI TKJ B" <?= ($kelas == 'XI TKJ B') ? 'selected' : '' ?>>XI TKJ B</option>
              <option value="XII TKJ A" <?= ($kelas == 'XII TKJ A') ? 'selected' : '' ?>>XII TKJ A</option>
              <option value="XII TKJ B" <?= ($kelas == 'XII TKJ B') ? 'selected' : '' ?>>XII TKJ B</option>
            </optgroup>

            <optgroup label="Rekayasa Perangkat Lunak">
              <option value="X RPL A" <?= ($kelas == 'X RPL A') ? 'selected' : '' ?>>X RPL A</option>
              <option value="X RPL B" <?= ($kelas == 'X RPL B') ? 'selected' : '' ?>>X RPL B</option>
              <option value="XI RPL A" <?= ($kelas == 'XI RPL A') ? 'selected' : '' ?>>XI RPL A</option>
              <option value="XI RPL B" <?= ($kelas == 'XI RPL B') ? 'selected' : '' ?>>XI RPL B</option>
              <option value="XII RPL A" <?= ($kelas == 'XII RPL A') ? 'selected' : '' ?>>XII RPL A</option>
              <option value="XII RPL B" <?= ($kelas == 'XII RPL B') ? 'selected' : '' ?>>XII RPL B</option>
            </optgroup>

            <optgroup label="Teknik Kendaraan Ringan">
              <option value="X TKR A" <?= ($kelas == 'X TKR A') ? 'selected' : '' ?>>X TKR A</option>
              <option value="X TKR B" <?= ($kelas == 'X TKR B') ? 'selected' : '' ?>>X TKR B</option>
              <option value="XI TKR A" <?= ($kelas == 'XI TKR A') ? 'selected' : '' ?>>XI TKR A</option>
              <option value="XI TKR B" <?= ($kelas == 'XI TKR B') ? 'selected' : '' ?>>XI TKR B</option>
              <option value="XII TKR A" <?= ($kelas == 'XII TKR A') ? 'selected' : '' ?>>XII TKR A</option>
              <option value="XII TKR B" <?= ($kelas == 'XII TKR B') ? 'selected' : '' ?>>XII TKR B</option>
            </optgroup>

            <optgroup label="Teknik Pengelasan">
              <option value="X TPL A" <?= ($kelas == 'X TPL A') ? 'selected' : '' ?>>X TPL A</option>
              <option value="XI TPL" <?= ($kelas == 'XI TPL') ? 'selected' : '' ?>>XI TPL</option>
              <option value="XII TPL" <?= ($kelas == 'XII TPL') ? 'selected' : '' ?>>XII TPL</option>
            </optgroup>
          </select>

          <label for="tanggal">Tanggal Izin <span class="required">*</span></label>
          <input
            type="date"
            name="tanggal"
            id="tanggal"
            required
            value="<?php echo htmlspecialchars($tanggal_izin); ?>" />

          <label for="jenis_izin">Jenis Izin <span class="required">*</span></label>
          <select
            name="jenis_izin"
            id="jenis_izin"
            required
            class="form-select mb-3">
            <option value="">-- Pilih Jenis --</option>
            <option value="Sakit" <?php echo ($jenis_izin == 'Sakit' ? 'selected' : ''); ?>>Sakit</option>
            <option value="Izin" <?php echo ($jenis_izin == 'Izin' ? 'selected' : ''); ?>>Izin</option>
          </select>

          <label for="alasan">Alasan Izin <span class="required">*</span></label>
          <textarea
            name="alasan"
            id="alasan"
            placeholder="Jelaskan alasan tidak hadir..."
            required><?php echo htmlspecialchars($alasan); ?></textarea>

          <label for="bukti">Upload Bukti (Opsional)</label>
          <div class="file-input-wrapper">
            <input type="file" name="bukti" id="bukti" accept="image/*,.pdf" />
            <div class="file-name" id="fileName">
              <i class="bi bi-paperclip"></i> Belum ada file dipilih
            </div>
          </div>

          <button type="submit" id="submitBtn" name="submit_izin">
            <i class="bi bi-send-fill"></i> Kirim Pengajuan
          </button>
    </form>

    <a href="../Connect/homePage.php" class="btn-back">
      <i class="bi bi-arrow-left"></i> Kembali Ke Beranda
    </a>
  </div>

  <script>
    const fileInput = document.getElementById("bukti");
    const fileName = document.getElementById("fileName");

    const today = new Date().toISOString().split("T")[0];
    document.getElementById("tanggal").setAttribute("min", today);

    fileInput.addEventListener("change", function() {
      if (this.files && this.files[0]) {
        const file = this.files[0];
        const fileSize = (file.size / 1024).toFixed(2);
        fileName.innerHTML = `<i class="bi bi-file-earmark-check"></i> ${file.name} (${fileSize} KB)`;
      } else {
        fileName.innerHTML =
          '<i class="bi bi-paperclip"></i> Belum ada file dipilih';
      }
    });
  </script>
</body>

</html>