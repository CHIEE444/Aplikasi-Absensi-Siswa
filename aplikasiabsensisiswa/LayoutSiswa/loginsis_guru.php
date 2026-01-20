<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Siswa & Guru</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: linear-gradient(to right, #5de0e6, #004aad);
      color: white;
      text-align: center;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      opacity: 0;
      transition: opacity 0.8s;
    }

    body.show {
      opacity: 1;
    }

    .logo {
      width: 120px;
      margin-bottom: 20px;
    }

    h1 {
      margin: 5px 0;
    }

    p {
      max-width: 700px;
      margin: 20px auto;
      font-size: 16px;
      line-height: 1.6;
    }

    .button-container {
      display: flex;
      gap: 40px;
      margin-top: 30px;
      flex-wrap: wrap;
      justify-content: center;
    }

    .btn {
      display: inline-block;
      background-color: #0011ff;
      color: white;
      padding: 14px 28px;
      border: none;
      border-radius: 12px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.3s ease;
    }

    .btn:hover {
      background-color: #000dd4;
      transform: translateY(-2px);
    }
  </style>
</head>

<body>
  <img class="logo" src="Logo_SMK_Negeri_1_Kota_Bekasi.png" alt="Logo SMKN 1 Kota Bekasi" />

  <h1>Smkn 1 Kota Bekasi</h1>

  <p>
    Hai warga satoernoes, masuk sekolah kembali diberlakukan lagi. Kira-kira udah siap belum buat menjalankan hari ini dengan penuh semangat? Sekarang jangan lupa absen masuk ya, semangat mencari ilmunya.<br />
    - Team Satoernoes
  </p>

  <div class="button-container">
    <a href="../index.php" class="btn">Login Untuk Siswa &#8599;</a>
    <a href="../LayoutAdmin/loginpageadmin.php" class="btn">Login Untuk Guru &#8599;</a>
  </div>

  <script>
    window.addEventListener("load", () => {
      document.body.classList.add("show");
    });

    document.querySelectorAll("a.btn").forEach((link) => {
      link.addEventListener("click", function(e) {
        e.preventDefault();
        const targetUrl = this.href;
        document.body.classList.remove("show");
        setTimeout(() => {
          window.location.href = targetUrl;
        }, 600);
      });
    });
  </script>
</body>

</html>