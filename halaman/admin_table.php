<?php
session_start();

// Guard khusus Admin
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
if (strtolower(trim($_SESSION['role'] ?? '')) !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak tersedia. Periksa file koneksi.php.');
}

/**
 * Hitung label kombinasi meja (2, 4, 6, 8) sesuai jumlah tamu
 */
function labelKombinasiMeja(int $jumlahTamu): string
{
    $hasil = [];
    $sisa  = max(1, $jumlahTamu);

    while ($sisa > 8) {
        $hasil[] = 8;
        $sisa   -= 8;
    }

    if ($sisa <= 2) {
        $hasil[] = 2;
    } elseif ($sisa <= 4) {
        $hasil[] = 4;
    } elseif ($sisa <= 6) {
        $hasil[] = 6;
    } else {
        $hasil[] = 8;
    }

    return count($hasil) === 1
        ? $hasil[0] . ' KURSI'
        : implode(' + ', $hasil) . ' KURSI';
}

function formatRpAdmin(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatMetodeAdmin(?string $metode): string
{
    $m = strtolower(trim((string)$metode));
    if ($m === 'credit_card') return 'CREDIT CARD';
    if ($m === 'cash') return 'CASH';
    if ($m === 'transfer') return 'TRANSFER';
    return $m !== '' ? strtoupper($m) : '-';
}

// Proses POST (Tambah Meja, Hapus Meja, Update Status Reservasi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_meja') {
        $nomorMeja = (int)($_POST['nomor_meja'] ?? 0);
        $kapasitas = (int)($_POST['kapasitas'] ?? 0);
        $nominalDp = (float)($_POST['nominal_dp'] ?? 0);

        if ($nomorMeja < 1 || $kapasitas < 1 || $nominalDp < 0) {
            $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Nomor meja, kapasitas, dan nominal DP harus diisi dengan benar.'];
        } else {
            // Cek apakah nomor meja sudah ada
            $cek = $db->prepare("SELECT id_meja FROM meja WHERE nomor_meja = ? LIMIT 1");
            $exists = false;
            if ($cek) {
                $cek->bind_param('i', $nomorMeja);
                $cek->execute();
                $cek->store_result();
                $exists = $cek->num_rows > 0;
                $cek->close();
            }

            if ($exists) {
                $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Meja nomor ' . $nomorMeja . ' sudah terdaftar.'];
            } else {
                $stmt = $db->prepare("INSERT INTO meja (nomor_meja, kapasitas, nominal_dp) VALUES (?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('iid', $nomorMeja, $kapasitas, $nominalDp);
                    if ($stmt->execute()) {
                        $_SESSION['admin_table_flash'] = ['type' => 'success', 'msg' => 'Meja ' . str_pad((string)$nomorMeja, 2, '0', STR_PAD_LEFT) . ' berhasil ditambahkan.'];
                    } else {
                        $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Gagal menambahkan meja: ' . $stmt->error];
                    }
                    $stmt->close();
                }
            }
        }
        header('Location: admin_table.php?tab=meja');
        exit;
    }

    if ($action === 'hapus_meja') {
        $idMeja = (int)($_POST['id_meja'] ?? 0);
        if ($idMeja > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM meja WHERE id_meja = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $idMeja);
                    if ($stmt->execute()) {
                        $_SESSION['admin_table_flash'] = ['type' => 'success', 'msg' => 'Meja berhasil dihapus dari database.'];
                    } else {
                        $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Meja tidak bisa dihapus karena masih terhubung dengan data reservasi.'];
                    }
                    $stmt->close();
                }
            } catch (Throwable $e) {
                $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Meja tidak bisa dihapus karena masih terhubung dengan data reservasi.'];
            }
        }
        header('Location: admin_table.php?tab=meja');
        exit;
    }

    if ($action === 'update_status') {
        $idReservasi = (int)($_POST['id_reservasi'] ?? 0);
        $statusBaru  = strtolower(trim($_POST['status'] ?? ''));
        $allowed     = ['pending', 'confirmed', 'cancelled'];

        if ($idReservasi > 0 && in_array($statusBaru, $allowed, true)) {
            $statusBayar = $statusBaru === 'confirmed'
                ? 'paid'
                : ($statusBaru === 'cancelled' ? 'failed' : 'pending');

            $db->begin_transaction();
            try {
                $stmtRes = $db->prepare("UPDATE reservasi SET status = ? WHERE id_reservasi = ? LIMIT 1");
                if (!$stmtRes) {
                    throw new Exception('Gagal update reservasi.');
                }
                $stmtRes->bind_param('si', $statusBaru, $idReservasi);
                $stmtRes->execute();
                $stmtRes->close();

                $stmtPay = $db->prepare("UPDATE pembayaran SET status = ? WHERE id_reservasi = ?");
                if ($stmtPay) {
                    $stmtPay->bind_param('si', $statusBayar, $idReservasi);
                    $stmtPay->execute();
                    $stmtPay->close();
                }

                $db->commit();

                $labelStatus = $statusBaru === 'confirmed' ? 'APPROVED' : ($statusBaru === 'cancelled' ? 'DITOLAK' : 'TERTAHAN');
                $_SESSION['admin_table_flash'] = ['type' => 'success', 'msg' => 'Status reservasi berhasil diubah menjadi ' . $labelStatus . '.'];
            } catch (Throwable $e) {
                $db->rollback();
                $_SESSION['admin_table_flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui status reservasi.'];
            }
        }
        header('Location: admin_table.php?tab=reservasi');
        exit;
    }
}

$activeTab = (($_GET['tab'] ?? 'meja') === 'reservasi') ? 'reservasi' : 'meja';
$flash     = $_SESSION['admin_table_flash'] ?? null;
unset($_SESSION['admin_table_flash']);

// Ambil data Page 1: Daftar Meja
$daftarMeja     = [];
$totalKapasitas = 0;
$nextNomorMeja  = 1;

$resMeja = $db->query("SELECT id_meja, nomor_meja, kapasitas, nominal_dp FROM meja ORDER BY nomor_meja ASC, id_meja ASC");
if ($resMeja) {
    while ($row = $resMeja->fetch_assoc()) {
        $daftarMeja[]    = $row;
        $totalKapasitas += (int)$row['kapasitas'];
        if ((int)$row['nomor_meja'] >= $nextNomorMeja) {
            $nextNomorMeja = (int)$row['nomor_meja'] + 1;
        }
    }
}

// Ambil data Page 2: Daftar Reservasi + User + Pembayaran
$daftarReservasi = [];
$totalReservasi  = 0;
$tamuAktif       = 0;
$totalPending    = 0;
$totalDpApproved = 0.0;

$sqlRes = "
    SELECT
        r.id_reservasi,
        r.kode_booking,
        r.tanggal_reservasi,
        r.waktu_reservasi,
        r.jumlah_tamu,
        r.status,
        r.total_harga,
        u.nama_lengkap,
        p.metode_pembayaran
    FROM reservasi r
    LEFT JOIN user u ON u.id_user = r.id_user
    LEFT JOIN pembayaran p ON p.id_reservasi = r.id_reservasi
    ORDER BY r.tanggal_reservasi DESC, r.waktu_reservasi DESC, r.id_reservasi DESC
";
$resBooking = $db->query($sqlRes);
if ($resBooking) {
    while ($row = $resBooking->fetch_assoc()) {
        $daftarReservasi[] = $row;
        $totalReservasi++;

        $st   = strtolower(trim($row['status'] ?? 'pending'));
        $tamu = (int)$row['jumlah_tamu'];
        $dp   = (float)$row['total_harga'];

        if ($st !== 'cancelled') {
            $tamuAktif += $tamu;
        }
        if ($st === 'pending') {
            $totalPending++;
        }
        if ($st === 'confirmed') {
            $totalDpApproved += $dp;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Meja &amp; Reservasi — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>
<body class="page-menu page-admin">
  <!-- Header / Navbar Admin -->
  <header class="navbar navbar--solid">
    <div class="navbar-inner">
      <a href="../index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <img src="../foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Admin">
        <a href="admin.php" class="nav-item">MENUS</a>
        <a href="akun.php" class="nav-item">ACCOUNT</a>
        <a href="admin_table.php" class="nav-item active" aria-current="page">TABLE</a>
      </nav>
    </div>
  </header>

  <main class="admin-page admin-table-page">
    <?php if ($flash): ?>
      <div class="admin-flash <?php echo $flash['type'] === 'success' ? 'admin-flash--success' : 'admin-flash--error'; ?>" role="status">
        <?php echo htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <!-- Switcher 01 · MEJA | 02 · RESERVASI -->
    <div class="admin-subnav">
      <div class="admin-subnav__tabs" role="tablist" aria-label="Halaman Kelola Meja dan Reservasi">
        <a href="admin_table.php?tab=meja" class="admin-subnav__tab <?php echo $activeTab === 'meja' ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo $activeTab === 'meja' ? 'true' : 'false'; ?>">
          01 &middot; MEJA
        </a>
        <a href="admin_table.php?tab=reservasi" class="admin-subnav__tab <?php echo $activeTab === 'reservasi' ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo $activeTab === 'reservasi' ? 'true' : 'false'; ?>">
          02 &middot; RESERVASI
        </a>
      </div>
      <div class="admin-subnav__page">
        <?php echo $activeTab === 'meja' ? 'HALAMAN 1 DARI 2' : 'HALAMAN 2 DARI 2'; ?>
      </div>
    </div>

    <?php if ($activeTab === 'meja'): ?>
      <!-- HALAMAN 1: DAFTAR MEJA -->
      <section class="admin-card admin-card--subpage" aria-label="Daftar Meja">
        <div class="admin-card__header admin-card__header--tight">
          <div>
            <h1 class="admin-card__title">DAFTAR MEJA</h1>
            <p class="admin-card__subtitle">KELOLA NOMOR MEJA, KAPASITAS KURSI, DAN NOMINAL DP.</p>
          </div>
          <button type="button" class="btn-admin-add" id="btnTambahMeja">+ TAMBAH MEJA</button>
        </div>

        <div class="admin-table-box">
          <div class="admin-table-wrap">
            <table class="admin-table admin-table--luxury">
              <thead>
                <tr>
                  <th class="col-no">NO</th>
                  <th class="col-nama">NOMOR MEJA</th>
                  <th class="col-kat">KAPASITAS</th>
                  <th class="col-harga">NOMINAL DP</th>
                  <th class="col-aksi">AKSI</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($daftarMeja)): ?>
                  <tr>
                    <td colspan="5" class="admin-empty">Belum ada data meja. Klik <strong>+ TAMBAH MEJA</strong> untuk menambahkan.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($daftarMeja as $idx => $m): ?>
                    <tr>
                      <td class="col-no"><?php echo $idx + 1; ?></td>
                      <td class="col-nama">MEJA <?php echo str_pad((string)(int)$m['nomor_meja'], 2, '0', STR_PAD_LEFT); ?></td>
                      <td class="col-kat">
                        <span class="admin-badge"><?php echo (int)$m['kapasitas']; ?> KURSI</span>
                      </td>
                      <td class="col-harga"><?php echo formatRpAdmin((float)$m['nominal_dp']); ?></td>
                      <td class="col-aksi">
                        <form method="POST" action="admin_table.php" onsubmit="return confirm('Yakin ingin menghapus Meja <?php echo str_pad((string)(int)$m['nomor_meja'], 2, '0', STR_PAD_LEFT); ?>?');">
                          <input type="hidden" name="action" value="hapus_meja">
                          <input type="hidden" name="id_meja" value="<?php echo (int)$m['id_meja']; ?>">
                          <button type="submit" class="btn-admin-delete">HAPUS</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="admin-card__footer">
          <span>MENAMPILKAN <?php echo count($daftarMeja); ?> MEJA</span>
          <span class="admin-card__footer-gold">TOTAL KAPASITAS &middot; <?php echo $totalKapasitas; ?> KURSI</span>
        </div>
      </section>
    <?php else: ?>
      <!-- HALAMAN 2: DAFTAR RESERVASI MEJA -->
      <section class="admin-card admin-card--subpage" aria-label="Daftar Reservasi Meja">
        <div class="admin-card__header admin-card__header--tight">
          <div>
            <h1 class="admin-card__title">DAFTAR RESERVASI MEJA</h1>
            <p class="admin-card__subtitle">PANTAU PEMESANAN TAMU DAN KELOLA STATUS RESERVASI.</p>
          </div>
        </div>

        <!-- 4 Kartu KPI -->
        <div class="admin-kpi-grid">
          <div class="admin-kpi-card">
            <div class="admin-kpi-label">TOTAL RESERVASI</div>
            <div class="admin-kpi-value"><?php echo $totalReservasi; ?> BOOKING</div>
          </div>
          <div class="admin-kpi-card">
            <div class="admin-kpi-label">TAMU AKTIF</div>
            <div class="admin-kpi-value"><?php echo $tamuAktif; ?> ORANG</div>
          </div>
          <div class="admin-kpi-card">
            <div class="admin-kpi-label">TERTAHAN (PENDING)</div>
            <div class="admin-kpi-value"><?php echo $totalPending; ?></div>
          </div>
          <div class="admin-kpi-card">
            <div class="admin-kpi-label">TOTAL DP APPROVED</div>
            <div class="admin-kpi-value"><?php echo formatRpAdmin($totalDpApproved); ?></div>
          </div>
        </div>

        <div class="admin-table-box">
          <div class="admin-table-wrap">
            <table class="admin-table admin-table--luxury admin-table--reservasi">
              <thead>
                <tr>
                  <th class="col-left">KODE</th>
                  <th class="col-left">PELANGGAN</th>
                  <th class="col-left">JADWAL &amp; MEJA</th>
                  <th class="col-center">TAMU</th>
                  <th class="col-left">METODE &amp; DP</th>
                  <th class="col-center">STATUS</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($daftarReservasi)): ?>
                  <tr>
                    <td colspan="6" class="admin-empty">Belum ada reservasi yang masuk.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($daftarReservasi as $r): ?>
                    <?php
                      $st = strtolower(trim($r['status'] ?? 'pending'));
                      $stClass = $st === 'confirmed'
                          ? 'status-dd--confirmed'
                          : ($st === 'cancelled' ? 'status-dd--cancelled' : 'status-dd--pending');
                      $tglFmt = !empty($r['tanggal_reservasi']) ? date('d/m', strtotime($r['tanggal_reservasi'])) : '-';
                      $jamFmt = !empty($r['waktu_reservasi']) ? str_replace(':', '.', substr($r['waktu_reservasi'], 0, 5)) : '-';
                      $mejaLabel = labelKombinasiMeja((int)$r['jumlah_tamu']);
                    ?>
                    <tr>
                      <td class="col-left col-kode"><?php echo htmlspecialchars($r['kode_booking'], ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="col-left"><?php echo htmlspecialchars(strtoupper($r['nama_lengkap'] ?? 'TAMU'), ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="col-left">
                        <div class="cell-primary"><?php echo $tglFmt; ?> &middot; <?php echo $jamFmt; ?></div>
                        <div class="cell-sub"><?php echo htmlspecialchars($mejaLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                      </td>
                      <td class="col-center col-tamu"><?php echo (int)$r['jumlah_tamu']; ?></td>
                      <td class="col-left">
                        <div class="cell-primary"><?php echo formatRpAdmin((float)$r['total_harga']); ?></div>
                        <div class="cell-sub"><?php echo htmlspecialchars(formatMetodeAdmin($r['metode_pembayaran'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                      </td>
                      <td class="col-center">
                        <form method="POST" action="admin_table.php" class="status-dd-form">
                          <input type="hidden" name="action" value="update_status">
                          <input type="hidden" name="id_reservasi" value="<?php echo (int)$r['id_reservasi']; ?>">
                          <select name="status" class="status-dd <?php echo $stClass; ?>" onchange="this.form.submit()" aria-label="Status reservasi <?php echo htmlspecialchars($r['kode_booking'], ENT_QUOTES, 'UTF-8'); ?>">
                            <option value="confirmed" <?php echo $st === 'confirmed' ? 'selected' : ''; ?>>APPROVED</option>
                            <option value="pending" <?php echo $st === 'pending' ? 'selected' : ''; ?>>TERTAHAN</option>
                            <option value="cancelled" <?php echo $st === 'cancelled' ? 'selected' : ''; ?>>DITOLAK</option>
                          </select>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="admin-card__footer">
          <span>MENAMPILKAN <?php echo $totalReservasi; ?> RESERVASI</span>
          <span>TAMU AKTIF TIDAK TERMASUK RESERVASI DITOLAK</span>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <!-- Modal Tambah Meja -->
  <div class="admin-modal" id="modalTambahMeja" role="dialog" aria-modal="true" aria-labelledby="modalMejaTitle">
    <div class="admin-modal__dialog admin-modal__dialog--sm">
      <div class="admin-modal__header">
        <h2 class="admin-modal__title" id="modalMejaTitle">TAMBAH MEJA BARU</h2>
        <button type="button" class="admin-modal__close" id="btnCloseModalMeja" aria-label="Tutup">&times;</button>
      </div>
      <form method="POST" action="admin_table.php" class="admin-form">
        <input type="hidden" name="action" value="tambah_meja">

        <div class="admin-form__group">
          <label for="nomor_meja" class="admin-form__label">NOMOR MEJA</label>
          <input type="number" id="nomor_meja" name="nomor_meja" class="admin-form__input" min="1" value="<?php echo $nextNomorMeja; ?>" required>
        </div>

        <div class="admin-form__group">
          <label for="kapasitas" class="admin-form__label">KAPASITAS KURSI</label>
          <select id="kapasitas" name="kapasitas" class="admin-form__input" required>
            <option value="2">2 Kursi</option>
            <option value="4">4 Kursi</option>
            <option value="6" selected>6 Kursi</option>
            <option value="8">8 Kursi</option>
          </select>
        </div>

        <div class="admin-form__group">
          <label for="nominal_dp" class="admin-form__label">NOMINAL DP (RP)</label>
          <input type="number" id="nominal_dp" name="nominal_dp" class="admin-form__input" min="0" step="5000" value="70000" required>
        </div>

        <div class="admin-form__actions">
          <button type="button" class="btn-admin-cancel" id="btnCancelModalMeja">BATAL</button>
          <button type="submit" class="btn-admin-save">SIMPAN MEJA</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('modalTambahMeja');
      const btnOpen = document.getElementById('btnTambahMeja');
      const btnClose = document.getElementById('btnCloseModalMeja');
      const btnCancel = document.getElementById('btnCancelModalMeja');

      function closeModal() {
        if (modal) modal.classList.remove('is-open');
      }

      if (btnOpen && modal) {
        btnOpen.addEventListener('click', () => modal.classList.add('is-open'));
      }
      if (btnClose) btnClose.addEventListener('click', closeModal);
      if (btnCancel) btnCancel.addEventListener('click', closeModal);
      if (modal) {
        modal.addEventListener('click', (e) => {
          if (e.target === modal) closeModal();
        });
      }
    })();
  </script>
</body>
</html>