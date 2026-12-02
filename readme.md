&lt;div align=&quot;center&quot;&gt;

&lt;img src=&quot;foto/logo_grand_table_transparent.png&quot; alt=&quot;Grand Table Fine Dining Logo&quot; width=&quot;240&quot;&gt;

# Grand Table — Fine Dining Reservation System

**Sistem Reservasi Layanan Restoran Bintang 5 Berbasis Web**  
*Proyek Ujian Akhir Semester — Manajemen Proyek Perangkat Lunak (MPPL)*






[Fitur Utama](#-fitur-utama) • [Struktur Folder](#-struktur-folder) • [Cara Instalasi](#-panduan-instalasi--penggunaan) • [Akses Admin](#-cara-membuat-akun-admin) • [Tim Pengembang](#-tim-pengembang)

&lt;/div&gt;

---

## Tentang Proyek

**Grand Table** adalah aplikasi web reservasi layanan restoran *fine dining* yang dirancang untuk menggantikan proses pemesanan meja manual. Pelanggan dapat menelusuri katalog menu secara *real-time*, mendaftar akun dengan enkripsi kata sandi, memilih meja serta jadwal kunjungan, hingga melakukan pembayaran DP secara online. Di sisi lain, admin restoran dapat mengelola daftar menu, meja, jadwal reservasi, dan konfirmasi pembayaran secara terpusat melalui database MySQL.

---

## Fitur Utama

### Portal Pelanggan
- **Beranda Interaktif (`index.php`):** Tampilan *dark luxury* bernuansa hitam-emas lengkap dengan animasi *fade-in* dan efek *hover* responsif.
- **Katalog Menu Dinamis (`halaman/menu.php` & `halaman/detail_menu.php`):** Daftar kategori **Makanan** dan **Minuman** yang ditarik langsung dari tabel `menu` di MySQL, sehingga setiap perubahan dari admin langsung tampil otomatis.
- **Registrasi & Login Aman (`halaman/register.php` & `halaman/login.php`):** Kata sandi disimpan dalam bentuk *hash* menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`, dilengkapi tombol tampil/sembunyikan kata sandi.
- **Reservasi Meja & Pembayaran DP (`halaman/booktable.php`):** Pemesanan meja berdasarkan tanggal, waktu, dan jumlah tamu dengan kode booking unik.

### Portal Admin
- **Pemisahan Hak Akses (`role`):** Pengguna dengan peran `admin` otomatis diarahkan ke `halaman/admin.php` setelah login.
- **Manajemen Data Restoran:** Pengelolaan data menu makanan/minuman, meja, jadwal reservasi, konfirmasi pembayaran DP, dan laporan pemesanan.

---

## Prasyarat Sistem

Pastikan perangkat Anda telah terpasang:
1. **Git** — untuk meng-clone repositori.
2. **XAMPP** atau **Laragon** — menyediakan server lokal **Apache**, **PHP (8.0+)**, dan **MySQL/MariaDB**.
3. **Browser Modern** — Google Chrome, Microsoft Edge, atau Firefox.

---

## Struktur Folder

```text
Website-Reservasi-Restoran/
├── foto/                         # Aset logo, background, dan foto menu
│   ├── logo_grand_table_transparent.png
│   ├── image 1.jpg
│   ├── wagyu.png
│   ├── sirloin.png
│   └── ...
├── halaman/                      # Halaman internal aplikasi
│   ├── admin.php                 # Dashboard admin restoran
│   ├── akun.php                  # Halaman profil & riwayat pelanggan
│   ├── booktable.php             # Halaman reservasi meja & DP
│   ├── detail_menu.php           # Halaman detail menu dinamis (?id=...)
│   ├── login.php                 # Halaman login (password_verify)
│   ├── menu.php                  # Halaman daftar menu dinamis (MySQL)
│   └── register.php              # Halaman registrasi (password_hash)
├── database.sql                  # Skema 5 tabel MySQL & data awal menu
├── index.php                     # Halaman utama (landing page)
├── koneksi.php                   # Konfigurasi koneksi PHP ke MySQL
├── style.css                     # Stylesheet utama seluruh halaman
└── README.md
```

---

## Panduan Instalasi & Penggunaan

Ikuti langkah-langkah berikut secara berurutan dari proses *clone* hingga membuka website di browser.

### 1. Clone Repositori ke Folder Server Lokal

Masuk ke folder `htdocs` (jika menggunakan XAMPP) atau `www` (jika menggunakan Laragon), lalu jalankan perintah `git clone`:

```bash
cd C:\xampp\htdocs
git clone https://github.com/<username-github>/<nama-repositori>.git Website-Reservasi-Restoran
cd Website-Reservasi-Restoran
```

> **Catatan:** Ganti `<username-github>/<nama-repositori>` dengan URL repositori GitHub proyek ini.

### 2. Nyalakan Apache & MySQL

Buka **XAMPP Control Panel** (atau Laragon), lalu klik **Start** pada layanan:
- **Apache**
- **MySQL**

Pastikan keduanya sudah berstatus *Running* (berwarna hijau).

### 3. Buat & Impor Database MySQL

1. Buka browser dan akses **`http://localhost/phpmyadmin`**.
2. Klik **New / Baru** di panel kiri, buat database dengan nama:
   ```text
   web_restoran
   ```
3. Pilih database **`web_restoran`**, lalu buka tab **Import**.
4. Klik **Choose File**, pilih file **`database.sql`** dari folder proyek, lalu klik **Import / Kirim**.
5. Pastikan 5 tabel berhasil terbuat: `user`, `menu`, `meja`, `reservasi`, dan `pembayaran`.

### 4. Periksa Konfigurasi `koneksi.php`

Pastikan pengaturan di file **`koneksi.php`** sudah sesuai dengan server MySQL lokal Anda:

```php
<?php
$host     = "127.0.0.1";
$user     = "root";       // Default XAMPP/Laragon
$password = "";           // Kosongkan jika menggunakan default XAMPP
$database = "web_restoran";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
```

### 5. Akses Website di Browser

Buka browser dan kunjungi alamat berikut:

```text
http://localhost/Website-Reservasi-Restoran/
```

| Halaman | URL Akses |
| :--- | :--- |
| **Beranda** | `http://localhost/Website-Reservasi-Restoran/index.php` |
| **Daftar Menu** | `http://localhost/Website-Reservasi-Restoran/halaman/menu.php` |
| **Registrasi Akun** | `http://localhost/Website-Reservasi-Restoran/halaman/register.php` |
| **Login** | `http://localhost/Website-Reservasi-Restoran/halaman/login.php` |
| **Reservasi Meja** | `http://localhost/Website-Reservasi-Restoran/halaman/booktable.php` |

> **Alternatif tanpa memindahkan folder ke `htdocs`:**  
> Jika folder proyek berada di luar `htdocs`, pastikan **MySQL** di XAMPP tetap menyala, lalu jalankan perintah berikut di terminal dari dalam folder proyek:
> ```bash
> php -S localhost:8000
> ```
> Kemudian buka **`http://localhost:8000`** di browser.

---

## Cara Membuat Akun Admin

Karena halaman login memverifikasi kata sandi menggunakan `password_verify()`, akun baru sebaiknya didaftarkan melalui halaman registrasi agar kata sandinya tersimpan sebagai *hash*:

1. Buka `http://localhost/Website-Reservasi-Restoran/halaman/register.php` dan daftarkan akun baru.
2. Buka **phpMyAdmin** → pilih database **`web_restoran`** → buka tab **SQL**.
3. Ubah peran akun tersebut menjadi `admin` dengan menjalankan query berikut:
   ```sql
   UPDATE user SET role = 'admin' WHERE email = 'email-anda@contoh.com';
   ```
4. Login kembali melalui `halaman/login.php`, maka sistem akan otomatis mengarahkan Anda ke **`halaman/admin.php`**.

---

## Pemecahan Masalah Singkat

- **Tampilan CSS belum berubah setelah update:** Tekan **`Ctrl + Shift + R`** (Windows) atau **`Cmd + Shift + R`** (Mac) untuk membersihkan *cache* browser.
- **Gambar menu tidak muncul:** Pastikan nama file gambar di folder `foto/` persis sama (termasuk huruf besar/kecil) dengan isi kolom `gambar` pada tabel `menu`.
- **Error koneksi MySQL:** Pastikan layanan **MySQL** di XAMPP sudah aktif dan nama database di `koneksi.php` adalah `web_restoran`.

---

## Tim Pengembang

Proyek ini dikembangkan untuk memenuhi Ujian Akhir Semester mata kuliah **Manajemen Proyek Perangkat Lunak (MPPL)** — S1 Informatika.

| Peran | Tanggung Jawab Utama | Nama Anggota |
| :--- | :--- | :--- |
| **Project Manager** | Perencanaan proyek, jadwal (Gantt Chart), risiko, dan monitoring progres | *Nama Anggota 1* |
| **User / System Analyst & UI/UX** | Identifikasi kebutuhan restoran, desain Figma, dokumentasi, dan UAT | *Nama Anggota 2* |
| **Programmer & Database** | Pengembangan frontend/backend PHP, perancangan MySQL, dan pengujian sistem | *Nama Anggota 3* |

---

&lt;div align=&quot;center&quot;&gt;
  &lt;sub&gt;Dibuat dengan dedikasi untuk proyek UAS Manajemen Proyek Perangkat Lunak (MPPL) — 2026&lt;/sub&gt;
&lt;/div&gt;
