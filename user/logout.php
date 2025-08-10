<?php
// Pastikan ini adalah baris pertama untuk memulai sesi
session_start();

// Hapus semua variabel sesi
session_unset();

// Hancurkan sesi
session_destroy();

// Redirect ke halaman login yang berada di folder yang sama
// Path: dari 'user/' ke 'login.php'
header("Location: halaman_daftar.php");
exit;
?>
