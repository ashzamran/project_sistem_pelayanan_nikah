<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $koneksi->query("DELETE FROM jadwal_nikah WHERE id = $id");
    echo "<script>alert('Data jadwal berhasil dihapus'); window.location='jadwal&lokasi.php';</script>";
} else {
    echo "<script>alert('ID tidak valid'); window.location='jadwal&lokasi.php';</script>";
}
