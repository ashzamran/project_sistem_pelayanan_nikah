<?php
session_start();
include('../inc/koneksi.php'); // Pastikan path ke koneksi.php benar

// Pastikan hanya request POST yang diterima
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect atau berikan error jika akses tidak sesuai
    header('Location: ../index.php'); // Ganti dengan halaman default Anda
    exit();
}

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    // Jika user_id tidak ada di session, mungkin belum login
    echo json_encode(['status' => 'error', 'message' => 'User ID tidak ditemukan. Mohon login ulang.']);
    exit();
}

// Periksa koneksi database
if ($koneksi->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal: ' . $koneksi->connect_error]);
    exit();
}

// Update status pendaftaran menjadi 'finalized' di tabel 'users'
// PASTIKAN NAMA TABEL DAN KOLOM INI SESUAI DENGAN DATABASE ANDA
$stmt = $koneksi->prepare("UPDATE users SET status_pendaftaran = 'finalized' WHERE id = ?");

if ($stmt === false) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan query update: ' . $koneksi->error]);
    exit();
}

$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Data berhasil difinalisasi!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal finalisasi data: ' . $stmt->error]);
}

$stmt->close();
$koneksi->close();
?>