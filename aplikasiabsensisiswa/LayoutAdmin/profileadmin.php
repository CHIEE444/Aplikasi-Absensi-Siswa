<?php
$teacher_name = "Ibu Komalarasi S.Pd";
$date_duty = "Selasa, 7 Agustus 2025";
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Guru Piket</title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
  <style>
    body {
      background: linear-gradient(135deg, #5de0e6, #004aad);
      min-height: 100vh;
      font-family: "Segoe UI", sans-serif;
      color: #000;
    }

    /* Header */
    .header-card {
      background: linear-gradient(to right, #004aad, #007bff);
      border-radius: 15px;
      padding: 20px;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    }

    .header-left h6 {
      margin: 0;
      font-weight: 400;
      opacity: 0.9;
    }

    .header-left h5 {
      margin: 0;
      font-weight: 700;
    }

    .header-card img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      border: 2px solid #fff;
    }

    .logout-btn {
      color: #fff;
      font-size: 22px;
      margin-left: 15px;
      transition: 0.2s;
    }

    .logout-btn:hover {
      color: #ffcccc;
    }

    /* Info Box */
    .info-box {
      background: #fff;
      padding: 14px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      margin-top: 18px;
    }

    .info-box i {
      font-size: 26px;
      margin-right: 10px;
      color: #004aad;
    }

    /* Task List */
    .task-list {
      background: rgba(255, 255, 255, 0.25);
      padding: 20px;
      border-radius: 15px;
      margin: 20px 0;
      box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.1);
    }

    .task-item {
      display: flex;
      align-items: center;
      padding: 10px;
      border-radius: 8px;
      transition: all 0.25s ease-in-out;
      cursor: pointer;
      font-size: 16px;
    }

    .task-item:hover {
      background: rgba(255, 255, 255, 0.6);
      transform: translateX(5px);
    }

    .task-item i {
      font-size: 22px;
      margin-right: 12px;
      color: #000;
    }

    /* Button */
    .btn-start {
      display: block;
      width: 100%;
      background: linear-gradient(to right, #004aad, #007bff);
      color: #fff;
      font-weight: bold;
      padding: 14px;
      border-radius: 10px;
      border: none;
      margin: 15px 0;
      font-size: 18px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
      transition: all 0.25s;
    }

    .btn-start:hover {
      background: linear-gradient(to right, #003580, #004aad);
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.3);
    }

    /* Contact */
    .contact-card {
      background: #fff;
      border-radius: 15px;
      padding: 18px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .contact-card h6 {
      font-weight: 700;
      margin-bottom: 15px;
    }

    .contact-card p {
      margin: 8px 0;
      display: flex;
      align-items: center;
      font-size: 15px;
    }

    .contact-card i {
      font-size: 22px;
      margin-right: 10px;
    }

    /* Back Button */
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin: 20px 0;
      font-size: 18px;
      font-weight: 500;
      color: #000;
      text-decoration: none;
      transition: color 0.2s;
    }

    .back-btn i {
      font-size: 28px;
    }

    .back-btn:hover {
      color: #004aad;
    }
  </style>
</head>

<body>
  <div class="container py-4">
    <div class="header-card">
      <div class="header-left">
        <h6>Selamat Datang</h6>
        <h5><?php echo $teacher_name; ?></h5>
      </div>
      <div class="d-flex align-items-center">
        <img src="muka guru.jpeg" alt="Foto Guru" />
        </a>
      </div>
    </div>

    <div class="info-box mt-3">
      <i class="bi bi-person-circle"></i>
      <div>
        <strong><?php echo $teacher_name; ?></strong> <br />
        <?php echo $date_duty; ?>
      </div>
    </div>

    <div class="task-list">
      <div class="task-item">
        <i class="bi bi-clock"></i> Pukul 07:00 - 14:00
      </div>
      <div class="task-item">
        <i class="bi bi-building"></i> Ruang BK & Gerbang Masuk
      </div>
      <div class="task-item">
        <i class="bi bi-check2-square"></i> Cek keterlambatan, absensi siswa,
        pantau area masuk
      </div>
      <div class="task-item">
        <i class="bi bi-file-earmark-text"></i> Laporan Siswa Terlambat
      </div>
      <div class="task-item">
        <i class="bi bi-telephone-inbound"></i> Kontak Wali Kelas
      </div>
    </div>

    <div class="contact-card mt-3">
      <h6>Contact Person</h6>
      <p><i class="bi bi-whatsapp text-success"></i> 0883284188933</p>
      <p>
        <i class="bi bi-envelope-fill text-danger"></i> Kmlsrjjpgg@gmail.com
      </p>
      <p><i class="bi bi-telephone-fill text-warning"></i> 0883284188933</p>
    </div>

    <div class="text-center">
      <a href="../Connect/homePage.php" class="back-btn">
        <i class="bi bi-arrow-left-circle"></i> Kembali ke beranda
      </a>
      <a href="../index.php" class="btn-start">Logout</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>