<?php
require_once '../Connect/config.php';
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['izin_id']) && isset($_POST['action'])) {
    $izin_id = $_POST['izin_id'];
    $action = $_POST['action'] === 'approve' ? 'Approved' : 'Rejected';

    try {
        $stmt_get = $conn->prepare("SELECT * FROM izin WHERE id = :id");
        $stmt_get->bindParam(':id', $izin_id, PDO::PARAM_INT);
        $stmt_get->execute();
        $izin = $stmt_get->fetch(PDO::FETCH_ASSOC);

        if (!$izin) throw new Exception("Data izin tidak ditemukan!");

        if ($action === 'Approved') {
            $stmt_insert = $conn->prepare("
                INSERT INTO izin(nama_siswa, kelas_siswa, tanggal_izin, alasan_izin, bukti_izin, status_izin)
                VALUES (:nama, :kelas, :tanggal, :alasan, :bukti, 'Approved')
            ");
            $stmt_insert->execute([
                ':nama' => $izin['nama_siswa'],
                ':kelas' => $izin['kelas_siswa'],
                ':tanggal' => $izin['tanggal_izin'],
                ':alasan' => $izin['alasan_izin'],
                ':bukti' => $izin['bukti_izin']
            ]);
        }
        
        $stmt_delete = $conn->prepare("DELETE FROM izin WHERE id = :id");
        $stmt_delete->bindParam(':id', $izin_id, PDO::PARAM_INT);
        $stmt_delete->execute();

        header("Location: verifikasiizin.php?status=success&action=" . strtolower($action));
        exit();
    } catch (Exception $e) {
        $error_message = "Gagal memperbarui status: " . $e->getMessage();
    }
}

try {
    $sql_pending = "SELECT * FROM izin WHERE status_izin = 'Pending' ORDER BY tanggal_izin ASC";
    $stmt_pending = $conn->query($sql_pending);
    $data_pending = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data pending: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verifikasi Izin Pending</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet" />
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
    <style>
        body {
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 12px;
        }
    </style>
</head>

<body>
    <div class="container my-4">
        <h3 class="mb-4 fw-bold text-primary">
            <i class="bi bi-journal-check"></i> Verifikasi Izin Pending
        </h3>

        <?php
        if (isset($_GET['status']) && $_GET['status'] == 'success') {
            $alert_class = ($_GET['action'] === 'approve' || $_GET['action'] === 'approved') ? 'alert-success' : 'alert-danger';
            $status_text = htmlspecialchars(ucfirst($_GET['action']));
            echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">
            Status izin berhasil diperbarui menjadi <strong>' . $status_text . '</strong>.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
        }
        ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($data_pending)): ?>
            <div class="alert alert-info text-center mt-5" role="alert">
                <i class="bi bi-check-circle fs-3"></i><br>
                Semua permintaan izin sudah selesai diverifikasi.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Nama/Kelas</th>
                            <th>Tgl Izin</th>
                            <th>Alasan</th>
                            <th>Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data_pending as $izin): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($izin['nama_siswa']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($izin['kelas_siswa']); ?></small>
                                </td>
                                <td><?php echo date('d M Y', strtotime($izin['tanggal_izin'])); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($izin['alasan_izin'])); ?></td>
                                <td>
                                    <?php if ($izin['bukti_izin']): ?>
                                        <a href="../LayoutSiswa/uploads/bukti_izin/<?php echo htmlspecialchars($izin['bukti_izin']); ?>" target="_blank" class="btn btn-sm btn-info text-white">
                                            <i class="bi bi-paperclip"></i> Lihat
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <!-- FORM SETUJUI -->
                                    <form method="post" action="verifikasiizin.php" class="d-inline">
                                        <input type="hidden" name="izin_id" value="<?php echo $izin['id']; ?>">
                                        <button type="submit" name="action" value="approve" class="btn btn-success btn-sm mb-1 w-100">
                                            <i class="bi bi-check"></i> Setujui
                                        </button>
                                    </form>
                                    <!-- ==== FORM TOLAK === -->
                                    <form method="post" action="verifikasiizin.php" class="d-inline">
                                        <input type="hidden" name="izin_id" value="<?php echo $izin['id']; ?>">
                                        <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm w-100">
                                            <i class="bi bi-x"></i> Tolak
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="homepageadmin.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>