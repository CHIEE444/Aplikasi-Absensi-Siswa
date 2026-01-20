<?php
session_start();

if (!isset($_SESSION['guru_piket_nip'])) {
    header("Location: loginpageadmin.php");
    exit();
}

require_once '../Connect/config.php';
$pending_izin = [];
try {
    $sql = "
    SELECT 
        i.id, 
        i.tanggal_izin, 
        i.alasan_izin, 
        i.jenis_izin, 
        s.nama AS nama_siswa, 
        s.kelas AS kelas_siswa 
    FROM izin i
    -- KUNCI PENGHUBUNG SUDAH BENAR: i.id_nis = s.id_nis
    JOIN siswa s ON i.id_nis = s.id_nis 
    WHERE i.status_izin = 'Pending' 
    ORDER BY i.tanggal_izin ASC, i.id DESC
";
    $stmt = $conn->query($sql);
    $pending_izin = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}

if (isset($_POST['action']) && isset($_POST['izin_id'])) {
    $izin_id = $_POST['izin_id'];
    $new_status = ($_POST['action'] == 'approve') ? 'Approved' : 'Rejected';

    try {
        $sql_update = "UPDATE izin SET status_izin = :status WHERE id = :id";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bindParam(':status', $new_status);
        $stmt_update->bindParam(':id', $izin_id);
        $stmt_update->execute();

        header("Location: izin_pending.php?status=" . $new_status);
        exit();
    } catch (PDOException $e) {
        $error_message = "Gagal mengupdate status: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Izin Siswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
    <style>
        body {
            background-color: #f8f9fa;
        }

        .container {
            max-width: 900px;
        }
    </style>
</head>

<body>
    <div class="container my-5">
        <h3 class="mb-4 text-center">Verifikasi Permintaan Izin (Pending)</h3>
        <a href="homepageadmin.php" class="btn btn-sm btn-primary mb-3"><i class="bi bi-arrow-left"></i> Kembali ke Dashboard</a>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['status'])): ?>
            <div class="alert alert-success">Permintaan berhasil diubah menjadi **<?php echo htmlspecialchars($_GET['status']); ?>**.</div>
        <?php endif; ?>

        <div class="card shadow">
            <div class="card-body">
                <?php if (!empty($pending_izin)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Jenis</th>
                                    <th>Tgl Izin</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($pending_izin as $izin): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($izin['nama_siswa']); ?></td>
                                        <td><?php echo htmlspecialchars($izin['kelas_siswa']); ?></td>
                                        <td>
                                            <span class="badge 
                                            <?php echo ($izin['jenis_izin'] == 'Sakit') ? 'bg-danger' : 'bg-warning'; ?>">
                                                <?php echo htmlspecialchars($izin['jenis_izin']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($izin['tanggal_izin'])); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="izin_id" value="<?php echo $izin['id']; ?>">
                                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm me-1" title="Setuju">
                                                    <i class="bi bi-check-circle"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalTolak<?php echo $izin['id']; ?>" title="Tolak">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="modalTolak<?php echo $izin['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Tolak Izin <?php echo htmlspecialchars($izin['nama_siswa']); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    Anda yakin ingin menolak permohonan izin ini? Penolakan akan dicatat.
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="izin_id" value="<?php echo $izin['id']; ?>">
                                                        <button type="submit" name="action" value="reject" class="btn btn-danger">Ya, Tolak</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center mb-0">
                        <i class="bi bi-info-circle-fill"></i> Tidak ada permintaan izin yang perlu diverifikasi saat ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>