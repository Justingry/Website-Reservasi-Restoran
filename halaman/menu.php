<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

// Dukung nama variabel koneksi $conn maupun $koneksi
$db = $conn ?? ($koneksi ?? null);

$isLoggedIn = isset($_SESSION['id_user']);
$namaUser   = $isLoggedIn && !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'ACCOUNT';

$makanan = [];
$minuman = [];
$dbError = '';

if ($db instanceof mysqli) {
    $sql = "SELECT id_menu, nama_menu, deskripsi, harga, kategori, gambar FROM menu ORDER BY id_menu ASC";
    $result = $db->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $kat = strtolower(trim($row['kategori'] ?? ''));
            if ($kat === 'minuman') {
                $minuman[] = $row;
            } else {
                $makanan[] = $row;
            }
        }
        $result->free();
    } else {
        $dbError = 'Gagal mengambil data menu dari database.';
    }
} else {
    $dbError = 'Koneksi database belum tersedia. Periksa file koneksi.php.';
}

function resolveMenuImage(string $path): string {
    $clean = ltrim(trim($path), '/');
    if ($clean === '') {
        return '../foto/logo_grand_table_transparent.png';
    }
    if (preg_match('#^https?://#i', $clean)) {
        return $clean;
    }
    return '../' . $clean;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menus — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&display=swap" rel="stylesheet">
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

  <!-- Konten Daftar Menu Dinamis -->
  <main class="menu-page">
    <?php if ($dbError !== ''): ?>
      <div class="menu-alert">
        <?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <!-- Kategori MAKANAN -->
    <section class="menu-section" aria-labelledby="heading-makanan">
      <h1 id="heading-makanan" class="menu-section-title">MAKANAN</h1>

      <?php if (empty($makanan)): ?>
        <p class="menu-empty">Belum ada menu makanan yang tersedia saat ini.</p>
      <?php else: ?>
        <div class="menu-grid">
          <?php foreach ($makanan as $index => $item): ?>
            <article class="menu-card" style="--card-delay: <?php echo ($index % 8) * 0.07; ?>s;">
              <div class="menu-card__img-wrap">
                <img
                  src="<?php echo htmlspecialchars(resolveMenuImage($item['gambar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                  alt="<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
                  class="menu-card__img"
                  loading="lazy"
                >
              </div>

              <h2 class="menu-card__title">
                <?php echo htmlspecialchars(strtoupper($item['nama_menu']), ENT_QUOTES, 'UTF-8'); ?>
              </h2>

              <a href="detail_menu.php?id=<?php echo (int)$item['id_menu']; ?>" class="btn-more-info">
                <span class="btn-more-info__text">MORE INFO</span>
                <span class="btn-more-info__arrow" aria-hidden="true">&rarr;</span>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Kategori MINUMAN -->
    <section class="menu-section" aria-labelledby="heading-minuman">
      <h2 id="heading-minuman" class="menu-section-title">MINUMAN</h2>

      <?php if (empty($minuman)): ?>
        <p class="menu-empty">Belum ada menu minuman yang tersedia saat ini.</p>
      <?php else: ?>
        <div class="menu-grid">
          <?php foreach ($minuman as $index => $item): ?>
            <article class="menu-card" style="--card-delay: <?php echo ($index % 8) * 0.07; ?>s;">
              <div class="menu-card__img-wrap">
                <img
                  src="<?php echo htmlspecialchars(resolveMenuImage($item['gambar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                  alt="<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
                  class="menu-card__img"
                  loading="lazy"
                >
              </div>

              <h3 class="menu-card__title">
                <?php echo htmlspecialchars(strtoupper($item['nama_menu']), ENT_QUOTES, 'UTF-8'); ?>
              </h3>

              <a href="detail_menu.php?id=<?php echo (int)$item['id_menu']; ?>" class="btn-more-info">
                <span class="btn-more-info__text">MORE INFO</span>
                <span class="btn-more-info__arrow" aria-hidden="true">&rarr;</span>
              </a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>