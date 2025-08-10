<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
$koneksi->set_charset("utf8mb4");

$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

if (!$type || !$id) die("Parameter tidak lengkap.");

if ($type == 'ortu') {
    // cari user_id by user_id (karena id= user_id)
    $koneksi->query("DELETE FROM calon_suami WHERE user_id='$id'");
    $koneksi->query("DELETE FROM calon_istri WHERE user_id='$id'");
    $koneksi->query("DELETE FROM wali_saksi WHERE user_id='$id'");
} elseif ($type == 'wali' || $type == 'saksi') {
    // id = id tabel wali_saksi
    $koneksi->query("DELETE FROM wali_saksi WHERE id='$id'");
}
echo "<script>alert('Data berhasil dihapus');location.href='tua_wali_saksi.php';</script>";
?>
