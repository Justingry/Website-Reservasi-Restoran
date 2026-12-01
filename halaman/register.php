<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['id_user'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: admin.php');
        exit;
    }
    header('Location: ../index.php');
    exit;
}

$error = '';
$nama  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $email === '' || $password === '') {
        $error = 'Semua kolom (Name, Email, dan Password) wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal terdiri dari 6 karakter.';
    } elseif (!($db instanceof mysqli)) {
        $error = 'Koneksi database belum tersedia. Periksa file koneksi.php.';
    } else {
        // Cek apakah email sudah terdaftar
        $cek = $db->prepare("SELECT id_user FROM user WHERE email = ? LIMIT 1");
        if ($cek) {
            $cek->bind_param('s', $email);
            $cek->execute();
            $cek->store_result();

            if ($cek->num_rows > 0) {
                $error = 'Email sudah terdaftar. Silakan gunakan email lain atau langsung Login.';
                $cek->close();
            } else {
                $cek->close();

                // Simpan password dalam bentuk hash (bukan plain text)
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $roleDefault  = 'pelanggan';

                $stmt = $db->prepare("INSERT INTO user (nama_lengkap, email, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('ssss', $nama, $email, $passwordHash, $roleDefault);
                    if ($stmt->execute()) {
                        $stmt->close();
                        header('Location: login.php?registered=1');
                        exit;
                    } else {
                        $error = 'Gagal menyimpan akun. Silakan coba lagi.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Terjadi kesalahan saat memproses registrasi.';
                }
            }
        } else {
            $error = 'Terjadi kesalahan pada server database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="page-auth">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-overlay" aria-hidden="true"></div>

  <main class="auth-wrapper">
    <section class="auth-card" aria-labelledby="auth-register-title">
      <h1 id="auth-register-title" class="auth-title">REGISTER</h1>

      <?php if ($error !== ''): ?>
        <div class="auth-alert auth-alert--error" role="alert">
          <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php" class="auth-form" novalidate>
        <div class="auth-field">
          <input
            type="text"
            name="nama_lengkap"
            id="nama_lengkap"
            class="auth-input"
            placeholder="Name"
            value="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
            required
            autocomplete="name"
          >
        </div>

        <div class="auth-field">
          <input
            type="email"
            name="email"
            id="email"
            class="auth-input"
            placeholder="Email"
            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
            required
            autocomplete="email"
          >
        </div>

        <div class="auth-field auth-password-wrap">
          <input
            type="password"
            name="password"
            id="password"
            class="auth-input auth-input--password"
            placeholder="Password"
            minlength="6"
            required
            autocomplete="new-password"
          >
          <button
            type="button"
            class="auth-eye-btn"
            id="togglePassword"
            aria-label="Tampilkan atau sembunyikan password"
            aria-pressed="false"
          >
            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
              <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>

        <div class="auth-actions">
          <button type="submit" class="btn-continue">CONTINUE</button>
        </div>
      </form>
    </section>

    <p class="auth-footer">
      Already Have Account?
      <a href="login.php" class="auth-footer__link">Login</a>
    </p>
  </main>

  <script>
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (toggleBtn && passwordInput) {
      toggleBtn.addEventListener('click', () => {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        toggleBtn.classList.toggle('is-visible', isHidden);
        toggleBtn.setAttribute('aria-pressed', String(isHidden));
      });
    }
  </script>
</body>
</html>