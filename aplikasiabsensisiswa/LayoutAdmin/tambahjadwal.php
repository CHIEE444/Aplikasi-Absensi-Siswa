<?php
session_start();
$host = "localhost";
$dbname = "absensi_sekolah";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

date_default_timezone_set('Asia/Jakarta');
$pesan = "";

// Jika tombol "Generate Jadwal" ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Ambil 5 guru pertama dari tabel guru_piket
        $guru_list = $conn->query("SELECT nip, email FROM guru_piket ORDER BY nip ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        // Daftar hari piket
        $hari_piket = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat"];

        // Mulai dari hari Senin minggu ini
        $monday = strtotime("monday this week");
        if (date("N") > 5) {
            // kalau sudah lewat Jumat, mulai minggu depan
            $monday = strtotime("monday next week");
        }

        //Loop setiap hari dan guru
        for ($i = 0; $i < count($guru_list); $i++) {
            $nip = $guru_list[$i]['nip'];
            $hari = $hari_piket[$i];
            $tanggal = date('Y-m-d', strtotime("+$i day", $monday));

            // Update guru ini dengan hari dan tanggal piketnya
            $stmt = $conn->prepare("UPDATE guru_piket SET hari_piket = ?, tanggal_piket = ? WHERE nip = ?");
            $stmt->execute([$hari, $tanggal, $nip]);
        }

        $pesan = "Jadwal piket berhasil dibuat otomatis!";
    } catch (PDOException $e) {
        $pesan = "Gagal generate jadwal: " . $e->getMessage();
    }
}

// 🔹 Ambil hasil jadwal terbaru (tambahkan email di sini)
$jadwal = $conn->query("
    SELECT nip, email, hari_piket, tanggal_piket 
    FROM guru_piket 
    ORDER BY FIELD(hari_piket, 'Senin','Selasa','Rabu','Kamis','Jumat')
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Jadwal Piket Otomatis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

    <style>
        body {
            font-family: "Poppins", sans-serif;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .card {
            border-radius: 16px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            width: 95%;
            max-width: 750px;
            background: #fff;
            padding: 20px;
        }

        table {
            font-size: 15px;
        }

        .btn-generate {
            background-color: #4facfe;
            border: none;
            color: white;
            border-radius: 8px;
        }

        .btn-generate:hover {
            background-color: #0d47a1;
        }
    </style>
</head>

<body>
    <div class="card">
        <h4 class="text-center mb-3">Jadwal Piket Otomatis</h4>

        <?php if ($pesan): ?>
            <div class="alert alert-info text-center"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <!-- Tombol untuk Generate Jadwal Otomatis -->
        <form method="POST" class="text-center mb-3">
            <button type="submit" class="btn btn-generate">Buat Jadwal Minggu Ini</button>
        </form>

        <!-- Tabel hasil jadwal -->
        <table class="table table-bordered text-center align-middle">
            <thead class="table-primary">
                <tr>
                    <th>Hari</th>
                    <th>Tanggal</th>
                    <th>NIP Guru</th>
                    <th>Email Guru</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jadwal as $data): ?>
                    <tr>
                        <td><?= htmlspecialchars($data['hari_piket']) ?></td>
                        <td><?= htmlspecialchars($data['tanggal_piket']) ?></td>
                        <td><?= htmlspecialchars($data['nip']) ?></td>
                        <td><?= htmlspecialchars($data['email']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="text-center">
            <a href="aturJadwalPiket.php" class="btn btn-link">← Kembali</a>
        </div>
    </div>
</body>

</html>