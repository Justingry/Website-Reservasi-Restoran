<?php
session_start();

// Wajib login untuk mengakses ringkasan & submit reservasi
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak tersedia. Periksa file koneksi.php.');
}

$idUser   = (int)$_SESSION['id_user'];
$roleUser = strtolower(trim($_SESSION['role'] ?? 'pelanggan'));
$isAdmin  = $roleUser === 'admin';

/**
 * Hitung kombinasi kapasitas meja (2, 4, 6, 8) sesuai jumlah tamu:
 * Contoh: 5 -> [6], 9 -> [8, 2], 11 -> [8, 4], 17 -> [8, 8, 2]
 */
function hitungKombinasiMeja(int $jumlahTamu): array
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

    return $hasil;
}

/**
 * Ambil data meja dari database, lalu cocokkan dengan kombinasi kapasitas
 * untuk mendapatkan id_meja utama dan total nominal DP.
 */
function alokasiMejaDariDatabase(mysqli $db, array $kombinasi, string $tanggal, string $waktu): array
{
    // Nilai DP default jika kapasitas tertentu belum ada di tabel meja
    $defaultDp = [
        2 => 50000.00,
        4 => 60000.00,
        6 => 70000.00,
        8 => 100000.00,
    ];

    // Ambil semua meja dari database
    $semuaMeja = [];
    $resMeja = $db->query("SELECT id_meja, nomor_meja, kapasitas, nominal_dp FROM meja ORDER BY kapasitas ASC, nomor_meja ASC");
    if ($resMeja) {
        while ($row = $resMeja->fetch_assoc()) {
            $kap = (int)$row['kapasitas'];
            $semuaMeja[$kap][] = [
                'id_meja'    => (int)$row['id_meja'],
                'nomor_meja' => (int)$row['nomor_meja'],
                'kapasitas'  => $kap,
                'nominal_dp' => (float)$row['nominal_dp'],
            ];
        }
    }

    // Ambil id_meja yang sudah terpakai di tanggal & jam yang sama (pending / confirmed)
    $terpakai = [];
    $stmtCek = $db->prepare(
        "SELECT id_meja FROM reservasi
         WHERE tanggal_reservasi = ? AND waktu_reservasi = ? AND status IN ('pending', 'confirmed')"
    );
    if ($stmtCek) {
        $waktuSql = strlen($waktu) === 5 ? $waktu . ':00' : $waktu;
        $stmtCek->bind_param('ss', $tanggal, $waktuSql);
        $stmtCek->execute();
        $resCek = $stmtCek->get_result();
        while ($r = $resCek->fetch_assoc()) {
            $terpakai[(int)$r['id_meja']] = true;
        }
        $stmtCek->close();
    }

    $mejaTerpilih  = [];
    $dipakaiDiSesi = [];
    $totalDp       = 0.0;
    $idMejaUtama   = 0;

    foreach ($kombinasi as $kap) {
        $kandidat = $semuaMeja[$kap] ?? [];
        $dipilih  = null;

        // Prioritas 1: meja dengan kapasitas pas yang belum dibooking & belum dipilih
        foreach ($kandidat as $m) {
            if (empty($terpakai[$m['id_meja']]) && empty($dipakaiDiSesi[$m['id_meja']])) {
                $dipilih = $m;
                break;
            }
        }

        // Prioritas 2: jika semua meja di slot itu terpakai atau DB hanya punya 1 baris per kapasitas
        if ($dipilih === null && !empty($kandidat)) {
            $dipilih = $kandidat[0];
        }

        if ($dipilih !== null) {
            $dipakaiDiSesi[$dipilih['id_meja']] = true;
            $mejaTerpilih[] = $dipilih;
            $totalDp       += $dipilih['nominal_dp'];
            if ($idMejaUtama === 0) {
                $idMejaUtama = $dipilih['id_meja'];
            }
        } else {
            $dpFallback = $defaultDp[$kap] ?? 70000.00;
            $mejaTerpilih[] = [
                'id_meja'    => 0,
                'nomor_meja' => 0,
                'kapasitas'  => $kap,
                'nominal_dp' => $dpFallback,
            ];
            $totalDp += $dpFallback;
        }
    }

    if ($idMejaUtama === 0 && !empty($semuaMeja)) {
        $firstGroup  = reset($semuaMeja);
        $idMejaUtama = $firstGroup[0]['id_meja'] ?? 0;
    }

    $labelMeja = count($kombinasi) === 1
        ? $kombinasi[0] . ' KURSI'
        : implode(' + ', $kombinasi) . ' KURSI';

    return [
        'kombinasi'     => $kombinasi,
        'label_meja'    => $labelMeja,
        'meja_terpilih' => $mejaTerpilih,
        'id_meja_utama' => $idMejaUtama,
        'total_dp'      => $totalDp,
    ];
}

function formatRupiah(float $angka): string
{
    return 'Rp. ' . number_format($angka, 0, ',', '.');
}

function formatMetodeLabel(string $metode): string
{
    $map = [
        'transfer'    => 'TRANSFER',
        'cash'        => 'CASH',
        'credit_card' => 'CREDIT CARD',
    ];
    return $map[$metode] ?? strtoupper($metode);
}

$allowedMetode = ['transfer', 'cash', 'credit_card'];
$allowedSlots  = [];
for ($h = 11; $h <= 22; $h++) {
    $allowedSlots[] = sprintf('%02d:00', $h);
    if ($h < 22) {
        $allowedSlots[] = sprintf('%02d:30', $h);
    }
}

$errorMsg      = '';
$isSuccessPage = (($_GET['status'] ?? '') === 'sukses');
$successData   = null;

// 1. Jika datang dari tombol CONTINUE di booktable.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview_booking') {
    $tanggal = trim($_POST['tanggal_reservasi'] ?? '');
    $waktu   = trim($_POST['waktu_reservasi'] ?? '');
    $tamuRaw = trim($_POST['jumlah_tamu'] ?? '');
    $metode  = strtolower(trim($_POST['metode_pembayaran'] ?? ''));

    $today = date('Y-m-d');

    if ($tanggal === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $tanggal < $today) {
        $_SESSION['booking_error'] = 'Tanggal masuk tidak valid atau sudah lewat.';
        header('Location: booktable.php');
        exit;
    }
    if (!in_array($waktu, $allowedSlots, true)) {
        $_SESSION['booking_error'] = 'Pilih jam masuk yang tersedia (11.00 - 22.00).';
        header('Location: booktable.php');
        exit;
    }
    if (!ctype_digit($tamuRaw) || (int)$tamuRaw < 1 || (int)$tamuRaw > 100) {
        $_SESSION['booking_error'] = 'Jumlah orang harus berupa angka bulat antara 1 sampai 100.';
        header('Location: booktable.php');
        exit;
    }
    if (!in_array($metode, $allowedMetode, true)) {
        $_SESSION['booking_error'] = 'Pilih metode pembayaran yang valid.';
        header('Location: booktable.php');
        exit;
    }

    $_SESSION['booking_draft'] = [
        'tanggal_reservasi' => $tanggal,
        'waktu_reservasi'   => $waktu,
        'jumlah_tamu'       => (int)$tamuRaw,
        'metode_pembayaran' => $metode,
    ];
    unset($_SESSION['booking_success']);
    $isSuccessPage = false;
}

// 2. Jika user menekan tombol SUBMIT di halaman ringkasan -> simpan ke database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_booking') {
    $draft = $_SESSION['booking_draft'] ?? null;
    if (!$draft) {
        header('Location: booktable.php');
        exit;
    }

    $tanggal = $draft['tanggal_reservasi'];
    $waktu   = $draft['waktu_reservasi'];
    $tamu    = (int)$draft['jumlah_tamu'];
    $metode  = $draft['metode_pembayaran'];

    $kombinasi = hitungKombinasiMeja($tamu);
    $alokasi   = alokasiMejaDariDatabase($db, $kombinasi, $tanggal, $waktu);

    if ($alokasi['id_meja_utama'] <= 0) {
        $errorMsg = 'Data meja belum tersedia di database. Hubungi admin untuk menambahkan data meja terlebih dahulu.';
    } else {
        $kodeBooking = 'GT-' . date('Ymd', strtotime($tanggal)) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $waktuSql    = strlen($waktu) === 5 ? $waktu . ':00' : $waktu;
        $statusAwal  = 'pending'; // Tertahan / menunggu konfirmasi admin (confirmed / pending / cancelled)
        $totalDp     = $alokasi['total_dp'];
        $idMejaUtama = $alokasi['id_meja_utama'];

        $db->begin_transaction();
        try {
            // Simpan ke tabel reservasi
            $stmtRes = $db->prepare(
                "INSERT INTO reservasi
                 (kode_booking, id_user, id_meja, tanggal_reservasi, waktu_reservasi, jumlah_tamu, status, total_harga)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmtRes) {
                throw new Exception('Gagal menyiapkan query reservasi.');
            }
            $stmtRes->bind_param(
                'siissisd',
                $kodeBooking,
                $idUser,
                $idMejaUtama,
                $tanggal,
                $waktuSql,
                $tamu,
                $statusAwal,
                $totalDp
            );
            if (!$stmtRes->execute()) {
                throw new Exception('Gagal menyimpan data reservasi: ' . $stmtRes->error);
            }
            $idReservasiBaru = (int)$stmtRes->insert_id;
            $stmtRes->close();

            // Simpan ke tabel pembayaran (status awal pending)
            $stmtPay = $db->prepare(
                "INSERT INTO pembayaran (id_reservasi, nominal_dp, metode_pembayaran, status)
                 VALUES (?, ?, ?, ?)"
            );
            if (!$stmtPay) {
                throw new Exception('Gagal menyiapkan query pembayaran.');
            }
            $stmtPay->bind_param('idss', $idReservasiBaru, $totalDp, $metode, $statusAwal);
            if (!$stmtPay->execute()) {
                throw new Exception('Gagal menyimpan data pembayaran: ' . $stmtPay->error);
            }
            $stmtPay->close();

            $db->commit();

            $_SESSION['booking_success'] = [
                'kode_booking'      => $kodeBooking,
                'tanggal_reservasi' => $tanggal,
                'waktu_reservasi'   => $waktu,
                'jumlah_tamu'       => $tamu,
                'label_meja'        => $alokasi['label_meja'],
                'metode_pembayaran' => $metode,
                'total_dp'          => $totalDp,
                'status'            => $statusAwal,
            ];
            unset($_SESSION['booking_draft']);

            header('Location: ringkasan_booking.php?status=sukses&kode=' . urlencode($kodeBooking));
            exit;
        } catch (Throwable $e) {
            $db->rollback();
            $errorMsg = 'Terjadi kesalahan saat menyimpan reservasi. Silakan coba lagi.';
        }
    }
}

// 3. Jika sedang di halaman sukses -> ambil STATUS TERBARU langsung dari database
if ($isSuccessPage) {
    $kodeLookup = trim($_GET['kode'] ?? ($_SESSION['booking_success']['kode_booking'] ?? ''));

    if ($kodeLookup !== '') {
        $stmtLive = $db->prepare(
            "SELECT
                r.kode_booking,
                r.tanggal_reservasi,
                r.waktu_reservasi,
                r.jumlah_tamu,
                r.status,
                r.total_harga,
                p.metode_pembayaran
             FROM reservasi r
             LEFT JOIN pembayaran p ON p.id_reservasi = r.id_reservasi
             WHERE r.kode_booking = ?
             LIMIT 1"
        );
        if ($stmtLive) {
            $stmtLive->bind_param('s', $kodeLookup);
            $stmtLive->execute();
            $resLive = $stmtLive->get_result();
            if ($resLive && $resLive->num_rows === 1) {
                $rowLive   = $resLive->fetch_assoc();
                $kombinasi = hitungKombinasiMeja((int)$rowLive['jumlah_tamu']);
                $labelMeja = count($kombinasi) === 1
                    ? $kombinasi[0] . ' KURSI'
                    : implode(' + ', $kombinasi) . ' KURSI';

                $successData = [
                    'kode_booking'      => $rowLive['kode_booking'],
                    'tanggal_reservasi' => $rowLive['tanggal_reservasi'],
                    'waktu_reservasi'   => substr($rowLive['waktu_reservasi'], 0, 5),
                    'jumlah_tamu'       => (int)$rowLive['jumlah_tamu'],
                    'label_meja'        => $labelMeja,
                    'metode_pembayaran' => $rowLive['metode_pembayaran'] ?? 'transfer',
                    'total_dp'          => (float)$rowLive['total_harga'],
                    'status'            => strtolower(trim($rowLive['status'] ?? 'pending')),
                ];
                $_SESSION['booking_success'] = $successData;
            }
            $stmtLive->close();
        }
    }

    if (!$successData) {
        header('Location: booktable.php');
        exit;
    }
}

// 4. Siapkan data ringkasan untuk ditampilkan sebelum SUBMIT
$draft   = $_SESSION['booking_draft'] ?? null;
$alokasi = null;

if (!$isSuccessPage) {
    if (!$draft) {
        header('Location: booktable.php');
        exit;
    }
    $kombinasi = hitungKombinasiMeja((int)$draft['jumlah_tamu']);
    $alokasi   = alokasiMejaDariDatabase($db, $kombinasi, $draft['tanggal_reservasi'], $draft['waktu_reservasi']);
}

// Siapkan teks & warna badge status live di halaman sukses
$statusTitle = 'RESERVASI TERKIRIM';
$statusBadge = 'STATUS : MENUNGGU KONFIRMASI ADMIN';
$statusClass = 'user-status-pill--pending';

if ($isSuccessPage && $successData) {
    $liveSt = strtolower(trim($successData['status'] ?? 'pending'));
    if ($liveSt === 'confirmed') {
        $statusTitle = 'RESERVASI DISETUJUI';
        $statusBadge = 'STATUS : APPROVED';
        $statusClass = 'user-status-pill--confirmed';
    } elseif ($liveSt === 'cancelled') {
        $statusTitle = 'RESERVASI DITOLAK';
        $statusBadge = 'STATUS : DITOLAK';
        $statusClass = 'user-status-pill--cancelled';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ringkasan DP — Grand Table Fine Dining</title>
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

  <main class="book-page">
    <?php if ($isSuccessPage && $successData): ?>
      <!-- Tampilan Konfirmasi Berhasil Submit (Status Live dari Database) -->
      <section class="book-card book-card--summary" aria-label="Konfirmasi Reservasi Berhasil">
        <h1 class="book-card__title"><?php echo htmlspecialchars($statusTitle, ENT_QUOTES, 'UTF-8'); ?></h1>

        <div class="book-status-banner">
          <span class="book-status-code"><?php echo htmlspecialchars($successData['kode_booking'], ENT_QUOTES, 'UTF-8'); ?></span>
          <span class="book-status-pill <?php echo $statusClass; ?>">
            <?php echo htmlspecialchars($statusBadge, ENT_QUOTES, 'UTF-8'); ?>
          </span>
        </div>

        <div class="summary-list">
          <div class="summary-row">
            <span class="summary-label">TANGGAL MASUK</span>
            <span class="summary-value"><?php echo date('d/m/Y', strtotime($successData['tanggal_reservasi'])); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">JAM MASUK</span>
            <span class="summary-value"><?php echo str_replace(':', '.', htmlspecialchars($successData['waktu_reservasi'], ENT_QUOTES, 'UTF-8')); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">JUMLAH TAMU</span>
            <span class="summary-value"><?php echo (int)$successData['jumlah_tamu']; ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">MEJA YANG TERPILIH</span>
            <span class="summary-value"><?php echo htmlspecialchars($successData['label_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">METODE BAYAR</span>
            <span class="summary-value"><?php echo htmlspecialchars(formatMetodeLabel($successData['metode_pembayaran']), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        </div>

        <div class="summary-total">
          <span class="summary-total__label">TOTAL DP</span>
          <span class="summary-total__value"><?php echo htmlspecialchars(formatRupiah((float)$successData['total_dp']), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <div class="book-success-actions">
          <a href="../index.php" class="btn-book-primary">KEMBALI KE BERANDA</a>
          <a href="booktable.php" class="book-back-link">Buat Reservasi Lain</a>
        </div>
      </section>
    <?php else: ?>
      <!-- Tampilan Ringkasan DP (Sesuai lanjutan book table - User.jpg) -->
      <section class="book-card book-card--summary" aria-label="Ringkasan DP Reservasi">
        <h1 class="book-card__title">RINGKASAN DP</h1>

        <?php if ($errorMsg !== ''): ?>
          <div class="book-alert book-alert--error" role="alert">
            <?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <div class="summary-list">
          <div class="summary-row">
            <span class="summary-label">TANGGAL MASUK</span>
            <span class="summary-value"><?php echo date('d/m/Y', strtotime($draft['tanggal_reservasi'])); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">JAM MASUK</span>
            <span class="summary-value"><?php echo str_replace(':', '.', htmlspecialchars($draft['waktu_reservasi'], ENT_QUOTES, 'UTF-8')); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">JUMLAH TAMU</span>
            <span class="summary-value"><?php echo (int)$draft['jumlah_tamu']; ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">MEJA YANG TERPILIH</span>
            <span class="summary-value"><?php echo htmlspecialchars($alokasi['label_meja'], ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <div class="summary-row">
            <span class="summary-label">METODE BAYAR</span>
            <span class="summary-value"><?php echo htmlspecialchars(formatMetodeLabel($draft['metode_pembayaran']), ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        </div>

        <div class="summary-total">
          <span class="summary-total__label">TOTAL DP</span>
          <span class="summary-total__value"><?php echo htmlspecialchars(formatRupiah((float)$alokasi['total_dp']), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <form method="POST" action="ringkasan_booking.php" class="summary-submit-form">
          <input type="hidden" name="action" value="submit_booking">
          <button type="submit" class="btn-book-primary">SUBMIT</button>
        </form>

        <a href="booktable.php" class="book-back-link">&larr; Ubah Data Reservasi</a>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>