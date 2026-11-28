<?php
$host     = "127.0.0.1";
$user     = "root";       // default XAMPP/Laragon
$password = "";           // kosongkan jika pakai default XAMPP
$database = "web_restoran";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
// Hapus baris echo di bawah ini setelah tes koneksi berhasil
echo "Koneksi ke database web_restoran berhasil!";
?>