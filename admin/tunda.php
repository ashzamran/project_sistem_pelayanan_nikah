<?php
include('../inc/koneksi.php');
$id = $_GET['id'] ?? null;
if ($id) {
    $koneksi->query("UPDATE jadwal_nikah SET status='Ditunda' WHERE id=$id");
}
header("Location: dashboard_admin.php");
exit;
?>
