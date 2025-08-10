<?php
// Pastikan ini adalah baris pertama untuk memulai sesi
session_start();

// Hapus semua variabel sesi
session_unset();

// Hancurkan sesi
session_destroy();

// Redirect ke halaman login yang berada di folder 'user'
// Path: dari 'admin/' ke 'user/login.php'
header("Location: ../user/login.php");
exit;
?>
