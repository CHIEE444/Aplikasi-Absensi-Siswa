<?php

session_start();
require_once '../Connect/config.php';
// Set timezone
date_default_timezone_set('Asia/Jakarta');

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && (isset($_POST['action']) || isset($_GET['action']))) {
  $act = $_POST['action'] ?? $_GET['action'];

  header('Content-Type: application/json; charset=utf-8');

  // Helper: return JSON and exit
  $res = function ($ok, $msg = '', $data = null) {
    echo json_encode(['ok' => $ok, 'msg' => $msg, 'data' => $data]);
    exit;
  };

  // CREATE or UPDATE (upsert style)
  if ($act === 'save') {
    $nip = $_POST['nip'] ?? '';
    $hari = $_POST['hari_piket'] ?? '';
    $tanggal = $_POST['tanggal_piket'] ?? null;

    if (!$nip || !$hari || !$tanggal) $res(false, 'Semua field wajib diisi.');

    // validate tanggal format
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d) $res(false, 'Format tanggal tidak valid.');

    // Check duplicate: same nip same tanggal
    $stmt = $conn->prepare("SELECT COUNT(*) FROM guru_piket WHERE nip = :nip AND tanggal_piket = :tanggal AND nip <> :nip2");
    $stmt->execute([':nip' => $nip, ':tanggal' => $tanggal, ':nip2' => '']); // nip2 unused but keeps query form (compat)
    // We must ensure: if someone already assigned same nip on same date (duplicate), prevent.
    $stmtDup = $conn->prepare("SELECT COUNT(*) FROM guru_piket WHERE nip = :nip AND tanggal_piket = :tanggal");
    $stmtDup->execute([':nip' => $nip, ':tanggal' => $tanggal]);
    $dup = (int)$stmtDup->fetchColumn();
    if ($dup > 0 && (!isset($_POST['force_update']) || $_POST['force_update'] != '1')) {
      $res(false, 'Guru sudah memiliki jadwal pada tanggal tersebut. Gunakan edit untuk ubah atau pilih tanggal/guru lain.');
    }

    // Save (update row with given nip)
    try {
      $q = "UPDATE guru_piket SET hari_piket = :hari, tanggal_piket = :tanggal WHERE nip = :nip";
      $st = $conn->prepare($q);
      $st->execute([':hari' => $hari, ':tanggal' => $tanggal, ':nip' => $nip]);

      // If no affected rows (maybe nip not exist), try insert
      if ($st->rowCount() === 0) {
        // Attempt insert (if table design supports it)
        $ins = $conn->prepare("INSERT INTO guru_piket (nip, hari_piket, tanggal_piket) VALUES (:nip, :hari, :tanggal)");
        $ins->execute([':nip' => $nip, ':hari' => $hari, ':tanggal' => $tanggal]);
      }

      $res(true, 'Simpan jadwal berhasil.');
    } catch (PDOException $e) {
      $res(false, 'DB Error: ' . $e->getMessage());
    }
  }

  // DELETE (set tanggal and hari null)
  if ($act === 'delete') {
    $nip = $_POST['nip'] ?? '';
    if (!$nip) $res(false, 'NIP tidak ditemukan.');
    try {
      $st = $conn->prepare("UPDATE guru_piket SET tanggal_piket = NULL, hari_piket = NULL WHERE nip = :nip");
      $st->execute([':nip' => $nip]);
      $res(true, 'Jadwal berhasil dihapus.');
    } catch (PDOException $e) {
      $res(false, 'DB Error: ' . $e->getMessage());
    }
  }

  // EXPORT CSV server-side (fallback)
  if ($act === 'export_csv') {
    $start = $_POST['start'] ?? null;
    $end = $_POST['end'] ?? null;
    if (!$start || !$end) $res(false, 'Parameter tanggal tidak lengkap.');

    try {
      $st = $conn->prepare("SELECT nip, hari_piket, tanggal_piket FROM guru_piket WHERE tanggal_piket BETWEEN :s AND :e ORDER BY tanggal_piket ASC");
      $st->execute([':s' => $start, ':e' => $end]);
      $rows = $st->fetchAll(PDO::FETCH_ASSOC);

      // output CSV
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename=jadwal_' . $start . '_' . $end . '.csv');
      $out = fopen('php://output', 'w');
      fputcsv($out, ['NIP', 'Hari', 'Tanggal']);
      foreach ($rows as $r) fputcsv($out, [$r['nip'], $r['hari_piket'], $r['tanggal_piket']]);
      fclose($out);
      exit;
    } catch (PDOException $e) {
      $res(false, 'DB Error: ' . $e->getMessage());
    }
  }

  $res(false, 'Aksi tidak dikenali.');
}

// Determine current week Monday..Friday
$today = new DateTime();
if ($today->format('w') == 0) $today->modify('-6 days'); // if Sunday, go to Monday last week
$weekStart = (clone $today)->modify('Monday this week')->format('Y-m-d');
$weekEnd = !empty($weekStart)
  ? (new DateTime($weekStart))->modify('+4 days')->format('Y-m-d')
  : date('Y-m-d');

$display_range = date('j', strtotime($weekStart)) . '–' . date('j F Y', strtotime($weekEnd));

// Fetch schedule in the week (including rows with NULL date to show teacher list optionally)
try {
  $st = $conn->prepare("SELECT nip, hari_piket, tanggal_piket FROM guru_piket
                         WHERE tanggal_piket BETWEEN :s AND :e
                         ORDER BY tanggal_piket ASC");
  $st->execute([':s' => $weekStart, ':e' => $weekEnd]);
  $weekSchedules = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $weekSchedules = [];
  $load_error = $e->getMessage();
}

// fetch all teachers (for create dropdown)
try {
  $listTeachers = $conn->query("SELECT DISTINCT nip FROM guru_piket ORDER BY nip ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
  $listTeachers = [];
}

// helper coloring and short text
function getDayColorClass($hari)
{
  $map = [
    'Senin' => 'bg-primary text-white',
    'Selasa' => 'bg-danger text-white',
    'Rabu' => 'bg-success text-white',
    'Kamis' => 'bg-warning text-dark',
    'Jumat' => 'bg-info text-white'
  ];
  return $map[$hari] ?? 'bg-secondary text-white';
}
function shortDay($hari)
{
  return strtoupper(substr($hari, 0, 3));
}

?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <title>Atur Jadwal Guru Piket - PAKET E</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- CSS & libs -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- SheetJS (XLSX) -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

  <!-- jsPDF + html2canvas for PDF export -->
  <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>

  <style>
    :root {
      --soft-bg: #f3f7ff;
      --card-radius: 14px;
    }

    body {
      background: linear-gradient(135deg, #4facfe, #00f2fe);
      min-height: 100vh;
      font-family: Inter, UI-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, "Helvetica Neue", Arial;
    }

    .container-main {
      max-width: 1100px;
      margin: 30px auto;
    }

    .card-custom {
      border-radius: var(--card-radius);
      box-shadow: 0 6px 20px rgba(2, 6, 23, 0.08);
    }

    .avatar {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(255, 255, 255, 0.7);
    }

    .btn-ghost {
      background: transparent;
      border: 1px solid rgba(255, 255, 255, 0.12);
      color: white;
    }

    .fade-in {
      animation: fadeIn 350ms ease both;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(6px)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    /* dark mode tweaks */
    .dark body {
      background: linear-gradient(135deg, #021028, #013a63);
      color: #e6eef8;
    }

    .dark .card-custom {
      background: #07122a;
      color: #cfe8ff;
    }

    .dark .table thead {
      color: #dbefff;
    }

    .small-muted {
      font-size: 0.85rem;
      color: rgba(0, 0, 0, 0.6);
    }

    .dark .small-muted {
      color: rgba(255, 255, 255, 0.6);
    }

    /* responsive tweaks */
    @media (max-width:767px) {
      .d-flex.center-sm {
        flex-direction: column;
        gap: 10px;
      }
    }
  </style>
</head>

<body>

  <body>
    <div class="d-flex justify-content-center mb-4">
      <a href="homepageadmin.php"
        class="btn px-4 py-2 d-flex align-items-center gap-2"
        style="
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        border-radius: 12px;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        transition: 0.3s;
     "
        onmouseover="this.style.transform='scale(1.05)'"
        onmouseout="this.style.transform='scale(1)'">
        <i class="bi bi-arrow-left"></i> Kembali ke Beranda
      </a>
    </div>

    <div class="container-main">
      <div class="mb-3 d-flex justify-content-between align-items-center fade-in">
        <div>
          <h3 class="mb-0 text-white">Atur Jadwal Guru Piket</h3>
          <div class="small-muted"><?= htmlspecialchars($display_range) ?></div>
        </div>

        <div class="d-flex gap-2 align-items-center">
          <button id="toggleDark" class="btn btn-sm btn-light">Dark</button>
          <div class="btn-group">
            <button id="exportXlsx" class="btn btn-sm btn-outline-light"><i class="bi bi-file-earmark-excel"></i> Excel</button>
            <button id="exportPdf" class="btn btn-sm btn-outline-light"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
            <button id="exportCsv" class="btn btn-sm btn-outline-light"><i class="bi bi-download"></i> CSV</button>
          </div>
        </div>
      </div>

      <!-- main card -->
      <div class="card card-custom p-3 bg-white fade-in">
        <div class="row gx-3">
          <div class="col-lg-4">
            <!-- Form Add / Edit -->
            <div class="mb-3">
              <h5 id="formTitle">Tambah Jadwal Baru</h5>
              <form id="jadwalForm" class="card p-3">
                <div class="mb-2">
                  <label class="form-label small-muted">Pilih Guru (NIP)</label>
                  <select name="nip" id="nip" class="form-select" required>
                    <option value="">-- pilih guru --</option>
                    <?php foreach ($listTeachers as $t): ?>
                      <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="mb-2">
                  <label class="form-label small-muted">Hari</label>
                  <select name="hari_piket" id="hari_piket" class="form-select" required>
                    <option>Senin</option>
                    <option>Selasa</option>
                    <option>Rabu</option>
                    <option>Kamis</option>
                    <option>Jumat</option>
                  </select>
                </div>

                <div class="mb-2">
                  <label class="form-label small-muted">Tanggal</label>
                  <input type="date" name="tanggal_piket" id="tanggal_piket" class="form-control" required>
                </div>

                <input type="hidden" id="formAction" value="tambah">
                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                  <button type="button" id="resetForm" class="btn btn-secondary btn-sm">Reset</button>
                </div>
              </form>
            </div>

            <!-- Filters -->
            <div class="card p-3 mb-3">
              <h6 class="mb-2">Filter & Pencarian</h6>
              <div class="mb-2">
                <input id="searchBox" class="form-control form-control-sm" placeholder="Cari NIP / Hari / Tanggal...">
              </div>
              <div class="mb-2 d-flex gap-2">
                <select id="filterDay" class="form-select form-select-sm">
                  <option value="">Semua Hari</option>
                  <option>Senin</option>
                  <option>Selasa</option>
                  <option>Rabu</option>
                  <option>Kamis</option>
                  <option>Jumat</option>
                </select>
                <select id="filterNip" class="form-select form-select-sm">
                  <option value="">Semua Guru</option>
                  <?php foreach ($listTeachers as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label small-muted">Rentang Tanggal</label>
                <div class="d-flex gap-2">
                  <input type="date" id="startDate" class="form-control form-control-sm">
                  <input type="date" id="endDate" class="form-control form-control-sm">
                </div>
                <div class="mt-2 d-flex gap-2">
                  <button id="applyDateFilter" class="btn btn-sm btn-outline-primary">Terapkan</button>
                  <button id="clearDateFilter" class="btn btn-sm btn-outline-secondary">Bersihkan</button>
                </div>
              </div>
            </div>

            <!-- Info & legend -->
            <div class="card p-3">
              <h6 class="mb-2">Agenda Hari</h6>
              <div class="d-flex gap-2 flex-wrap">
                <span class="badge bg-primary">Senin</span>
                <span class="badge bg-danger">Selasa</span>
                <span class="badge bg-success">Rabu</span>
                <span class="badge bg-warning text-dark">Kamis</span>
                <span class="badge bg-info">Jumat</span>
              </div>
            </div>
          </div>

          <div class="col-lg-8">
            <!-- Table & pagination -->
            <div class="mb-2 d-flex justify-content-between align-items-center">
              <h6 class="mb-0">Daftar Jadwal Minggu Ini</h6>
              <div class="small-muted">Total: <span id="totalCount">0</span></div>
            </div>

            <div class="table-responsive card p-2 mb-2">
              <table class="table table-hover table-sm" id="jadwalTable">
                <thead class="table-light">
                  <tr>
                    <th>NIP</th>
                    <th>Hari</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody id="jadwalTbody">
                  <!-- rows injected by JS -->
                </tbody>
              </table>

              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <button id="prevPage" class="btn btn-sm btn-outline-secondary">Prev</button>
                  <button id="nextPage" class="btn btn-sm btn-outline-secondary">Next</button>
                </div>
                <div class="small-muted">Halaman <span id="pageNum">1</span></div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- initial data (from server) -->
    <script>
      // data from PHP to JS
      const initialSchedules = <?= json_encode($weekSchedules, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
      const allTeachers = <?= json_encode($listTeachers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    </script>

    <script>
      $(function() {
        // UI state
        let rows = initialSchedules.slice(); // copy
        let filtered = rows.slice();
        const perPage = 10;
        let page = 1;

        // Elements
        const $tbody = $('#jadwalTbody');
        const $total = $('#totalCount');
        const $pageNum = $('#pageNum');
        const $search = $('#searchBox');
        const $filterDay = $('#filterDay');
        const $filterNip = $('#filterNip');
        const $startDate = $('#startDate');
        const $endDate = $('#endDate');

        // render
        function render() {
          // apply pagination
          const start = (page - 1) * perPage;
          const pageRows = filtered.slice(start, start + perPage);

          $tbody.empty();
          if (pageRows.length === 0) {
            $tbody.append('<tr><td colspan="4" class="text-center small-muted">Tidak ada jadwal.</td></tr>');
          } else {
            pageRows.forEach(r => {
              const hariBadge = getDayBadge(r.hari_piket);
              const tr = $('<tr>');
              tr.append(`<td>${escapeHtml(r.nip)}</td>`);
              tr.append(`<td>${hariBadge} ${escapeHtml(r.hari_piket||'')}</td>`);
              tr.append(`<td>${escapeHtml(r.tanggal_piket || '')}</td>`);
              const aksi = $('<td>');
              const editBtn = $(`<button class="btn btn-sm btn-warning me-1" title="Edit"><i class="bi bi-pencil"></i></button>`);
              editBtn.on('click', () => openEdit(r));
              const delBtn = $(`<button class="btn btn-sm btn-danger" title="Hapus"><i class="bi bi-trash"></i></button>`);
              delBtn.on('click', () => deleteRow(r.nip));
              aksi.append(editBtn, delBtn);
              tr.append(aksi);
              $tbody.append(tr);
            });
          }
          $total.text(filtered.length);
          $pageNum.text(page);
        }

        function getDayBadge(hari) {
          if (!hari) return '';
          const map = {
            'Senin': '<span class="badge bg-primary me-1">Senin</span>',
            'Selasa': '<span class="badge bg-danger me-1">Selasa</span>',
            'Rabu': '<span class="badge bg-success me-1">Rabu</span>',
            'Kamis': '<span class="badge bg-warning text-dark me-1">Kamis</span>',
            'Jumat': '<span class="badge bg-info me-1">Jumat</span>'
          };
          return map[hari] || `<span class="badge bg-secondary me-1">${hari}</span>`;
        }

        function escapeHtml(s) {
          return (s === null || s === undefined) ? '' : $('<div>').text(s).html();
        }

        // filtering pipeline
        function applyFilters() {
          const q = $search.val().trim().toLowerCase();
          const day = $filterDay.val();
          const nip = $filterNip.val();
          const sdate = $startDate.val();
          const edate = $endDate.val();

          filtered = rows.filter(r => {
            // date filter
            if (sdate && edate && r.tanggal_piket) {
              if (r.tanggal_piket < sdate || r.tanggal_piket > edate) return false;
            }
            if (day && r.hari_piket && r.hari_piket !== day) return false;
            if (nip && r.nip && r.nip !== nip) return false;
            if (q) {
              const combined = ((r.nip || '') + ' ' + (r.hari_piket || '') + ' ' + (r.tanggal_piket || '')).toLowerCase();
              if (!combined.includes(q)) return false;
            }
            return true;
          });

          // reset page if out of bounds
          const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
          if (page > totalPages) page = totalPages;
          render();
        }

        // live search and filters
        $search.on('input', () => {
          page = 1;
          applyFilters();
        });
        $filterDay.on('change', () => {
          page = 1;
          applyFilters();
        });
        $filterNip.on('change', () => {
          page = 1;
          applyFilters();
        });
        $('#applyDateFilter').on('click', () => {
          page = 1;
          applyFilters();
        });
        $('#clearDateFilter').on('click', () => {
          $startDate.val('');
          $endDate.val('');
          page = 1;
          applyFilters();
        });

        // pagination
        $('#nextPage').on('click', () => {
          const totalPages = Math.ceil(filtered.length / perPage);
          if (page < totalPages) page++;
          render();
        });
        $('#prevPage').on('click', () => {
          if (page > 1) page--;
          render();
        });

        // init form submission (AJAX save)
        $('#jadwalForm').on('submit', function(e) {
          e.preventDefault();
          const action = $('#formAction').val();
          const nip = $('#nip').val();
          const hari = $('#hari_piket').val();
          const tanggal = $('#tanggal_piket').val();
          if (!nip || !hari || !tanggal) {
            Swal.fire('Validasi', 'Semua field wajib diisi', 'warning');
            return;
          }

          // confirm when duplicate exists
          const dup = rows.find(r => r.nip === nip && r.tanggal_piket === tanggal);
          if (dup && action === 'tambah') {
            Swal.fire({
              title: 'Duplikasi terdeteksi',
              text: 'Sudah ada jadwal untuk guru ini di tanggal yang sama. Lanjutkan dan timpa?',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Timpa',
              cancelButtonText: 'Batal'
            }).then(result => {
              if (result.isConfirmed) doSave(nip, hari, tanggal, true);
            });
            return;
          }
          doSave(nip, hari, tanggal, false);
        });

        function doSave(nip, hari, tanggal, force = false) {
          $.post('<?= basename(__FILE__) ?>', {
            action: 'save',
            nip: nip,
            hari_piket: hari,
            tanggal_piket: tanggal,
            force_update: force ? 1 : 0
          }, function(resp) {
            if (!resp) {
              Swal.fire('Error', 'Tidak ada response dari server', 'error');
              return;
            }
            if (resp.ok) {
              Swal.fire('Sukses', resp.msg, 'success');
              // update local rows: if exists update, else push
              const idx = rows.findIndex(r => r.nip === nip);
              if (idx >= 0) {
                rows[idx].hari_piket = hari;
                rows[idx].tanggal_piket = tanggal;
              } else {
                rows.push({
                  nip: nip,
                  hari_piket: hari,
                  tanggal_piket: tanggal
                });
              }
              $('#formAction').val('tambah');
              $('#formTitle').text('Tambah Jadwal Baru');
              $('#jadwalForm')[0].reset();
              page = 1;
              applyFilters();
            } else {
              Swal.fire('Gagal', resp.msg, 'error');
            }
          }, 'json').fail(() => Swal.fire('Error', 'Gagal menghubungi server', 'error'));
        }

        // open edit
        function openEdit(row) {
          $('#nip').val(row.nip);
          $('#hari_piket').val(row.hari_piket);
          $('#tanggal_piket').val(row.tanggal_piket);
          $('#formAction').val('tambah'); // still use save endpoint; it updates by nip
          $('#formTitle').text('Edit Jadwal (NIP: ' + row.nip + ')');
          // scroll to form
          $('html,body').animate({
            scrollTop: 0
          }, 300);
        }

        // delete
        function deleteRow(nip) {
          Swal.fire({
            title: 'Hapus?',
            text: 'Yakin ingin menghapus jadwal untuk NIP ' + nip + ' ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
          }).then(res => {
            if (!res.isConfirmed) return;
            $.post('<?= basename(__FILE__) ?>', {
              action: 'delete',
              nip: nip
            }, function(resp) {
              if (resp && resp.ok) {
                Swal.fire('Terhapus', resp.msg, 'success');
                rows = rows.filter(r => r.nip !== nip);
                applyFilters();
              } else {
                Swal.fire('Gagal', resp ? resp.msg : 'Error', 'error');
              }
            }, 'json').fail(() => Swal.fire('Error', 'Tidak bisa hubungi server', 'error'));
          });
        }

        // reset form
        $('#resetForm').on('click', function() {
          $('#jadwalForm')[0].reset();
          $('#formAction').val('tambah');
          $('#formTitle').text('Tambah Jadwal Baru');
        });

        // initial populate + filters
        applyFilters();

        // Exports
        $('#exportCsv').on('click', () => {
          // server-side CSV fallback for current filtered range
          const s = $startDate.val() || '<?= $weekStart ?>';
          const e = $endDate.val() || '<?= $weekEnd ?>';
          // send POST to server to download CSV
          const form = $('<form method="post" action="<?= basename(__FILE__) ?>"></form>');
          form.append($('<input>').attr('type', 'hidden').attr('name', 'action').val('export_csv'));
          form.append($('<input>').attr('type', 'hidden').attr('name', 'start').val(s));
          form.append($('<input>').attr('type', 'hidden').attr('name', 'end').val(e));
          $('body').append(form);
          form.submit();
          form.remove();
        });

        // Excel via SheetJS - build workbook from filtered rows
        $('#exportXlsx').on('click', () => {
          const data = filtered.map(r => ({
            NIP: r.nip,
            Hari: r.hari_piket,
            Tanggal: r.tanggal_piket || ''
          }));
          /* create worksheet */
          const ws = XLSX.utils.json_to_sheet(data);
          const wb = XLSX.utils.book_new();
          XLSX.utils.book_append_sheet(wb, ws, "Jadwal");
          XLSX.writeFile(wb, "jadwal_export.xlsx");
        });

        // PDF via html2canvas + jsPDF (capture the table area)
        $('#exportPdf').on('click', async () => {
          Swal.fire({
            title: 'Mempersiapkan PDF...',
            didOpen: () => Swal.showLoading()
          });
          const elt = document.getElementById('jadwalTable');
          try {
            const canvas = await html2canvas(elt, {
              scale: 2
            });
            const imgData = canvas.toDataURL('image/png');
            const {
              jsPDF
            } = window.jspdf;
            const doc = new jsPDF({
              orientation: 'landscape',
              unit: 'pt',
              format: 'a4'
            });
            const imgProps = doc.getImageProperties(imgData);
            const pdfWidth = doc.internal.pageSize.getWidth();
            const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
            doc.addImage(imgData, 'PNG', 20, 20, pdfWidth - 40, pdfHeight);
            doc.save('jadwal_export.pdf');
            Swal.close();
          } catch (err) {
            Swal.fire('Gagal', 'Tidak bisa membuat PDF: ' + err, 'error');
          }
        });

        // Dark mode toggle
        const applyDark = (v) => {
          if (v) document.documentElement.classList.add('dark');
          else document.documentElement.classList.remove('dark');
          localStorage.setItem('jadwal_dark', v ? '1' : '0');
        };
        $('#toggleDark').on('click', () => {
          applyDark(localStorage.getItem('jadwal_dark') !== '1');
        });
        applyDark(localStorage.getItem('jadwal_dark') === '1');

      });
    </script>

  </body>

</html>