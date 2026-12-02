<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);

// Proses logout saat tombol LOGOUT diklik
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$isLoggedIn  = false;
$namaUser    = '-';
$tanggalAkun = '-/-/-';
$roleUser    = '';

// Ambil data terbaru langsung dari tabel user di database
if (isset($_SESSION['id_user']) && ($db instanceof mysqli)) {
    $idUser = (int)$_SESSION['id_user'];
    $stmt = $db->prepare("SELECT nama_lengkap, role, created_at FROM user WHERE id_user = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $row         = $res->fetch_assoc();
            $isLoggedIn  = true;
            $namaUser    = strtoupper(trim($row['nama_lengkap'] ?? '-'));
            $roleUser    = strtolower(trim($row['role'] ?? 'pelanggan'));
            $tanggalAkun = !empty($row['created_at'])
                ? date('d/m/Y', strtotime($row['created_at']))
                : '-/-/-';

            // Sinkronkan session dengan data terbaru dari database
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['role']         = $roleUser;
        } else {
            // Jika user sudah dihapus dari database, bersihkan session
            session_unset();
        }
        $stmt->close();
    }
}

$isAdmin = $isLoggedIn && $roleUser === 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>
<body class="page-menu page-account">
  <!-- Header / Navbar -->
  <header class="navbar navbar--solid">
    <div class="navbar-inner">
      <a href="../index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <img src="../foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Utama">
        <?php if ($isAdmin): ?>
          <a href="admin.php" class="nav-item">MENUS</a>
          <a href="akun.php" class="nav-item active" aria-current="page">ACCOUNT</a>
          <a href="admin_table.php" class="nav-item">TABLE</a>
        <?php else: ?>
          <a href="menu.php" class="nav-item">MENUS</a>
          <a href="akun.php" class="nav-item active" aria-current="page">ACCOUNT</a>
          <a href="booktable.php" class="btn-book btn-book--nav">
            <span class="btn-book__text">BOOK TABLE</span>
            <span class="btn-book__arrow" aria-hidden="true">&rarr;</span>
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <!-- Konten Kartu Akun -->
  <main class="account-page">
    <section class="account-card" aria-label="Informasi Akun Pengguna">
      <div class="account-profile">
        <!-- Ikon Profil Emas Statis -->
        <div class="account-avatar" aria-hidden="true">
          <svg width="122" height="122" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="goldProfileGrad" x1="15" y1="15" x2="105" y2="105" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#E7D4A5"/>
                <stop offset="50%" stop-color="#CBB279"/>
                <stop offset="100%" stop-color="#9E8248"/>
              </linearGradient>
            </defs>
            <circle cx="60" cy="60" r="52" stroke="url(#goldProfileGrad)" stroke-width="9"/>
            <circle cx="60" cy="44" r="14" stroke="url(#goldProfileGrad)" stroke-width="9"/>
            <path d="M26 92 C33 73, 47 68, 60 68 C73 68, 87 73, 94 92" stroke="url(#goldProfileGrad)" stroke-width="9" stroke-linecap="round"/>
          </svg>
        </div>

        <div class="account-info">
          <h1 class="account-name">
            <?php echo htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8'); ?>
          </h1>
          <div class="account-date-label">TANGGAL BUAT AKUN</div>
          <div class="account-date-value">
            <?php echo htmlspecialchars($tanggalAkun, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        </div>
      </div>

      <?php if ($isLoggedIn): ?>
        <div class="account-role-wrap">
          <span class="account-role-badge <?php echo $isAdmin ? 'account-role-badge--admin' : 'account-role-badge--pelanggan'; ?>">
            ROLE : <?php echo htmlspecialchars(strtoupper($roleUser), ENT_QUOTES, 'UTF-8'); ?>
          </span>
        </div>

        <form method="POST" action="akun.php" class="account-action-form">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn-account-logout">LOGOUT</button>
        </form>
      <?php else: ?>
        <div class="account-action-form">
          <a href="login.php" class="btn-account-login">LOGIN</a>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>