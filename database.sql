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
    metode_pembayaran enum('transfer', 'cash', 'credit_card'),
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