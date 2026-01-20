<?php
session_start();
require_once '../Connect/config.php';

$error_message = "";
$nip_input = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $nip = trim($_POST['nip']);
  $password = $_POST['password'];
  $nip_input = $nip;

  try {
    $sql = "SELECT nip, password FROM guru_piket WHERE nip = :nip";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nip', $nip);
    $stmt->execute();
    $guru = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($guru) {
      if ($password === $guru['password']) {

        $_SESSION['guru_piket_nip'] = $guru['nip'];

        header("Location: homepageadmin.php");
        exit();
      } else {
        $error_message = "NIP atau Password salah.";
      }
    } else {
      $error_message = "NIP tidak terdaftar.";
    }
  } catch (PDOException $e) {
    $error_message = "Terjadi kesalahan database: " . $e->getMessage();
  }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Absensi Siswa - Login Guru Piket</title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css"
    rel="stylesheet" />
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(to bottom right, #5de0e6, #004aad);
      font-family: "Poppins", sans-serif;
      padding: 15px;
    }

    .login-container {
      width: 100%;
      max-width: 400px;
      background: #fff;
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.2);
    }

    .logo {
      max-width: 100px;
      margin-bottom: 10px;
    }

    .form-control {
      border-radius: 10px;
    }

    .btn-login {
      background: #2a00ff;
      border: none;
      border-radius: 10px;
      font-weight: bold;
    }

    .btn-login:hover {
      background: #2100c4;
    }

    .text-small {
      font-size: 0.9rem;
    }

    .link-primary {
      color: #2a00ff !important;
    }

    .extra-link {
      color: #fff;
      text-align: center;
      margin-top: 15px;
    }

    .extra-link a {
      color: #fff;
      font-weight: 600;
    }

    @media (max-width: 576px) {
      .login-container {
        padding: 20px;
        border-radius: 15px;
      }

      .logo {
        max-width: 80px;
      }

      h4 {
        font-size: 1.2rem;
      }
    }
  </style>
</head>

<body>
  <div class="container-fluid text-center">
    <!-- Logo dan Judul -->
    <img
      src="Logo_SMK_Negeri_1_Kota_Bekasi.png"
      alt="Logo SMK Negeri 1 Kota Bekasi"
      class="logo img-fluid" />
    <h4 class="fw-bold text-white">Login Guru Piket</h4>
    <p class="text-light">Silakan login untuk melanjutkan</p>

    <!-- Form Login -->
    <div class="login-container mt-3 mx-auto">
      <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center" role="alert">
          <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <!-- Email -->
        <div class="mb-3 text-start">
          <label for="email" class="form-label fw-bold">Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input
              type="email"
              class="form-control"
              id="email"
              name="email"
              placeholder="contoh@email.com"
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
              required
              autocomplete="email" />
          </div>
        </div>

        <!-- NIP -->
        <div class="mb-3 text-start">
          <label for="nip" class="form-label fw-bold">NIP</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
            <input
              type="text"
              class="form-control"
              id="nip"
              name="nip"
              placeholder="Masukkan NIP anda"
              value="<?= htmlspecialchars($_POST['nip'] ?? '') ?>"
              required
              autocomplete="off" />
          </div>
        </div>

        <!-- Password -->
        <div class="mb-3 text-start">
          <label for="password" class="form-label fw-bold">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input
              type="password"
              class="form-control"
              id="password"
              name="password"
              placeholder="Masukkan password"
              required
              autocomplete="current-password" />
            <span class="input-group-text" id="togglePassword" title="Tampilkan/Sembunyikan Password">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </span>
          </div>
        </div>

        <!-- Remember me + Forgot Password -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember" />
            <label class="form-check-label text-small" for="remember">
              Ingat saya
            </label>
          </div>
          <a href="forgotpassword.php" class="link-primary text-decoration-none text-small mt-2 mt-sm-0">
            Lupa Password?
          </a>
        </div>

        <!-- Button Login -->
        <div class="d-grid">
          <button type="submit" class="btn btn-login text-white">
            <i class="bi bi-box-arrow-in-right"></i> LOGIN
          </button>
        </div>
      </form>
    </div>
  </div>
</body>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Toggle Password Visibility
  const togglePassword = document.getElementById("togglePassword");
  const passwordInput = document.getElementById("password");
  const eyeIcon = document.getElementById("eyeIcon");

  togglePassword.addEventListener("click", function() {
    const type = passwordInput.getAttribute("type") === "password" ? "text" : "password";
    passwordInput.setAttribute("type", type);

    if (type === "text") {
      eyeIcon.classList.remove("bi-eye");
      eyeIcon.classList.add("bi-eye-slash");
    } else {
      eyeIcon.classList.remove("bi-eye-slash");
      eyeIcon.classList.add("bi-eye");
    }
  });

  // Auto-hide alert after 5 seconds
  const alertElement = document.querySelector('.alert');
  if (alertElement) {
    setTimeout(() => {
      alertElement.style.transition = 'opacity 0.5s';
      alertElement.style.opacity = '0';
      setTimeout(() => alertElement.remove(), 500);
    }, 5000);
  }
</script>
</body>

</html>