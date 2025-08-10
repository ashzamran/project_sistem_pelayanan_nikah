<?php
// Pastikan session_start() dipanggil di awal setiap file yang menggunakan sesi.
session_start(); // Memulai atau melanjutkan sesi PHP. Penting untuk menggunakan variabel sesi seperti $_SESSION.

// Include file koneksi database dari direktori induk (satu level di atas).
// Pastikan path ini benar relatif terhadap lokasi file dashboard_admin.php
include('../inc/koneksi.php'); // Menyertakan file koneksi database untuk terhubung ke MySQL.

// Variabel untuk menyimpan pesan error jika login gagal.
$error_message = ''; // Menginisialisasi variabel untuk pesan error, meskipun tidak digunakan di sini (lebih relevan di login.php).

// ====================================================================================
// Proteksi Halaman: Pastikan hanya admin yang bisa mengakses.
// Jika 'admin_id' tidak ada dalam sesi, arahkan pengguna ke halaman login.
// PENTING: Path ke file login harus benar.
// Berhubung dashboard_admin.php ada di folder 'admin/', maka login.php ada di '../user/'.
// ====================================================================================
if (!isset($_SESSION['admin_id'])) { // Memeriksa apakah sesi 'admin_id' belum diatur (berarti pengguna belum login sebagai admin).
    // Ubah path redirect dari 'login.php' menjadi '../user/login.php'
    header("Location: ../user/login.php"); // Mengarahkan pengguna ke halaman login jika mereka bukan admin.
    exit; // Menghentikan eksekusi skrip setelah pengalihan.
}

// ====================================================================================
// LOGIKA PERMINTAAN PENGGUNA (setujui, tunda)
// Bagian ini menangani aksi dari tombol 'Setujui' dan 'Tunda' pada tabel.
// ====================================================================================

// Jika ada aksi setujui (parameter 'setujui_id' ada di URL)
if (isset($_GET['setujui_id'])) { // Memeriksa apakah parameter 'setujui_id' ada di URL (misal: dashboard_admin.php?setujui_id=123).
    // Gunakan prepared statement untuk keamanan yang lebih baik
    $id = intval($_GET['setujui_id']); // Mengambil nilai ID dari URL dan memastikan itu adalah integer untuk keamanan.

    // Mempersiapkan statement SQL untuk memperbarui status menjadi 'Disetujui'.
    $stmt = $koneksi->prepare("UPDATE jadwal_nikah SET status='Disetujui' WHERE id = ?");
    $stmt->bind_param("i", $id); // Mengikat parameter ID ke placeholder (?) sebagai integer.

    if ($stmt->execute()) { // Mengeksekusi prepared statement.
        if ($stmt->affected_rows > 0) { // Memeriksa apakah ada baris yang terpengaruh (data berhasil diperbarui).
            $_SESSION['success'] = "Permintaan telah disetujui."; // Menyetel pesan sukses di sesi.
        } else {
            $_SESSION['error'] = "Tidak ada perubahan status untuk ID: " . $id . ". Mungkin sudah disetujui atau ID tidak ditemukan."; // Menyetel pesan error jika tidak ada baris yang terpengaruh.
        }
    } else {
        $_SESSION['error'] = "Gagal menyetujui data. Error: " . $stmt->error; // Menyetel pesan error jika eksekusi query gagal.
    }
    $stmt->close(); // Menutup prepared statement.
    header("Location: dashboard_admin.php"); // Mengarahkan kembali ke halaman dashboard admin.
    exit; // Menghentikan eksekusi skrip.
}

// Jika ada aksi tunda (parameter 'tunda_id' ada di URL)
if (isset($_GET['tunda_id'])) { // Memeriksa apakah parameter 'tunda_id' ada di URL.
    // Gunakan prepared statement untuk keamanan yang lebih baik
    $id = intval($_GET['tunda_id']); // Mengambil nilai ID dari URL dan memastikan itu adalah integer.

    // Mempersiapkan statement SQL untuk memperbarui status menjadi 'Ditunda'.
    $stmt = $koneksi->prepare("UPDATE jadwal_nikah SET status='Ditunda' WHERE id = ?");
    $stmt->bind_param("i", $id); // Mengikat parameter ID ke placeholder (?) sebagai integer.

    if ($stmt->execute()) { // Mengeksekusi prepared statement.
        if ($stmt->affected_rows > 0) { // Memeriksa apakah ada baris yang terpengaruh.
            $_SESSION['success'] = "Permintaan telah ditunda."; // Menyetel pesan sukses di sesi.
        } else {
            $_SESSION['error'] = "Tidak ada perubahan status untuk ID: " . $id . ". Mungkin sudah ditunda atau ID tidak ditemukan."; // Menyetel pesan error jika tidak ada baris yang terpengaruh.
        }
    } else {
        $_SESSION['error'] = "Gagal menunda data. Error: " . $stmt->error; // Menyetel pesan error jika eksekusi query gagal.
    }
    $stmt->close(); // Menutup prepared statement.
    header("Location: dashboard_admin.php"); // Mengarahkan kembali ke halaman dashboard admin.
    exit; // Menghentikan eksekusi skrip.
}


// ====================================================================================
// PENGAMBILAN DATA UNTUK DASHBOARD
// Perbaikan: Menambahkan kolom email_pendaftar, no_hp_suami, dan no_hp_istri ke dalam query
// Bagian ini mengambil data dari database untuk ditampilkan di dashboard.
// ====================================================================================

// Hitung total pendaftar (yang statusnya 'Disetujui')
$total_pendaftar = 0; // Menginisialisasi variabel.
$result_pendaftar = $koneksi->query("SELECT COUNT(*) as total FROM jadwal_nikah WHERE status = 'Disetujui'"); // Menjalankan query untuk menghitung jumlah pendaftaran yang disetujui.
if ($result_pendaftar) { // Memeriksa apakah query berhasil.
    $row = $result_pendaftar->fetch_assoc(); // Mengambil hasil query.
    $total_pendaftar = $row['total']; // Menyimpan total pendaftar yang disetujui.
}

// HITUNG TOTAL PERMINTAAN DITUNDA
$total_permintaan_ditunda = 0; // Menginisialisasi variabel.
$result_ditunda_count = $koneksi->query("SELECT COUNT(*) as total FROM jadwal_nikah WHERE status = 'Ditunda'"); // Menjalankan query untuk menghitung jumlah permintaan yang ditunda.
if ($result_ditunda_count) { // Memeriksa apakah query berhasil.
    $row = $result_ditunda_count->fetch_assoc(); // Mengambil hasil query.
    $total_permintaan_ditunda = $row['total']; // Menyimpan total permintaan yang ditunda.
}

// Hitung total permintaan baru (yang statusnya 'Proses')
$total_permintaan_baru = 0; // Menginisialisasi variabel.
$result_permintaan_baru_count = $koneksi->query("SELECT COUNT(*) as total FROM jadwal_nikah WHERE status = 'Proses'"); // Menjalankan query untuk menghitung jumlah permintaan baru.
if ($result_permintaan_baru_count) { // Memeriksa apakah query berhasil.
    $row = $result_permintaan_baru_count->fetch_assoc(); // Mengambil hasil query.
    $total_permintaan_baru = $row['total']; // Menyimpan total permintaan baru.
}

// Data permintaan baru (untuk tabel utama di dashboard)
// Menambahkan JOIN ke tabel 'users' untuk email pendaftar
// Menambahkan JOIN ke tabel 'calon_suami' dan 'calon_istri' untuk nomor HP
$data_pendaftar_baru = $koneksi->query("
SELECT 
    jn.id, 
    cs.nama_suami, 
    ci.nama_istri, 
    jn.tanggal_akad, 
    jn.jam_akad, 
    jn.tempat_nikah, 
    jn.mas_kawin, 
    jn.status,
    u.email AS email_pendaftar, 
    cs.hp_suami AS no_hp_suami, 
    ci.hp_istri AS no_hp_istri
FROM jadwal_nikah jn
JOIN users u ON u.id = jn.user_id
JOIN calon_suami cs ON cs.user_id = jn.user_id
JOIN calon_istri ci ON ci.user_id = jn.user_id
WHERE jn.status = 'Proses'
ORDER BY jn.tanggal_akad ASC
"); // Query kompleks untuk mengambil semua data yang diperlukan dari beberapa tabel terkait.

// Data permintaan yang ditunda (untuk modal "Daftar Pasangan Ditunda")
// Menambahkan JOIN ke tabel 'users' untuk email pendaftar
// Menambahkan JOIN ke tabel 'calon_suami' dan 'calon_istri' untuk nomor HP
$data_permintaan_ditunda_modal = $koneksi->query("
SELECT 
    jn.id, 
    cs.nama_suami, 
    ci.nama_istri, 
    jn.tanggal_akad, 
    jn.jam_akad, 
    jn.tempat_nikah, 
    jn.mas_kawin, 
    jn.status,
    u.email AS email_pendaftar, 
    cs.hp_suami AS no_hp_suami, 
    ci.hp_istri AS no_hp_istri
FROM jadwal_nikah jn
JOIN users u ON u.id = jn.user_id
JOIN calon_suami cs ON cs.user_id = jn.user_id
JOIN calon_istri ci ON ci.user_id = jn.user_id
WHERE jn.status = 'Ditunda'
ORDER BY jn.tanggal_akad DESC
"); // Query serupa untuk data yang ditunda.

if (!$data_permintaan_ditunda_modal) { // Memeriksa jika query untuk data ditunda gagal.
    // Tampilkan pesan error yang lebih jelas di konsol jika query gagal
    error_log("Error fetching delayed requests: " . $koneksi->error); // Mencatat error ke log server.
}

?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin KUA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"> <!-- Mengimpor Font Awesome untuk ikon. -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Mengimpor Bootstrap CSS untuk styling. -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"> <!-- Mengimpor DataTables CSS untuk styling tabel. -->
    <style>
        /* Gaya dasar untuk body */
        body {
            background-color: var(--bs-body-bg); /* Menggunakan variabel CSS Bootstrap untuk warna latar belakang body. */
            color: var(--bs-body-color); /* Menggunakan variabel CSS Bootstrap untuk warna teks body. */
            min-height: 100vh; /* Memastikan body memiliki tinggi minimal 100% dari viewport. */
            display: flex; /* Menggunakan flexbox untuk tata letak. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
        }
        /* Gaya untuk container utama */
        .container-fluid {
            flex-grow: 1; /* Memungkinkan container untuk mengisi ruang yang tersedia. */
            display: flex; /* Menggunakan flexbox. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
        }
        /* Gaya untuk baris utama */
        .row {
            flex-grow: 1; /* Memungkinkan baris untuk mengisi ruang yang tersedia. */
            display: flex; /* Menggunakan flexbox. */
        }
        /* Gaya untuk sidebar navigasi */
        .sidebar {
            background-color: #14532d; /* Warna latar belakang hijau gelap. */
            color: white; /* Warna teks putih. */
            display: flex; /* Menggunakan flexbox. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
            justify-content: space-between; /* Mendistribusikan item dengan ruang di antara mereka. */
            min-height: 100%; /* Memastikan sidebar memiliki tinggi minimal 100%. */
        }
        /* Gaya untuk tautan di sidebar */
        .sidebar a {
            color: white; /* Warna teks putih. */
            text-decoration: none; /* Menghilangkan garis bawah tautan. */
        }
        /* Gaya untuk tautan di sidebar saat di-hover atau aktif */
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #1e3a2f; /* Warna latar belakang saat di-hover/aktif. */
            display: block; /* Memastikan tautan mengisi lebar penuh. */
        }
        /* Gaya untuk tautan navigasi yang aktif */
        .nav-link.active {
            font-weight: bold; /* Teks tebal. */
            background-color: #1e3a2f; /* Warna latar belakang. */
        }
        /* Gaya untuk tombol pengalih tema */
        .theme-toggle {
            position: absolute; /* Posisi absolut. */
            top: 14px; /* Jarak dari atas. */
            right: 20px; /* Jarak dari kanan. */
        }
        /* Gaya untuk kotak informasi (info-box) */
        .info-box {
            display: flex; /* Menggunakan flexbox. */
            align-items: center; /* Menyelaraskan item secara vertikal di tengah. */
            padding: 1rem; /* Padding di dalam kotak. */
            border-radius: 5px; /* Sudut membulat. */
            margin-bottom: 1rem; /* Margin bawah. */
            color: white; /* Warna teks putih. */
            cursor: pointer; /* Kursor berubah menjadi pointer saat di-hover. */
            transition: background-color 0.3s ease; /* Transisi halus untuk perubahan warna latar belakang. */
        }
        /* Gaya untuk kotak informasi saat di-hover */
        .info-box:hover {
            opacity: 0.9; /* Opasitas sedikit berkurang saat di-hover. */
        }
        /* Gaya untuk ikon di kotak informasi */
        .info-box i {
            font-size: 2rem; /* Ukuran font ikon. */
            margin-right: 1rem; /* Margin kanan ikon. */
        }
        /* Warna latar belakang khusus untuk info-box */
        .bg-blue { background-color: #14532d; } /* Warna biru gelap. */
        .bg-green { background-color: #28a745; } /* Warna hijau. */
        .bg-orange { background-color: #f39c12; } /* Warna oranye. */

        /* Gaya untuk mode gelap */
        html[data-bs-theme="dark"] body {
            background-color: #212529; /* Warna latar belakang gelap. */
            color: #f8f9fa; /* Warna teks terang. */
        }

        html[data-bs-theme="dark"] .sidebar {
            background-color: #212529; /* Warna sidebar gelap. */
        }

        html[data-bs-theme="dark"] .sidebar a:hover,
        html[data-bs-theme="dark"] .sidebar a.active {
            background-color: #343a40; /* Warna latar belakang hover/aktif di mode gelap. */
        }

        html[data-bs-theme="dark"] .info-box.bg-blue { background-color: #007bff; } /* Warna biru terang di mode gelap. */
        html[data-bs-theme="dark"] .info-box.bg-green { background-color: #28a745; } /* Warna hijau di mode gelap. */
        html[data-bs-theme="dark"] .info-box.bg-orange { background-color: #ffc107; color: #212529; } /* Warna oranye di mode gelap. */

        /* Gaya untuk tabel DataTables di mode gelap */
        html[data-bs-theme="dark"] .dataTables_wrapper .table {
            color: #f8f9fa; /* Warna teks tabel terang. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .table thead th {
            background-color: #343a40 !important; /* Warna latar belakang header tabel gelap. */
            color: #f8f9fa !important; /* Warna teks header tabel terang. */
            border-color: #495057 !important; /* Warna border header tabel. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .table tbody tr {
            background-color: #2b3035 !important; /* Warna latar belakang baris tabel gelap. */
            color: #f8f9fa !important; /* Warna teks baris tabel terang. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .table tbody tr:hover {
            background-color: #3a4046 !important; /* Warna latar belakang baris tabel saat di-hover. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .table tbody td {
            border-color: #495057 !important; /* Warna border sel tabel. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_paginate .pagination .page-item .page-link {
            background-color: #343a40 !important; /* Warna latar belakang pagination gelap. */
            color: #f8f9fa !important; /* Warna teks pagination terang. */
            border-color: #495057 !important; /* Warna border pagination. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_paginate .pagination .page-item.active .page-link {
            background-color: #007bff !important; /* Warna latar belakang pagination aktif. */
            border-color: #007bff !important; /* Warna border pagination aktif. */
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_filter input,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_length select {
            background-color: #343a40 !important; /* Warna latar belakang input filter/length gelap. */
            color: #f8f9fa !important; /* Warna teks input filter/length terang. */
            border-color: #495057 !important; /* Warna border input filter/length. */
        }
    </style>
</head>
<body>

<div class="container-fluid d-flex flex-column min-vh-100">
    <div class="row flex-grow-1">
        <nav class="col-md-2 sidebar py-4">
            <div>
                <div class="text-center mb-3">
                    <img src="../gambar/logokua.jpg" alt="Logo" class="img-fluid" style="width:80px; height:80px; object-fit: contain;"> <!-- Logo KUA. -->
                    <h5 class="mt-2">ADMIN KUA</h5> <!-- Judul panel admin. -->
                </div>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link active" href="#"><i class="fa fa-dashboard me-2"></i> Dashboard</a> <!-- Tautan ke Dashboard (aktif). -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" role="button" aria-expanded="false" aria-controls="pendaftaranMenu">
                            <i class="fa fa-folder-open me-2"></i> Pendaftaran <!-- Tautan dropdown Pendaftaran. -->
                        </a>
                        <div class="collapse ms-2" id="pendaftaranMenu"> <!-- Konten dropdown Pendaftaran. -->
                            <ul class="nav flex-column ms-3">
                                <li class="nav-item mb-1"><a class="nav-link" href="data_pasangan.php"><i class="fa fa-users me-2"></i> Data Pasangan</a></li> <!-- Sub-menu Data Pasangan. -->
                                <li class="nav-item mb-1"><a class="nav-link" href="tua_wali_saksi.php"><i class="fa fa-users me-2"></i> Data Orang Tua & Wali & Saksi</a></li> <!-- Sub-menu Data Orang Tua & Wali & Saksi. -->
                                <li class="nav-item mb-1"><a class="nav-link" href="dokumen_nikah.php"><i class="fa fa-file-alt me-2"></i> Dokumen Pasangan</a></li> <!-- Sub-menu Dokumen Pasangan. -->
                                <li class="nav-item"><a class="nav-link" href="jadwal&lokasi.php"><i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi</a></li> <!-- Sub-menu Jadwal & Lokasi. -->
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kalender.php"><i class="fa fa-calendar me-2"></i> Kalender</a> <!-- Tautan ke Kalender. -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="laporan.php"><i class="fa fa-file me-2"></i> Laporan / Arsip</a> <!-- Tautan ke Laporan / Arsip. -->
                    </li>
                </ul>
            </div>
            <div class="mt-4 px-3 text-center">
                <a class="nav-link fw-bold fs-5 d-inline-block" href="logout_admin.php"><i class="fa fa-sign-out-alt me-2"></i> Logout</a> <!-- Tombol Logout. -->
            </div>
        </nav>

        <main class="col-md-10 p-4 position-relative">
            <button class="btn btn-outline-secondary theme-toggle align-middle" onclick="toggleTheme()">
                <i class="fa fa-moon me-1"></i> Mode Gelap <!-- Tombol untuk mengganti tema (mode terang/gelap). -->
            </button>
            <h2 class="mt-0 d-inline-block align-middle">Dashboard Admin Pelayanan Nikah</h2> <!-- Judul utama halaman. -->

            <?php if (isset($_SESSION['success'])): ?> <!-- Memeriksa apakah ada pesan sukses dari sesi. -->
            <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div> <!-- Menampilkan pesan sukses. -->
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?> <!-- Memeriksa apakah ada pesan error dari sesi. -->
            <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div> <!-- Menampilkan pesan error. -->
            <?php endif; ?>

            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="info-box bg-blue"> <!-- Kotak informasi untuk total pendaftaran disetujui. -->
                        <i class="fa fa-users"></i> <!-- Ikon pengguna. -->
                        <div>
                            <h5><?= $total_pendaftar ?></h5> <!-- Menampilkan jumlah total pendaftar yang disetujui. -->
                            <p>Total Pendaftaran Yang Disetujui</p> <!-- Deskripsi kotak informasi. -->
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box bg-green" data-bs-toggle="modal" data-bs-target="#modalTundaPermintaan"> <!-- Kotak informasi untuk permintaan ditunda (dengan trigger modal). -->
                        <i class="fa fa-clock"></i> <!-- Ikon jam. -->
                        <div>
                            <h5><?= $total_permintaan_ditunda ?></h5> <!-- Menampilkan jumlah total permintaan yang ditunda. -->
                            <p>Tunda Permintaan</p> <!-- Deskripsi kotak informasi. -->
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box bg-orange"> <!-- Kotak informasi untuk permintaan baru. -->
                        <i class="fa fa-envelope"></i> <!-- Ikon amplop. -->
                        <div>
                            <h5><?= $total_permintaan_baru ?></h5> <!-- Menampilkan jumlah total permintaan baru. -->
                            <p>Permintaan Baru</p> <!-- Deskripsi kotak informasi. -->
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mt-5 mb-3">Data Permintaan Baru</h4> <!-- Judul untuk tabel data permintaan baru. -->
            <div class="card mb-5">
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-striped" id="tabelPermintaanBaru"> <!-- Tabel untuk menampilkan data permintaan baru. -->
                        <thead>
                            <tr>
                                <th>No</th> <!-- Header kolom Nomor. -->
                                <th>Nama Suami</th> <!-- Header kolom Nama Suami. -->
                                <th>Nama Istri</th> <!-- Header kolom Nama Istri. -->
                                <th>Email Pendaftar</th> <!-- Kolom baru: Header kolom Email Pendaftar. -->
                                <th>HP Suami</th> <!-- Kolom baru: Header kolom HP Suami. -->
                                <th>HP Istri</th> <!-- Kolom baru: Header kolom HP Istri. -->
                                <th>Tanggal Akad</th> <!-- Header kolom Tanggal Akad. -->
                                <th>Waktu Akad</th> <!-- Header kolom Waktu Akad. -->
                                <th>Lokasi Akad</th> <!-- Header kolom Lokasi Akad. -->
                                <th>Mas Kawin</th> <!-- Header kolom Mas Kawin. -->
                                <th>Status</th> <!-- Header kolom Status. -->
                                <th>Aksi</th> <!-- Header kolom Aksi (untuk tombol Setujui/Tunda). -->
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1; // Inisialisasi nomor urut.
                            if ($data_pendaftar_baru && $data_pendaftar_baru->num_rows > 0) { // Memeriksa apakah ada data permintaan baru.
                                while ($row = $data_pendaftar_baru->fetch_assoc()) { // Melakukan loop untuk setiap baris data.
                            ?>
                            <tr>
                                <td><?= $no++ ?></td> <!-- Menampilkan nomor urut dan menaikkan nilainya. -->
                                <td><?= htmlspecialchars($row['nama_suami']) ?></td> <!-- Menampilkan nama suami (diamankan dari XSS). -->
                                <td><?= htmlspecialchars($row['nama_istri']) ?></td> <!-- Menampilkan nama istri (diamankan dari XSS). -->
                                <td><?= htmlspecialchars($row['email_pendaftar']) ?></td> <!-- Data baru: Menampilkan email pendaftar. -->
                                <td><?= htmlspecialchars($row['no_hp_suami']) ?></td> <!-- Data baru: Menampilkan nomor HP suami. -->
                                <td><?= htmlspecialchars($row['no_hp_istri']) ?></td> <!-- Data baru: Menampilkan nomor HP istri. -->
                                <td><?= htmlspecialchars($row['tanggal_akad']) ?></td> <!-- Menampilkan tanggal akad. -->
                                <td><?= htmlspecialchars($row['jam_akad']) ?></td> <!-- Menampilkan jam akad. -->
                                <td><?= htmlspecialchars($row['tempat_nikah']) ?></td> <!-- Menampilkan lokasi akad. -->
                                <td><?= htmlspecialchars($row['mas_kawin']) ?></td> <!-- Menampilkan mas kawin. -->
                                <td><?= htmlspecialchars($row['status']) ?></td> <!-- Menampilkan status pendaftaran. -->
                                <td>
                                    <!-- Tombol Edit telah dihapus dari sini -->
                                    <a href="dashboard_admin.php?setujui_id=<?= $row['id'] ?>" class="btn btn-sm btn-success me-1" onclick="return confirm('Setujui permintaan ini?')">Setujui</a> <!-- Tombol Setujui: Mengubah status menjadi 'Disetujui'. -->
                                    <a href="dashboard_admin.php?tunda_id=<?= $row['id'] ?>" class="btn btn-sm btn-warning" onclick="return confirm('Tunda permintaan ini?')">Tunda</a> <!-- Tombol Tunda: Mengubah status menjadi 'Ditunda'. -->
                                </td>
                            </tr>
                            <?php
                                }
                            }
                            // TIDAK PERLU baris colspan di sini. DataTables akan menanganinya dengan opsi `language.emptyTable`
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<div class="modal fade" id="modalTundaPermintaan" tabindex="-1" aria-labelledby="modalTundaPermintaanLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTundaPermintaanLabel">Daftar Pasangan Ditunda</h5> <!-- Judul modal. -->
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button> <!-- Tombol tutup modal. -->
            </div>
            <div class="modal-body table-responsive">
                <table class="table table-bordered table-striped" id="tabelDitunda"> <!-- Tabel untuk menampilkan data pasangan ditunda di dalam modal. -->
                    <thead>
                        <tr>
                            <th>No</th> <!-- Header kolom Nomor. -->
                            <th>Nama Suami</th> <!-- Header kolom Nama Suami. -->
                            <th>Nama Istri</th> <!-- Header kolom Nama Istri. -->
                            <th>Email Pendaftar</th> <!-- Kolom baru: Header kolom Email Pendaftar. -->
                            <th>HP Suami</th> <!-- Kolom baru: Header kolom HP Suami. -->
                            <th>HP Istri</th> <!-- Kolom baru: Header kolom HP Istri. -->
                            <th>Tanggal Akad Awal</th> <!-- Header kolom Tanggal Akad Awal. -->
                            <th>Waktu Akad Awal</th> <!-- Header kolom Waktu Akad Awal. -->
                            <th>Lokasi Akad Awal</th> <!-- Header kolom Lokasi Akad Awal. -->
                            <th>Status</th> <!-- Header kolom Status. -->
                            <th>Aksi</th> <!-- Header kolom Aksi (untuk tombol Setujui/Edit). -->
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no_ditunda = 1; // Inisialisasi nomor urut untuk tabel modal.
                        // Pastikan data_permintaan_ditunda_modal valid sebelum mencoba memprosesnya
                        if ($data_permintaan_ditunda_modal && $data_permintaan_ditunda_modal->num_rows > 0) { // Memeriksa apakah ada data permintaan ditunda.
                            $data_permintaan_ditunda_modal->data_seek(0); // Mengatur ulang pointer hasil query ke awal.
                            while ($row_ditunda = $data_permintaan_ditunda_modal->fetch_assoc()) { // Melakukan loop untuk setiap baris data.
                        ?>
                        <tr>
                            <td><?= $no_ditunda++ ?></td> <!-- Menampilkan nomor urut dan menaikkan nilainya. -->
                            <td><?= htmlspecialchars($row_ditunda['nama_suami']) ?></td> <!-- Menampilkan nama suami. -->
                            <td><?= htmlspecialchars($row_ditunda['nama_istri']) ?></td> <!-- Menampilkan nama istri. -->
                            <td><?= htmlspecialchars($row_ditunda['email_pendaftar']) ?></td> <!-- Data baru: Menampilkan email pendaftar. -->
                            <td><?= htmlspecialchars($row_ditunda['no_hp_suami']) ?></td> <!-- Data baru: Menampilkan nomor HP suami. -->
                            <td><?= htmlspecialchars($row_ditunda['no_hp_istri']) ?></td> <!-- Data baru: Menampilkan nomor HP istri. -->
                            <td><?= htmlspecialchars($row_ditunda['tanggal_akad']) ?></td> <!-- Menampilkan tanggal akad. -->
                            <td><?= htmlspecialchars($row_ditunda['jam_akad']) ?></td> <!-- Menampilkan jam akad. -->
                            <td><?= htmlspecialchars($row_ditunda['tempat_nikah']) ?></td> <!-- Menampilkan lokasi akad. -->
                            <td><?= htmlspecialchars($row_ditunda['status']) ?></td> <!-- Menampilkan status pendaftaran. -->
                            <td>
                                <a href="edit_pendaftaran.php?id=<?= $row_ditunda['id'] ?>" class="btn btn-sm btn-info me-1">Edit</a> <!-- Tombol Edit: Mengarahkan ke halaman edit_pendaftaran.php dengan ID. -->
                                <a href="dashboard_admin.php?setujui_id=<?= $row_ditunda['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Setujui kembali permintaan ini?')">Setujui</a> <!-- Tombol Setujui: Mengubah status menjadi 'Disetujui'. -->
                            </td>
                        </tr>
                        <?php
                            }
                        }
                        // TIDAK PERLU baris colspan di sini. DataTables akan menanganinya dengan opsi `language.emptyTable`
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button> <!-- Tombol tutup modal. -->
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script> <!-- Mengimpor jQuery. -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Mengimpor Bootstrap JS. -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script> <!-- Mengimpor DataTables JS. -->
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script> <!-- Mengimpor integrasi DataTables dengan Bootstrap 5. -->

<script>
    // Fungsi untuk mengganti tema (mode terang/gelap)
    function toggleTheme() {
        const html = document.documentElement; // Mengambil elemen <html>.
        const currentTheme = html.getAttribute('data-bs-theme'); // Mendapatkan tema saat ini.
        const newTheme = currentTheme === 'light' ? 'dark' : 'light'; // Menentukan tema baru.
        html.setAttribute('data-bs-theme', newTheme); // Mengatur tema baru pada elemen <html>.
        const btn = document.querySelector('.theme-toggle'); // Mengambil tombol pengalih tema.
        if (btn) { // Memeriksa apakah tombol ada.
            btn.innerHTML = newTheme === 'light' // Mengubah teks dan ikon tombol sesuai tema baru.
                ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                : '<i class="fa fa-sun me-1"></i> Mode Terang';
        }
        localStorage.setItem('theme', newTheme); // Menyimpan tema yang dipilih di localStorage.
    }

    $(document).ready(function () {
        // Inisialisasi DataTable untuk tabelPermintaanBaru
        $('#tabelPermintaanBaru').DataTable({
            responsive: true, // Mengaktifkan responsivitas tabel.
            autoWidth: false, // Menonaktifkan penyesuaian lebar kolom otomatis.
            ordering: true, // Mengaktifkan pengurutan kolom.
            // Penting: tambahkan opsi language untuk menangani tabel kosong
            "language": {
                "emptyTable": "Tidak ada permintaan baru." // Pesan yang ditampilkan jika tabel kosong.
            }
        });

        // Inisialisasi DataTable untuk tabelDitunda saat modal ditampilkan
        $('#modalTundaPermintaan').on('shown.bs.modal', function () { // Event listener saat modal ditampilkan.
            // Hancurkan instance DataTable sebelumnya jika ada untuk menghindari duplikasi
            if ($.fn.DataTable.isDataTable('#tabelDitunda')) { // Memeriksa apakah DataTables sudah diinisialisasi pada tabel ini.
                $('#tabelDitunda').DataTable().destroy(); // Menghancurkan instance DataTables yang sudah ada.
            }
            // Inisialisasi ulang DataTable
            $('#tabelDitunda').DataTable({
                responsive: true, // Mengaktifkan responsivitas tabel.
                autoWidth: false, // Menonaktifkan penyesuaian lebar kolom otomatis.
                ordering: true, // Mengaktifkan pengurutan kolom.
                // Penting: tambahkan opsi language untuk menangani tabel kosong
                "language": {
                    "emptyTable": "Tidak ada permintaan yang ditunda." // Pesan yang ditampilkan jika tabel kosong.
                }
            });
        });

        // Set tema saat halaman dimuat
        const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); // Mendapatkan tema dari localStorage atau preferensi sistem.
        document.documentElement.setAttribute('data-bs-theme', storedTheme); // Mengatur tema pada elemen <html>.
        const btn = document.querySelector('.theme-toggle'); // Mengambil tombol pengalih tema.
        if (btn) { // Memeriksa apakah tombol ada.
            btn.innerHTML = storedTheme === 'light' // Mengubah teks dan ikon tombol sesuai tema yang disimpan.
                ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                : '<i class="fa fa-sun me-1"></i> Mode Terang';
        }
    });
</script>
</body>
</html>
