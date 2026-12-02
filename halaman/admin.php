<?php
session_start();

// Hubungkan ke database MySQL di root folder
require_once __DIR__ . '/../koneksi.php';

$db = $conn ?? ($koneksi ?? null);

// Proteksi halaman: hanya boleh diakses oleh user dengan role admin
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Buat CSRF token untuk keamanan form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['csrf_token'];

function setAdminFlash(string $type, string $message): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'msg' => $message];
}

function uploadMenuPhoto(array $file, string &$errorMsg): ?string {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Gagal mengunggah file gambar. Silakan coba lagi.';
        return null;
    }

    $maxSize = 5 * 1024 * 1024; // 5 MB
    if (($file['size'] ?? 0) > $maxSize) {
        $errorMsg = 'Ukuran gambar maksimal 5 MB.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        $errorMsg = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
        return null;
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        $errorMsg = 'File yang diunggah bukan gambar yang valid.';
        return null;
    }

    $targetDir = __DIR__ . '/../foto/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $baseName = trim($baseName, '_');
    if ($baseName === '') {
        $baseName = 'menu';
    }

    $fileName   = strtolower($baseName) . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $errorMsg = 'Gagal memindahkan gambar ke folder foto/. Periksa izin folder.';
        return null;
    }

    return 'foto/' . $fileName;
}

// Proses aksi Tambah, Edit, dan Hapus langsung ke database MySQL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrfToken, $postedToken)) {
        setAdminFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
        header('Location: admin.php');
        exit;
    }

    if (!($db instanceof mysqli)) {
        setAdminFlash('error', 'Koneksi database belum tersedia. Periksa file koneksi.php.');
        header('Location: admin.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama      = trim($_POST['nama_menu'] ?? '');
        $kategori  = strtolower(trim($_POST['kategori'] ?? 'makanan'));
        $harga     = (float)($_POST['harga'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '' || !in_array($kategori, ['makanan', 'minuman'], true) || $harga <= 0) {
            setAdminFlash('error', 'Nama menu, kategori, dan harga wajib diisi dengan benar.');
            header('Location: admin.php');
            exit;
        }

        $uploadErr = '';
        $gambarPath = uploadMenuPhoto($_FILES['gambar'] ?? [], $uploadErr);
        if ($uploadErr !== '') {
            setAdminFlash('error', $uploadErr);
            header('Location: admin.php');
            exit;
        }
        if ($gambarPath === null) {
            setAdminFlash('error', 'Silakan unggah foto menu terlebih dahulu.');
            header('Location: admin.php');
            exit;
        }

        $stmt = $db->prepare("INSERT INTO menu (nama_menu, deskripsi, harga, kategori, gambar) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('ssdss', $nama, $deskripsi, $harga, $kategori, $gambarPath);
            if ($stmt->execute()) {
                setAdminFlash('success', 'Menu "' . $nama . '" berhasil ditambahkan ke database.');
            } else {
                setAdminFlash('error', 'Gagal menyimpan menu ke database.');
            }
            $stmt->close();
        } else {
            setAdminFlash('error', 'Terjadi kesalahan saat menyiapkan query tambah menu.');
        }

        header('Location: admin.php');
        exit;
    }

    if ($action === 'edit') {
        $idMenu    = (int)($_POST['id_menu'] ?? 0);
        $nama      = trim($_POST['nama_menu'] ?? '');
        $kategori  = strtolower(trim($_POST['kategori'] ?? 'makanan'));
        $harga     = (float)($_POST['harga'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $gambarLama = trim($_POST['gambar_lama'] ?? '');

        if ($idMenu <= 0 || $nama === '' || !in_array($kategori, ['makanan', 'minuman'], true) || $harga <= 0) {
            setAdminFlash('error', 'Data edit menu tidak lengkap atau tidak valid.');
            header('Location: admin.php');
            exit;
        }

        $uploadErr = '';
        $gambarBaru = uploadMenuPhoto($_FILES['gambar'] ?? [], $uploadErr);
        if ($uploadErr !== '') {
            setAdminFlash('error', $uploadErr);
            header('Location: admin.php');
            exit;
        }

        $gambarFinal = $gambarBaru !== null ? $gambarBaru : $gambarLama;

        $stmt = $db->prepare("UPDATE menu SET nama_menu = ?, deskripsi = ?, harga = ?, kategori = ?, gambar = ? WHERE id_menu = ?");
        if ($stmt) {
            $stmt->bind_param('ssdssi', $nama, $deskripsi, $harga, $kategori, $gambarFinal, $idMenu);
            if ($stmt->execute()) {
                setAdminFlash('success', 'Menu "' . $nama . '" berhasil diperbarui di database.');
            } else {
                setAdminFlash('error', 'Gagal memperbarui menu di database.');
            }
            $stmt->close();
        } else {
            setAdminFlash('error', 'Terjadi kesalahan saat menyiapkan query edit menu.');
        }

        header('Location: admin.php');
        exit;
    }

    if ($action === 'hapus') {
        $idMenu = (int)($_POST['id_menu'] ?? 0);
        if ($idMenu <= 0) {
            setAdminFlash('error', 'ID menu tidak valid.');
            header('Location: admin.php');
            exit;
        }

        $stmt = $db->prepare("DELETE FROM menu WHERE id_menu = ?");
        if ($stmt) {
            $stmt->bind_param('i', $idMenu);
            if ($stmt->execute()) {
                setAdminFlash('success', 'Menu berhasil dihapus dari database.');
            } else {
                setAdminFlash('error', 'Gagal menghapus menu dari database.');
            }
            $stmt->close();
        } else {
            setAdminFlash('error', 'Terjadi kesalahan saat menyiapkan query hapus menu.');
        }

        header('Location: admin.php');
        exit;
    }
}

// Ambil flash message jika ada
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

// Ambil daftar seluruh menu dari MySQL
$menus = [];
if ($db instanceof mysqli) {
    $res = $db->query("SELECT id_menu, nama_menu, deskripsi, harga, kategori, gambar FROM menu ORDER BY id_menu ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $menus[] = $row;
        }
        $res->free();
    }
}

function formatRupiahAdmin($angka): string {
    return 'RP. ' . number_format((float)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Daftar Menu — Grand Table Fine Dining</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="page-menu page-admin">
  <!-- Navbar Admin -->
  <header class="navbar navbar--solid">
    <div class="navbar-inner">
      <a href="../index.php" class="nav-brand" aria-label="Beranda Grand Table">
        <img src="../foto/logo_grand_table_transparent.png" alt="Logo Grand Table Fine Dining" class="nav-logo">
      </a>

      <nav class="nav-links" aria-label="Navigasi Admin">
        <a href="admin.php" class="nav-item active" aria-current="page">MENUS</a>
        <a href="akun.php" class="nav-item">ACCOUNT</a>
        <a href="admin_table.php" class="nav-item">TABLE</a>
      </nav>
    </div>
  </header>

  <!-- Konten Utama Admin -->
  <main class="admin-page">
    <?php if ($flash): ?>
      <div class="admin-flash admin-flash--<?php echo htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?>" role="status">
        <?php echo htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <section class="admin-card" aria-labelledby="admin-menu-heading">
      <div class="admin-card__header">
        <h1 id="admin-menu-heading" class="admin-card__title">DAFTAR MENU</h1>
        <button type="button" class="btn-admin-add" id="openAddModalBtn">+ TAMBAH MENU</button>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th class="col-no">NO</th>
              <th class="col-nama">MAKANAN</th>
              <th class="col-kat">KATEGORI</th>
              <th class="col-harga">HARGA</th>
              <th class="col-aksi">AKSI</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($menus)): ?>
              <tr>
                <td colspan="5" class="admin-empty">Belum ada data menu di database. Klik "+ TAMBAH MENU" untuk menambahkan.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($menus as $i => $item): ?>
                <tr>
                  <td class="col-no"><?php echo $i + 1; ?></td>
                  <td class="col-nama">
                    <?php echo htmlspecialchars(strtoupper($item['nama_menu']), ENT_QUOTES, 'UTF-8'); ?>
                  </td>
                  <td class="col-kat">
                    <span class="admin-badge">
                      <?php echo htmlspecialchars(strtoupper($item['kategori']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                  </td>
                  <td class="col-harga">
                    <?php echo formatRupiahAdmin($item['harga']); ?>
                  </td>
                  <td class="col-aksi">
                    <div class="admin-actions">
                      <button
                        type="button"
                        class="btn-admin-edit"
                        data-id="<?php echo (int)$item['id_menu']; ?>"
                        data-nama="<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-kategori="<?php echo htmlspecialchars(strtolower($item['kategori']), ENT_QUOTES, 'UTF-8'); ?>"
                        data-harga="<?php echo (float)$item['harga']; ?>"
                        data-deskripsi="<?php echo htmlspecialchars($item['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        data-gambar="<?php echo htmlspecialchars($item['gambar'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                      >EDIT</button>
                      <button
                        type="button"
                        class="btn-admin-delete"
                        data-id="<?php echo (int)$item['id_menu']; ?>"
                        data-nama="<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
                      >HAPUS</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- Modal Tambah / Edit Menu -->
  <div class="admin-modal" id="menuFormModal" aria-hidden="true">
    <div class="admin-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <div class="admin-modal__header">
        <h2 id="modalTitle" class="admin-modal__title">TAMBAH MENU</h2>
        <button type="button" class="admin-modal__close" id="closeFormModalBtn" aria-label="Tutup">&times;</button>
      </div>

      <form method="POST" action="admin.php" enctype="multipart/form-data" class="admin-modal__form" id="menuCrudForm">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" id="formAction" value="tambah">
        <input type="hidden" name="id_menu" id="formIdMenu" value="">
        <input type="hidden" name="gambar_lama" id="formGambarLama" value="">

        <div class="admin-field">
          <label for="formNama" class="admin-label">NAMA MENU</label>
          <input type="text" name="nama_menu" id="formNama" class="admin-input" placeholder="Contoh: Wagyu Steak A5" required>
        </div>

        <div class="admin-field-row">
          <div class="admin-field">
            <label for="formKategori" class="admin-label">KATEGORI</label>
            <select name="kategori" id="formKategori" class="admin-input" required>
              <option value="makanan">Makanan</option>
              <option value="minuman">Minuman</option>
            </select>
          </div>
          <div class="admin-field">
            <label for="formHarga" class="admin-label">HARGA (RP)</label>
            <input type="number" name="harga" id="formHarga" class="admin-input" min="1000" step="500" placeholder="250000" required>
          </div>
        </div>

        <div class="admin-field">
          <label for="formDeskripsi" class="admin-label">DESKRIPSI MENU</label>
          <textarea name="deskripsi" id="formDeskripsi" class="admin-input admin-textarea" rows="3" placeholder="Jelaskan bahan, rasa, dan penyajian hidangan..." required></textarea>
        </div>

        <div class="admin-field">
          <label for="formGambar" class="admin-label" id="formGambarLabel">FOTO MENU (JPG / PNG / WEBP)</label>
          <input type="file" name="gambar" id="formGambar" class="admin-file-input" accept="image/png,image/jpeg,image/webp">
          <div class="admin-preview-wrap" id="previewWrap">
            <img src="" alt="Pratinjau foto menu" id="previewImg" class="admin-preview-img">
            <span class="admin-preview-hint" id="previewHint">Foto otomatis disimpan ke folder foto/</span>
          </div>
        </div>

        <div class="admin-modal__footer">
          <button type="button" class="btn-modal-cancel" id="cancelFormModalBtn">BATAL</button>
          <button type="submit" class="btn-continue btn-modal-submit" id="submitFormBtn">SIMPAN MENU</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Konfirmasi Hapus -->
  <div class="admin-modal" id="deleteModal" aria-hidden="true">
    <div class="admin-modal__dialog admin-modal__dialog--sm" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
      <div class="admin-modal__header">
        <h2 id="deleteModalTitle" class="admin-modal__title">HAPUS MENU</h2>
        <button type="button" class="admin-modal__close" id="closeDeleteModalBtn" aria-label="Tutup">&times;</button>
      </div>
      <p class="admin-delete-text">
        Apakah Anda yakin ingin menghapus <strong id="deleteMenuName">menu ini</strong> dari database? Perubahan ini langsung memperbarui halaman menu pelanggan.
      </p>
      <form method="POST" action="admin.php" class="admin-modal__footer">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id_menu" id="deleteIdMenu" value="">
        <button type="button" class="btn-modal-cancel" id="cancelDeleteModalBtn">BATAL</button>
        <button type="submit" class="btn-admin-delete btn-admin-delete--lg">YA, HAPUS</button>
      </form>
    </div>
  </div>

  <script>
    const formModal = document.getElementById('menuFormModal');
    const deleteModal = document.getElementById('deleteModal');
    const modalTitle = document.getElementById('modalTitle');
    const submitFormBtn = document.getElementById('submitFormBtn');

    const formAction = document.getElementById('formAction');
    const formIdMenu = document.getElementById('formIdMenu');
    const formGambarLama = document.getElementById('formGambarLama');
    const formNama = document.getElementById('formNama');
    const formKategori = document.getElementById('formKategori');
    const formHarga = document.getElementById('formHarga');
    const formDeskripsi = document.getElementById('formDeskripsi');
    const formGambar = document.getElementById('formGambar');
    const formGambarLabel = document.getElementById('formGambarLabel');
    const previewWrap = document.getElementById('previewWrap');
    const previewImg = document.getElementById('previewImg');
    const previewHint = document.getElementById('previewHint');

    function openModal(el) {
      el.classList.add('is-open');
      el.setAttribute('aria-hidden', 'false');
    }

    function closeModal(el) {
      el.classList.remove('is-open');
      el.setAttribute('aria-hidden', 'true');
    }

    // Buka modal Tambah Menu
    document.getElementById('openAddModalBtn').addEventListener('click', () => {
      modalTitle.textContent = 'TAMBAH MENU';
      submitFormBtn.textContent = 'SIMPAN MENU';
      formAction.value = 'tambah';
      formIdMenu.value = '';
      formGambarLama.value = '';
      formNama.value = '';
      formKategori.value = 'makanan';
      formHarga.value = '';
      formDeskripsi.value = '';
      formGambar.value = '';
      formGambar.required = true;
      formGambarLabel.textContent = 'FOTO MENU (WAJIB, JPG / PNG / WEBP)';
      previewWrap.classList.remove('has-image');
      previewImg.src = '';
      previewHint.textContent = 'Foto otomatis disimpan ke folder foto/';
      openModal(formModal);
    });

    // Buka modal Edit Menu
    document.querySelectorAll('.btn-admin-edit').forEach(btn => {
      btn.addEventListener('click', () => {
        modalTitle.textContent = 'EDIT MENU';
        submitFormBtn.textContent = 'SIMPAN PERUBAHAN';
        formAction.value = 'edit';
        formIdMenu.value = btn.dataset.id;
        formGambarLama.value = btn.dataset.gambar;
        formNama.value = btn.dataset.nama;
        formKategori.value = btn.dataset.kategori || 'makanan';
        formHarga.value = Math.round(parseFloat(btn.dataset.harga || '0'));
        formDeskripsi.value = btn.dataset.deskripsi;
        formGambar.value = '';
        formGambar.required = false;
        formGambarLabel.textContent = 'GANTI FOTO MENU (OPSIONAL)';

        if (btn.dataset.gambar) {
          previewImg.src = '../' + btn.dataset.gambar.replace(/^\/+/, '');
          previewWrap.classList.add('has-image');
          previewHint.textContent = 'Biarkan kosong jika tetap memakai foto saat ini.';
        } else {
          previewWrap.classList.remove('has-image');
          previewImg.src = '';
        }
        openModal(formModal);
      });
    });

    // Pratinjau file gambar baru yang dipilih
    formGambar.addEventListener('change', () => {
      const file = formGambar.files && formGambar.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = e => {
          previewImg.src = e.target.result;
          previewWrap.classList.add('has-image');
          previewHint.textContent = 'File dipilih: ' + file.name;
        };
        reader.readAsDataURL(file);
      }
    });

    // Buka modal Konfirmasi Hapus
    document.querySelectorAll('.btn-admin-delete[data-id]').forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById('deleteIdMenu').value = btn.dataset.id;
        document.getElementById('deleteMenuName').textContent = btn.dataset.nama;
        openModal(deleteModal);
      });
    });

    // Tutup modal
    document.getElementById('closeFormModalBtn').addEventListener('click', () => closeModal(formModal));
    document.getElementById('cancelFormModalBtn').addEventListener('click', () => closeModal(formModal));
    document.getElementById('closeDeleteModalBtn').addEventListener('click', () => closeModal(deleteModal));
    document.getElementById('cancelDeleteModalBtn').addEventListener('click', () => closeModal(deleteModal));

    [formModal, deleteModal].forEach(modal => {
      modal.addEventListener('click', e => {
        if (e.target === modal) closeModal(modal);
      });
    });

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        closeModal(formModal);
        closeModal(deleteModal);
      }
    });
  </script>
</body>
</html>