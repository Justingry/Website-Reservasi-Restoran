CREATE DATABASE IF NOT EXISTS web_restoran;
USE web_restoran;

create table user (
    id_user int auto_increment primary key,
    nama_lengkap varchar(100),
    email varchar(100) unique,
    password varchar(255),
    role enum('admin', 'pelanggan') default 'pelanggan',
    created_at timestamp default current_timestamp
);

create table meja (
    id_meja int auto_increment primary key,
    nomor_meja int,
    kapasitas int,
    nominal_dp decimal(12, 2)
);

create table reservasi (
    id_reservasi int auto_increment primary key,
    kode_booking varchar(30) unique,
    id_user int,
    id_meja int,
    tanggal_reservasi date,
    waktu_reservasi time,
    jumlah_tamu int,
    status enum('pending', 'confirmed', 'cancelled') default 'pending',
    total_harga decimal(12, 2),
    foreign key (id_user) references user(id_user),
    foreign key (id_meja) references meja(id_meja)
);

create table pembayaran (
    id_pembayaran int auto_increment primary key,
    id_reservasi int,
    nominal_dp decimal(12, 2),
    metode_pembayaran enum('transfer', 'cash', 'credit_card', 'qris'),
    status enum('pending', 'paid', 'failed') default 'pending',
    tanggal_pembayaran timestamp default current_timestamp,
    waktu_pembayaran timestamp default current_timestamp,
    foreign key (id_reservasi) references reservasi(id_reservasi)
);

create table menu (
    id_menu int auto_increment primary key,
    nama_menu varchar(100),
    deskripsi text,
    harga decimal(12, 2),
    kategori enum('makanan', 'minuman'),
    gambar varchar(255)
)

INSERT INTO meja (nomor_meja, kapasitas, nominal_dp) VALUES
(001, 2, 30000.00),
(002, 2, 30000.00),
(003, 2, 30000.00),
(004, 4, 50000.00),
(005, 4, 50000.00),
(006, 4, 50000.00),
(007, 6, 70000.00),
(008, 6, 70000.00),
(009, 6, 70000.00),
(010, 8, 100000.00),
(011, 8, 100000.00),
(012, 8, 100000.00);


INSERT INTO user (nama_lengkap, email, password, role) VALUES
('Admin Restoran', 'admin@restoran.com', 'admin123', 'admin'),
('Pelanggan Contoh', 'pelanggan@restoran.com', 'pelanggan123', 'pelanggan');

INSERT INTO reservasi (kode_booking, id_user, id_meja, tanggal_reservasi, waktu_reservasi, jumlah_tamu, status, total_harga) VALUES
('GT-20261205-A1B2', 2, 3, '2026-12-05', '19:00:00', 5,  'confirmed', 70000.00),
('GT-20261205-C3D4', 3, 1, '2026-12-05', '18:30:00', 2,  'pending',   50000.00),
('GT-20261206-E5F6', 2, 4, '2026-12-06', '19:30:00', 9,  'pending',   150000.00),
('GT-20261206-G7H8', 3, 2, '2026-12-06', '20:00:00', 4,  'confirmed', 60000.00),
('GT-20261207-J9K0', 2, 4, '2026-12-07', '13:00:00', 11, 'pending',   160000.00),
('GT-20261208-L1M2', 3, 3, '2026-12-08', '19:00:00', 6,  'cancelled', 70000.00);

INSERT INTO pembayaran (id_reservasi, nominal_dp, metode_pembayaran, status)
SELECT
  id_reservasi,
  total_harga,
  CASE
    WHEN kode_booking LIKE '%A1B2' OR kode_booking LIKE '%E5F6' THEN 'transfer'
    WHEN kode_booking LIKE '%C3D4' OR kode_booking LIKE '%L1M2' THEN 'cash'
    ELSE 'credit_card'
  END,
  CASE status
    WHEN 'confirmed' THEN 'paid'
    WHEN 'cancelled' THEN 'failed'
    ELSE 'pending'
  END
FROM reservasi
WHERE kode_booking IN (
  'GT-20261205-A1B2',
  'GT-20261205-C3D4',
  'GT-20261206-E5F6',
  'GT-20261206-G7H8',
  'GT-20261207-J9K0',
  'GT-20261208-L1M2'
);

INSERT INTO menu (nama_menu, deskripsi, harga, kategori, gambar) VALUES
(
    'Wagyu A5', 
    'Potongan daging sapi Jepang kualitas tertinggi dengan pola marbling yang padat. Dipanggang sempurna untuk menghasilkan tekstur yang sangat lembut dan lumer di mulut, disajikan bersama saus spesial chef dan sayuran panggang musiman.', 
    1150000.00, 
    'makanan', 
    'foto/wagyu.png'
),
(
    'Sirloin Steak', 
    'Potongan daging has luar pilihan yang dipanggang sesuai tingkat kematangan favorit Anda. Memiliki keseimbangan rasa daging yang gurih dan tekstur yang juicy, dilengkapi dengan kentang tumbuk lembut serta pilihan saus mushroom atau blackpepper.', 
    245000.00, 
    'makanan', 
    'foto/sirloin.png'
),
(
    'Pasta', 
    'Pasta al dente yang dimasak dengan saus kaya rasa menggunakan bahan-bahan segar pilihan. Dipadukan dengan taburan keju Parmesan tua dan rempah aromatik untuk cita rasa klasik yang memanjakan lidah.', 
    120000.00, 
    'makanan', 
    'foto/pasta.png'
),
(
    'Foie Gras', 
    'Hati angsa premium yang dipanggang cepat hingga bagian luarnya keemasan dan renyah, sementara bagian dalamnya tetap lembut serta creamy. Disajikan di atas roti brioche panggang dengan sentuhan saus buah beri untuk menyeimbangkan rasa gurihnya.', 
    285000.00, 
    'makanan', 
    'foto/foieGras.png'
),
(
    'Virgin Mojito', 
    'Minuman penyegar klasik tanpa alkohol yang memadukan perasan jeruk nipis segar, daun mint yang dihancurkan perlahan, sedikit gula tebu, dan air soda dingin. Memberikan sensasi segar seketika di setiap tegukan.', 
    55000.00, 
    'minuman', 
    'foto/virginMojito.png'
),
(
    'Matcha Latte', 
    'Bubuk teh hijau matcha murni asal Jepang yang dikocok hingga berbusa halus, lalu dipadukan dengan susu segar yang creamy. Menghadirkan rasa earthy yang autentik dengan sedikit sentuhan manis yang menenangkan.', 
    55000.00, 
    'minuman', 
    'foto/matcha.png'
),
(
    'Americano', 
    'Racikan espresso dari biji kopi pilihan yang dipadukan dengan air panas atau dingin. Menghasilkan karakter kopi yang bersih, ringan, namun tetap mempertahankan aroma dan cita rasa asli biji kopi yang kuat.', 
    42000.00, 
    'minuman', 
    'foto/americano.png'
),
(
    'Water', 
    'Air mineral murni yang menyegarkan, tersedia dalam pilihan suhu ruang atau dingin untuk menemani santapan Anda.', 
    25000.00, 
    'minuman', 
    'foto/water.png'
);