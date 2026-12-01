<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);

// Jika sudah login, langsung arahkan sesuai role
if (isset($_SESSION['id_user'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: admin.php');
        exit;
    }
    header('Location: ../index.php');
    exit;
}

$error   = '';
$success = '';
$email   = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Akun berhasil dibuat. Silakan login menggunakan email dan password Anda.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!($db instanceof mysqli)) {
        $error = 'Koneksi database belum tersedia. Periksa file koneksi.php.';
    } else {
        $stmt = $db->prepare("SELECT id_user, nama_lengkap, email, password, role FROM user WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();

                // Verifikasi password menggunakan hash (password_verify)
                if (password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['id_user']      = (int)$user['id_user'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['email']        = $user['email'];
                    $_SESSION['role']         = $user['role'];

                    if ($user['role'] === 'admin') {
                        header('Location: admin.php');
                        exit;
                    }
                    header('Location: ../index.php');
                    exit;
                } else {
                    $error = 'Email atau password salah.';
                }
            } else {
                $error = 'Email atau password salah.';
            }
            $stmt->close();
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
  <title>Login — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="page-auth">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-overlay" aria-hidden="true"></div>

  <main class="auth-wrapper">
    <section class="auth-card" aria-labelledby="auth-login-title">
      <h1 id="auth-login-title" class="auth-title">LOGIN</h1>

      <?php if ($success !== ''): ?>
        <div class="auth-alert auth-alert--success" role="status">
          <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="auth-alert auth-alert--error" role="alert">
          <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="auth-form" novalidate>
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
            required
            autocomplete="current-password"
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
      Don't Have Account Yet?
      <a href="register.php" class="auth-footer__link">Create Account</a>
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