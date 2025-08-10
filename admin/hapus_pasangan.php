<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // Hapus di tabel calon_suami
    $koneksi->query("DELETE FROM calon_suami WHERE id = $id");

    // Hapus juga data istri yang terkait (kalau pakai user_id yang sama)
    // atau jika punya relasi id_suami pada calon_istri, sesuaikan query-nya
    // contoh: $koneksi->query("DELETE FROM calon_istri WHERE suami_id = $id");

    // Ini contoh jika pakai user_id
    $koneksi->query("DELETE ci FROM calon_istri ci
                     JOIN calon_suami cs ON ci.user_id = cs.user_id
                     WHERE cs.id = $id");

    echo "<script>
            alert('Data pasangan berhasil dihapus.');
            window.location='data_pasangan.php';
          </script>";
} else {
    echo "<script>
            alert('ID tidak valid.');
            window.location='data_pasangan.php';
          </script>";
}
?>
