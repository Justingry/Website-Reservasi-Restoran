<?php
session_start();

// Wajib login untuk melakukan reservasi meja
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../koneksi.php';

$db       = $conn ?? ($koneksi ?? null);
$idUser   = (int)$_SESSION['id_user'];
$roleUser = strtolower(trim($_SESSION['role'] ?? 'pelanggan'));
$isAdmin  = $roleUser === 'admin';

// Ambil pesan error jika ada redirect dari ringkasan_booking.php
$errorMsg = $_SESSION['booking_error'] ?? '';
unset($_SESSION['booking_error']);

// Isi ulang form jika user kembali dari halaman ringkasan untuk mengubah data
$draft = $_SESSION['booking_draft'] ?? [];
$today = date('Y-m-d');

$tanggalValue = $draft['tanggal_reservasi'] ?? $today;
$waktuValue   = $draft['waktu_reservasi'] ?? '19:00';
$tamuValue    = $draft['jumlah_tamu'] ?? '';
$metodeValue  = $draft['metode_pembayaran'] ?? 'transfer';

// Daftar slot jam operasional restoran: 11:00 - 22:00 (interval 30 menit)
$jamSlots = [];
for ($hour = 11; $hour <= 22; $hour++) {
    $jamSlots[] = sprintf('%02d:00', $hour);
    if ($hour < 22) {
        $jamSlots[] = sprintf('%02d:30', $hour);
    }
}

function labelMejaUser(int $jumlahTamu): string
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
    return count($hasil) === 1 ? $hasil[0] . ' KURSI' : implode(' + ', $hasil) . ' KURSI';
}

function formatMetodeUser(?string $metode): string
{
    $m = strtolower(trim((string)$metode));
    if ($m === 'credit_card') return 'CREDIT CARD';
    if ($m === 'cash') return 'CASH';
    if ($m === 'transfer') return 'TRANSFER';
    return $m !== '' ? strtoupper($m) : '-';
}

// Ambil riwayat & status reservasi terbaru milik user langsung dari database
$riwayatReservasi = [];
if ($db instanceof mysqli) {
    $stmtHist = $db->prepare("
        SELECT
            r.kode_booking,
            r.tanggal_reservasi,
            r.waktu_reservasi,
            r.jumlah_tamu,
            r.status,
            r.total_harga,
            p.metode_pembayaran
        FROM reservasi r
        LEFT JOIN pembayaran p ON p.id_reservasi = r.id_reservasi
        WHERE r.id_user = ?
        ORDER BY r.id_reservasi DESC
    ");
    if ($stmtHist) {
        $stmtHist->bind_param('i', $idUser);
        $stmtHist->execute();
        $resHist = $stmtHist->get_result();
        while ($row = $resHist->fetch_assoc()) {
            $riwayatReservasi[] = $row;
        }
        $stmtHist->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Table — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>
<body class="page-menu page-book">
  <!-- Header / Navbar -->
  <header class="navbar navbar--solid">
    <div class="navbar-inner">
      <a href="../index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <img src="../foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Utama">
        <?php if ($isAdmin): ?>
          <a href="admin.php" class="nav-item">MENUS</a>
          <a href="akun.php" class="nav-item">ACCOUNT</a>
          <a href="admin_table.php" class="nav-item">TABLE</a>
        <?php else: ?>
          <a href="menu.php" class="nav-item">MENUS</a>
          <a href="akun.php" class="nav-item">ACCOUNT</a>
          <a href="booktable.php" class="btn-book btn-book--nav btn-book--active" aria-current="page">
            <span class="btn-book__text">BOOK TABLE</span>
            <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <!-- Konten Form Book Table & Status Reservasi User -->
  <main class="book-page book-page--stack">
    <section class="book-card" aria-label="Form Reservasi Meja">
      <h1 class="book-card__title">BOOK TABLE</h1>

      <?php if ($errorMsg !== ''): ?>
        <div class="book-alert book-alert--error" role="alert">
          <?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="ringkasan_booking.php" class="book-form" id="bookTableForm" novalidate>
        <input type="hidden" name="action" value="preview_booking">

        <div class="book-grid-3">
          <!-- Tanggal Masuk (Kalender) -->
          <div class="book-field">
            <label for="tanggal_reservasi" class="book-label">TANGGAL MASUK</label>
            <div class="book-input-wrap">
              <input
                type="date"
                id="tanggal_reservasi"
                name="tanggal_reservasi"
                class="book-control book-control--date"
                min="<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>"
                value="<?php echo htmlspecialchars($tanggalValue, ENT_QUOTES, 'UTF-8'); ?>"
                required
              >
            </div>
          </div>

          <!-- Jam Masuk (Dropdown 11:00 - 22:00 interval 30 menit) -->
          <div class="book-field">
            <label for="waktu_reservasi" class="book-label">JAM MASUK</label>
            <div class="book-input-wrap book-input-wrap--select">
              <select id="waktu_reservasi" name="waktu_reservasi" class="book-control book-control--select" required>
                <?php foreach ($jamSlots as $slot): ?>
                  <?php $displaySlot = str_replace(':', '.', $slot); ?>
                  <option value="<?php echo $slot; ?>" <?php echo ($waktuValue === $slot) ? 'selected' : ''; ?>>
                    <?php echo $displaySlot; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Jumlah Orang (Ketik angka saja) -->
          <div class="book-field">
            <label for="jumlah_tamu" class="book-label">JUMLAH ORANG</label>
            <div class="book-input-wrap">
              <input
                type="text"
                id="jumlah_tamu"
                name="jumlah_tamu"
                class="book-control book-control--number"
                inputmode="numeric"
                pattern="[0-9]+"
                maxlength="3"
                placeholder="1"
                value="<?php echo htmlspecialchars((string)$tamuValue, ENT_QUOTES, 'UTF-8'); ?>"
                autocomplete="off"
                required
              >
            </div>
          </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="book-payment-row">
          <label for="metode_pembayaran" class="book-label book-label--inline">METODE PEMBAYARAN</label>
          <div class="book-input-wrap book-input-wrap--select book-payment-select">
            <select id="metode_pembayaran" name="metode_pembayaran" class="book-control book-control--select" required>
              <option value="transfer" <?php echo ($metodeValue === 'transfer') ? 'selected' : ''; ?>>Transfer</option>
              <option value="cash" <?php echo ($metodeValue === 'cash') ? 'selected' : ''; ?>>Cash</option>
              <option value="credit_card" <?php echo ($metodeValue === 'credit_card') ? 'selected' : ''; ?>>Credit Card</option>
            </select>
          </div>
        </div>

        <button type="submit" class="btn-book-primary">CONTINUE</button>
      </form>
    </section>

    <!-- Status Reservasi User (Real-Time dari Database) -->
    <section class="book-card book-card--history" aria-label="Status Reservasi Saya">
      <div class="book-history__header">
        <h2 class="book-history__title">STATUS RESERVASI SAYA</h2>
        <p class="book-history__subtitle">Status diperbarui langsung sesuai konfirmasi dari admin.</p>
      </div>

      <?php if (empty($riwayatReservasi)): ?>
        <p class="book-history__empty">Kamu belum memiliki reservasi meja.</p>
      <?php else: ?>
        <div class="admin-table-box">
          <div class="admin-table-wrap">
            <table class="admin-table admin-table--luxury book-history-table">
              <thead>
                <tr>
                  <th class="col-left">KODE</th>
                  <th class="col-left">JADWAL &amp; MEJA</th>
                  <th class="col-center">TAMU</th>
                  <th class="col-left">METODE &amp; DP</th>
                  <th class="col-center">STATUS</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatReservasi as $item): ?>
                  <?php
                    $st = strtolower(trim($item['status'] ?? 'pending'));
                    if ($st === 'confirmed') {
                        $stLabel = 'APPROVED';
                        $stClass = 'user-status-pill--confirmed';
                    } elseif ($st === 'cancelled') {
                        $stLabel = 'DITOLAK';
                        $stClass = 'user-status-pill--cancelled';
                    } else {
                        $stLabel = 'TERTAHAN';
                        $stClass = 'user-status-pill--pending';
                    }
                    $tgl = !empty($item['tanggal_reservasi']) ? date('d/m/Y', strtotime($item['tanggal_reservasi'])) : '-';
                    $jam = !empty($item['waktu_reservasi']) ? str_replace(':', '.', substr($item['waktu_reservasi'], 0, 5)) : '-';
                  ?>
                  <tr>
                    <td class="col-left col-kode"><?php echo htmlspecialchars($item['kode_booking'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="col-left">
                      <div class="cell-primary"><?php echo $tgl; ?> &middot; <?php echo $jam; ?></div>
                      <div class="cell-sub"><?php echo htmlspecialchars(labelMejaUser((int)$item['jumlah_tamu']), ENT_QUOTES, 'UTF-8'); ?></div>
                    </td>
                    <td class="col-center col-tamu"><?php echo (int)$item['jumlah_tamu']; ?></td>
                    <td class="col-left">
                      <div class="cell-primary">Rp <?php echo number_format((float)$item['total_harga'], 0, ',', '.'); ?></div>
                      <div class="cell-sub"><?php echo htmlspecialchars(formatMetodeUser($item['metode_pembayaran'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                    </td>
                    <td class="col-center">
                      <span class="user-status-pill <?php echo $stClass; ?>"><?php echo $stLabel; ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <script>
    (function () {
      const tamuInput = document.getElementById('jumlah_tamu');
      const form = document.getElementById('bookTableForm');

      // Pastikan hanya angka bulat positif yang bisa diketik atau ditempel
      if (tamuInput) {
        tamuInput.addEventListener('input', function () {
          let cleaned = this.value.replace(/[^0-9]/g, '');
          if (cleaned.length > 1 && cleaned.startsWith('0')) {
            cleaned = cleaned.replace(/^0+/, '');
          }
          if (cleaned === '0') {
            cleaned = '';
          }
          this.value = cleaned;
        });

        tamuInput.addEventListener('keydown', function (e) {
          const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
          if (allowed.includes(e.key) || e.ctrlKey || e.metaKey) return;
          if (!/^[0-9]$/.test(e.key)) {
            e.preventDefault();
          }
        });
      }

      if (form) {
        form.addEventListener('submit', function (e) {
          const val = parseInt(tamuInput.value, 10);
          if (isNaN(val) || val < 1) {
            e.preventDefault();
            tamuInput.focus();
            alert('Masukkan jumlah orang minimal 1 (angka saja).');
          }
        });
      }
    })();
  </script>
</body>
</html>