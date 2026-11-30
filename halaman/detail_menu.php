<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);

$isLoggedIn = isset($_SESSION['id_user']);
$namaUser   = $isLoggedIn && !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'ACCOUNT';

$idMenu = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$menu   = null;

if ($db instanceof mysqli && $idMenu > 0) {
    $stmt = $db->prepare("SELECT id_menu, nama_menu, deskripsi, harga, kategori, gambar FROM menu WHERE id_menu = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $idMenu);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $menu = $res->fetch_assoc();
        }
        $stmt->close();
    }
}

function resolveDetailImage(string $path): string {
    $clean = ltrim(trim($path), '/');
    if ($clean === '') {
        return '../foto/logo_grand_table_transparent.png';
    }
    if (preg_match('#^https?://#i', $clean)) {
        return $clean;
    }
    return '../' . $clean;
}

function formatRupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $menu ? htmlspecialchars($menu['nama_menu'], ENT_QUOTES, 'UTF-8') . ' — Grand Table' : 'Detail Menu — Grand Table'; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="page-menu">
  <!-- Header / Navbar -->
  <header class="navbar navbar--solid">
    <div class="navbar-inner">
      <a href="../index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <img src="../foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Utama">
        <a href="menu.php" class="nav-item active" aria-current="page">MENUS</a>
        <a href="akun.php" class="nav-item">
          <?php echo htmlspecialchars(strtoupper($namaUser), ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <a href="booktable.php" class="btn-book btn-book--nav">
          <span class="btn-book__text">BOOK TABLE</span>
          <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
        </a>
      </nav>
    </div>
  </header>

  <!-- Konten Detail Menu -->
  <main class="detail-page">
    <a href="menu.php" class="detail-back">
      <span aria-hidden="true">&larr;</span> KEMBALI KE DAFTAR MENU
    </a>

    <?php if (!$menu): ?>
      <div class="detail-not-found">
        <h1>MENU TIDAK DITEMUKAN</h1>
        <p>Hidangan yang Anda cari mungkin sudah dihapus atau tidak tersedia lagi.</p>
        <a href="menu.php" class="btn-book btn-book--hero">
          <span class="btn-book__text">LIHAT SEMUA MENU</span>
          <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
        </a>
      </div>
    <?php else: ?>
      <section class="detail-card">
        <div class="detail-card__media">
          <img
            src="<?php echo htmlspecialchars(resolveDetailImage($menu['gambar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
            alt="<?php echo htmlspecialchars($menu['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
            class="detail-card__img"
          >
        </div>

        <div class="detail-card__body">
          <span class="detail-card__badge">
            <?php echo htmlspecialchars(strtoupper($menu['kategori']), ENT_QUOTES, 'UTF-8'); ?>
          </span>

          <h1 class="detail-card__title">
            <?php echo htmlspecialchars(strtoupper($menu['nama_menu']), ENT_QUOTES, 'UTF-8'); ?>
          </h1>

          <div class="detail-card__price">
            <?php echo formatRupiah($menu['harga']); ?>
          </div>

          <p class="detail-card__desc">
            <?php echo nl2br(htmlspecialchars($menu['deskripsi'], ENT_QUOTES, 'UTF-8')); ?>
          </p>

          <div class="detail-card__actions">
            <a href="booktable.php" class="btn-book btn-book--hero">
              <span class="btn-book__text">BOOK TABLE</span>
              <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
            </a>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>