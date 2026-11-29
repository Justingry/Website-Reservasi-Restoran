<?php
session_start();

// Hubungkan ke database MySQL jika koneksi.php tersedia
if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
}

// Cek apakah user sudah login (opsional, untuk menampilkan status akun di navbar)
$isLoggedIn = isset($_SESSION['id_user']);
$namaUser   = $isLoggedIn && !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'ACCOUNT';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Grand Table — Fine Dining &amp; Table Reservation</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <!-- Latar belakang foto hidangan gelap dengan overlay vignette -->
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-overlay" aria-hidden="true"></div>

  <!-- Header / Navbar -->
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <!-- Pastikan file logo berada di folder foto/ -->
        <img src="foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Utama">
        <a href="halaman/menu.php" class="nav-item">MENUS</a>
        <a href="halaman/akun.php" class="nav-item">
          <?php echo htmlspecialchars(strtoupper($namaUser), ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <a href="halaman/booktable.php" class="btn-book btn-book--nav">
          <span class="btn-book__text">BOOK TABLE</span>
          <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
        </a>
      </nav>
    </div>
  </header>

  <!-- Konten Utama (Hero Tengah) -->
  <main class="hero">
    <div class="hero-content">
      <div class="hero-logo-wrap">
        <img src="foto/logo_grand_table_transparent.png" alt="Grand Table Fine Dining" class="hero-logo">
      </div>

      <div class="hero-cta-wrap">
        <a href="halaman/booktable.php" class="btn-book btn-book--hero">
          <span class="btn-book__text">BOOK TABLE</span>
          <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
        </a>
      </div>
    </div>
  </main>
</body>
</html>