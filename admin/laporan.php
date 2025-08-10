<?php
// Pastikan tidak ada karakter atau spasi kosong sebelum tag <?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Query pasangan yang sudah disetujui & sudah akad
// Menambahkan semua kolom jadwal nikah yang relevan
$sql = "
SELECT
    cs.user_id,
    cs.nama_suami, cs.bin_suami, cs.nik_suami, cs.email_suami, cs.hp_suami,
    cs.tempat_lahir_suami, cs.tgl_lahir_suami, cs.umur_suami, cs.status_suami AS status_perkawinan_suami, cs.warga_suami,
    cs.negara_suami, cs.paspor_suami, cs.agama_suami, cs.pekerjaan_suami, cs.pendidikan_suami,
    cs.alamat_suami,
    cs.ayah_meninggal AS ayah_meninggal_suami, cs.nama_ayah AS nama_ayah_suami, cs.nik_ayah AS nik_ayah_suami, cs.tempat_lahir_ayah AS tempat_lahir_ayah_suami, cs.tgl_lahir_ayah AS tgl_lahir_ayah_suami,
    cs.warga_ayah AS warga_ayah_suami, cs.negara_ayah AS negara_ayah_suami, cs.paspor_ayah AS paspor_ayah_suami, cs.agama_ayah AS agama_ayah_suami, cs.pekerjaan_ayah AS pekerjaan_ayah_suami, cs.alamat_ayah AS alamat_ayah_suami,
    cs.ibu_meninggal AS ibu_meninggal_suami, cs.nama_ibu AS nama_ibu_suami, cs.nik_ibu AS nik_ibu_suami, cs.tempat_lahir_ibu AS tempat_lahir_ibu_suami, cs.tgl_lahir_ibu AS tgl_lahir_ibu_suami,
    cs.warga_ibu AS warga_ibu_suami, cs.negara_ibu AS negara_ibu_suami, cs.paspor_ibu AS paspor_ibu_suami, cs.agama_ibu AS agama_ibu_suami, cs.pekerjaan_ibu AS pekerjaan_ibu_suami, cs.alamat_ibu AS alamat_ibu_suami,

    ci.nama_istri, ci.binti_istri, ci.nik_istri, ci.email_istri, ci.hp_istri,
    ci.tempat_lahir_istri, ci.tgl_lahir_istri, ci.umur_istri, ci.status_istri AS status_perkawinan_istri, ci.warga_istri,
    ci.negara_istri, ci.paspor_istri, ci.agama_istri, ci.pekerjaan_istri, ci.pendidikan_istri,
    ci.alamat_istri,
    ci.ayah_meninggal AS ayah_meninggal_istri, ci.nama_ayah AS nama_ayah_istri, ci.nik_ayah AS nik_ayah_istri, ci.tempat_lahir_ayah AS tempat_lahir_ayah_istri, ci.tgl_lahir_ayah AS tgl_lahir_ayah_istri,
    ci.warga_ayah AS warga_ayah_istri, ci.negara_ayah AS negara_ayah_istri, ci.paspor_ayah AS paspor_ayah_istri, ci.agama_ayah AS agama_ayah_istri, ci.pekerjaan_ayah AS pekerjaan_ayah_istri, ci.alamat_ayah AS alamat_ayah_istri,
    ci.ibu_meninggal AS ibu_meninggal_istri, ci.nama_ibu AS nama_ibu_istri, ci.nik_ibu AS nik_ibu_istri, ci.tempat_lahir_ibu AS tempat_lahir_ibu_istri, ci.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
    ci.warga_ibu AS warga_ibu_istri, ci.negara_ibu AS negara_ibu_istri, ci.paspor_ibu AS paspor_ibu_istri, ci.agama_ibu AS agama_ibu_istri, ci.pekerjaan_ibu AS pekerjaan_ibu_istri, ci.alamat_ibu AS alamat_ibu_istri,

    u.email AS email_user,
    jn.status AS status_akad,
    jn.mas_kawin, jn.tanggal_akad, jn.jam_akad, jn.tempat_nikah, jn.alamat AS alamat_akad
FROM calon_suami cs
LEFT JOIN calon_istri ci ON cs.user_id = ci.user_id
LEFT JOIN users u ON cs.user_id = u.id
JOIN jadwal_nikah jn ON cs.user_id = jn.user_id
WHERE jn.status = 'Disetujui'
AND STR_TO_DATE(CONCAT(jn.tanggal_akad, ' ', jn.jam_akad), '%Y-%m-%d %H:%i:%s') < NOW()
ORDER BY cs.id DESC;
";
$result = $koneksi->query($sql);

// Tambahkan pemeriksaan error untuk setiap query
if (!$result) {
    die("Query data pasangan gagal: " . $koneksi->error);
}

// Query data orang tua (hanya sertakan status_akad untuk badge)
$sqlOrangTua = "
SELECT
    cs.user_id,
    cs.nama_suami,
    cs.ayah_meninggal AS ayah_meninggal_suami,
    cs.nama_ayah AS nama_ayah_suami,
    cs.nik_ayah AS nik_ayah_suami,
    cs.tempat_lahir_ayah AS tempat_lahir_ayah_suami,
    cs.tgl_lahir_ayah AS tgl_lahir_ayah_suami,
    cs.warga_ayah AS warga_ayah_suami,
    cs.negara_ayah AS negara_ayah_suami,
    cs.paspor_ayah AS paspor_ayah_suami,
    cs.agama_ayah AS agama_ayah_suami,
    cs.pekerjaan_ayah AS pekerjaan_ayah_suami,
    cs.alamat_ayah AS alamat_ayah_suami,
    cs.ibu_meninggal AS ibu_meninggal_suami,
    cs.nama_ibu AS nama_ibu_suami,
    cs.nik_ibu AS nik_ibu_suami,
    cs.tempat_lahir_ibu AS tempat_lahir_ibu_suami,
    cs.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
    cs.warga_ibu AS warga_ibu_suami,
    cs.negara_ibu AS negara_ibu_suami,
    cs.paspor_ibu AS paspor_ibu_suami,
    cs.agama_ibu AS agama_ibu_suami,
    cs.pekerjaan_ibu AS pekerjaan_ibu_suami,
    cs.alamat_ibu AS alamat_ibu_istri,

    ci.nama_istri,
    ci.ayah_meninggal AS ayah_meninggal_istri,
    ci.nama_ayah AS nama_ayah_istri,
    ci.nik_ayah AS nik_ayah_istri,
    ci.tempat_lahir_ayah AS tempat_lahir_ayah_istri,
    ci.tgl_lahir_ayah AS tgl_lahir_ayah_istri,
    ci.warga_ayah AS warga_ayah_istri,
    ci.negara_ayah AS negara_ayah_istri,
    ci.paspor_ayah AS paspor_ayah_istri,
    ci.agama_ayah AS agama_ayah_istri,
    ci.pekerjaan_ayah AS pekerjaan_ayah_istri, ci.alamat_ayah AS alamat_ayah_istri,
    ci.ibu_meninggal AS ibu_meninggal_istri,
    ci.nama_ibu AS nama_ibu_istri,
    ci.nik_ibu AS nik_ibu_istri,
    ci.tempat_lahir_ibu AS tempat_lahir_ibu_istri,
    ci.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
    ci.warga_ibu AS warga_ibu_istri,
    ci.negara_ibu AS negara_ibu_istri,
    ci.paspor_ibu AS paspor_ibu_istri, ci.agama_ibu AS agama_ibu_istri, ci.pekerjaan_ibu AS pekerjaan_ibu_istri, ci.alamat_ibu AS alamat_ibu_istri,
    jn.status AS status_akad
FROM calon_suami cs
JOIN calon_istri ci ON cs.user_id = ci.user_id
JOIN jadwal_nikah jn ON cs.user_id = jn.user_id
WHERE jn.status = 'Disetujui'
AND STR_TO_DATE(CONCAT(jn.tanggal_akad, ' ', jn.jam_akad), '%Y-%m-%d %H:%i:%s') < NOW()
";
$resultOrangTua = $koneksi->query($sqlOrangTua);

if (!$resultOrangTua) {
    die("Query data orang tua gagal: " . $koneksi->error);
}

// Query data wali & saksi (hanya sertakan status_akad untuk badge)
$sql_wali = "
SELECT
    ws.*,
    cs.nama_suami, ci.nama_istri,
    jn.status AS status_akad
FROM wali_saksi ws
JOIN calon_suami cs ON ws.user_id = cs.user_id
JOIN calon_istri ci ON ws.user_id = ci.user_id
JOIN jadwal_nikah jn ON ws.user_id = jn.user_id
WHERE jn.status = 'Disetujui'
AND STR_TO_DATE(CONCAT(jn.tanggal_akad, ' ', jn.jam_akad), '%Y-%m-%d %H:%i:%s') < NOW()
ORDER BY ws.id DESC
";
$result_wali = $koneksi->query($sql_wali);

if (!$result_wali) {
    die("Query data wali gagal: " . $koneksi->error);
}

?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Nikah dan Dokumen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css"/>
    <style>
        /* Define Green Color Palette for Light Mode */
        :root {
            --bs-primary-green: #28a745; /* A standard green, adjust as needed */
            --bs-secondary-green: #e9f5ee; /* Lighter green for accents */
            --bs-dark-green: #14532d; /* Dark green for sidebar/strong elements */
            --bs-light-green: #d4edda; /* Very light green for striped tables */
            --bs-border-green: #a7d9b9; /* Greenish border */
            --bs-text-muted-green: #6c757d; /* Slightly muted for small text */
            --bs-table-text-color: #212529; /* Default text color for table in light mode */
            --bs-table-header-text-color: #ffffff; /* Text color for table headers */
        }

        /* Base styles */
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background-color: var(--bs-body-bg);
            color: var(--bs-body-color);
            font-family: 'Segoe UI', sans-serif;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .fixed-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background-color: var(--bs-dark-green); /* Darker green */
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .fixed-sidebar .nav-link {
            color: white;
            text-decoration: none;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .fixed-sidebar .nav-link:hover,
        .fixed-sidebar .nav-link.active {
            background-color: #1e3a2f; /* Slightly lighter dark green */
        }
        main {
            margin-left: 250px;
            padding: 3rem;
            position: relative;
            transition: margin-left 0.3s ease, background-color 0.3s ease;
        }
        td small {
            display: block;
            color: var(--bs-text-muted-green);
            font-size: 0.75em;
        }
        .theme-toggle {
            position: absolute;
            top: 1.5rem;
            right: 3rem;
            z-index: 10;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
            background-color: var(--bs-primary-green); /* Green button */
            color: white;
            border-color: var(--bs-primary-green);
        }
        .theme-toggle:hover {
            background-color: #218838; /* Darker green on hover */
            border-color: #218838;
        }
        img { max-width: 80px; height: auto; border: 1px solid #ccc; padding: 2px; }

        /* Table Specific Styles */
        .data-card {
            background-color: var(--bs-body-bg);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08); /* Softer shadow */
            padding: 20px;
            margin-bottom: 2rem;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid var(--bs-border-green); /* Greenish border for cards */
        }
        .data-card h3 {
            color: var(--bs-primary-green);
            margin-bottom: 1.5rem;
            font-weight: 600;
            border-bottom: 2px solid var(--bs-secondary-green); /* Lighter green line */
            padding-bottom: 0.5rem;
        }
        .table-responsive {
            margin-top: 1rem;
        }
        .table {
            --bs-table-bg: var(--bs-body-bg);
            --bs-table-striped-bg: var(--bs-light-green); /* Very light green for striped */
            --bs-table-hover-bg: #c8e6c9; /* Light green on hover */
            --bs-table-color: var(--bs-table-text-color); /* Apply table text color */
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--bs-border-green); /* Consistent green border */
        }
        .table thead {
            background: linear-gradient(to right, #1a8a2d, #3cb056); /* This is the `table-info` gradient */
            color: var(--bs-table-header-text-color);
            font-size: 0.9em;
        }
        /* Targetkan elemen sortir dalam header tabel agar latar belakangnya putih */
        .table thead th.sorting,
        .table thead th.sorting_asc,
        .table thead th.sorting_desc {
            background-color: white !important; /* Latar belakang putih */
            color: #333 !important; /* Warna teks gelap agar terlihat di latar putih */
            box-shadow: inset 0 0 0 9999px white; /* Hack untuk memastikan latar belakang putih override gradien */
        }
        /* Remove specific table-success header background as all will use table-info gradient now */
        .table th, .table td {
            vertical-align: middle;
            padding: 0.75rem;
            border-color: var(--bs-border-green); /* Consistent green border */
            color: var(--bs-table-color); /* Apply text color to table cells */
        }
        .table tbody tr:nth-of-type(odd) {
            background-color: var(--bs-table-striped-bg);
        }
        .table tbody tr:hover {
            background-color: var(--bs-table-hover-bg);
        }

        /* DataTables specific styling for better dark mode compatibility */
        /* Make DataTables elements match Bootstrap theme */
        .dataTables_wrapper .dt-buttons .btn,
        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_paginate .pagination .page-item .page-link {
            background-color: var(--bs-secondary-green) !important; /* Lighter green for controls */
            color: var(--bs-table-text-color) !important; /* Dark text on light green */
            border-color: var(--bs-border-green) !important;
        }
        /* Tambahan CSS untuk mengubah latar belakang input filter menjadi putih */
        .dataTables_wrapper .dataTables_filter input {
            background-color: white !important; /* Override latar belakang hijau */
        }
        .dataTables_wrapper .dt-buttons .btn:hover,
        .dataTables_wrapper .dataTables_paginate .pagination .page-item .page-link:hover {
            background-color: #81c784 !important; /* Darker green on hover */
            color: white !important; /* White text on hover */
        }
        .dataTables_wrapper .dataTables_paginate .pagination .page-item.active .page-link {
            background-color: var(--bs-primary-green) !important;
            border-color: var(--bs-primary-green) !important;
            color: white !important;
        }
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_filter label,
        .dataTables_wrapper .dataTables_length label {
            color: var(--bs-text-muted-green) !important;
        }

        /* --- Dark Theme Styles --- */
        html[data-bs-theme="dark"] {
            /* Define Green Color Palette for Dark Mode */
            --bs-body-bg: #212529; /* Dark background */
            --bs-body-color: #e2e6ea; /* Light text color for general body */
            --bs-primary-green: #4CAF50; /* Brighter green for highlights in dark mode */
            --bs-secondary-green: #343a40; /* Darker grey for background elements */
            --bs-dark-green: #0b0c0f; /* Even darker for sidebar */
            --bs-light-green: #2a2e32; /* Dark grey for striped tables */
            --bs-border-green: #495057; /* Darker grey border */
            --bs-text-muted-green: #adb5bd; /* Lighter muted color for small text */
            --bs-table-text-color: #e2e6ea; /* Light text color for table in dark mode */
            --bs-table-header-text-color: #ffffff; /* Text color for table headers in dark mode (keep white) */
        }

        html[data-bs-theme="dark"] .fixed-sidebar {
            background-color: var(--bs-dark-green);
            border-right: 1px solid var(--bs-border-green);
        }
        html[data-bs-theme="dark"] .fixed-sidebar .nav-link:hover,
        html[data-bs-theme="dark"] .fixed-sidebar .nav-link.active {
            background-color: #1a1e22;
        }
        html[data-bs-theme="dark"] .theme-toggle {
            background-color: var(--bs-secondary-green);
            color: var(--bs-body-color);
            border-color: var(--bs-border-green);
        }
        html[data-bs-theme="dark"] .theme-toggle:hover {
            background-color: #495057;
        }

        html[data-bs-theme="dark"] .data-card {
            background-color: #2c3034;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            border: 1px solid var(--bs-border-green);
        }
        html[data-bs-theme="dark"] .data-card h3 {
            color: var(--bs-primary-green);
            border-bottom-color: var(--bs-secondary-green);
        }
        html[data-bs-theme="dark"] .table {
            border: 1px solid var(--bs-border-green);
            box-shadow: none;
        }
        html[data-bs-theme="dark"] .table thead {
            background: linear-gradient(to right, #125526, #21703e); /* Darker green gradient consistent */
            color: var(--bs-table-header-text-color); /* Use header text color */
        }
        /* Perbaikan untuk dark mode agar tidak terlalu kontras jika putih */
        html[data-bs-theme="dark"] .table thead th.sorting,
        html[data-bs-theme="dark"] .table thead th.sorting_asc,
        html[data-bs-theme="dark"] .table thead th.sorting_desc {
            background-color: #444 !important; /* Lebih gelap di dark mode */
            color: #eee !important; /* Warna teks terang di dark mode */
            box-shadow: inset 0 0 0 9999px #444; /* Hack untuk dark mode */
        }
        /* Remove specific table-success header background for dark mode too */
        html[data-bs-theme="dark"] .table th,
        html[data-bs-theme="dark"] .table td {
            border-color: #343a40;
            color: var(--bs-table-text-color); /* Apply text color to table cells */
        }
        html[data-bs-theme="dark"] .table tbody tr:nth-of-type(odd) {
            background-color: var(--bs-light-green); /* Dark grey for striped */
        }
        html[data-bs-theme="dark"] .table tbody tr:hover {
            background-color: #3e444a; /* Slightly lighter dark grey on hover */
        }
        html[data-bs-theme="dark"] td small {
            color: var(--bs-text-muted-green); /* Muted color for small text in dark mode */
        }

        /* Dark mode for DataTables buttons and pagination */
        html[data-bs-theme="dark"] .dataTables_wrapper .dt-buttons .btn,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_filter input,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_length select,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_paginate .pagination .page-item .page-link {
            background-color: var(--bs-secondary-green) !important;
            color: var(--bs-body-color) !important; /* Changed to body-color for better contrast */
            border-color: var(--bs-border-green) !important;
        }
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_info,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_filter label,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_length label {
            color: var(--bs-text-muted-green) !important;
        }

        /* Adjust DataTables input/select for better visibility in dark mode */
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_filter input,
        html[data-bs-theme="dark"] .dataTables_wrapper .dataTables_length select {
            color: var(--bs-body-color) !important; /* Ensure text color is light */
            background-color: #3a3f44 !important; /* Slightly lighter than secondary-green for inputs */
        }
        /* Style untuk badge status */
        .status-badge-disetujui { background-color: #198754; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        .status-badge-proses { background-color: #ffc107; color: #343a40; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        .status-badge-ditolak { background-color: #dc3545; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
    </style>
</head>
<body>
<nav class="fixed-sidebar d-flex flex-column justify-content-between">
    <div>
    <div class="text-center pt-4 mb-3">
            <img src="../gambar/logokua.jpg" alt="Logo" class="img-fluid" style="width:80px; height:80px; object-fit:contain;">
            <h5 class="mt-2">ADMIN KUA</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link px-4 py-2" href="dashboard_admin.php"><i class="fa fa-dashboard me-2"></i> Dashboard</a></li>
            <li class="nav-item">
                <a class="nav-link px-4 py-2 dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" role="button" aria-expanded="true">
                    <i class="fa fa-folder-open me-2"></i> Pendaftaran
                </a>
                <div class="collapse show" id="pendaftaranMenu">
                    <ul class="nav flex-column ms-4">
                        <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="data_pasangan.php"><i class="fa fa-users me-2"></i> Data Pasangan</a></li>
                        <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="tua_wali_saksi.php"><i class="fa fa-users me-2"></i> Data Orang Tua & Wali</a></li>
                        <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="dokumen_nikah.php"><i class="fa fa-file-alt me-2"></i> Dokumen Pasangan</a></li>
                        <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="jadwal&lokasi.php"><i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi</a></li>
                    </ul>
                    
                </div>
            </li>
            <li class="nav-item"><a class="nav-link px-4 py-2" href="kalender.php"><i class="fa fa-calendar me-2"></i> Kalender</a></li>
            <li class="nav-item"><a class="nav-link active px-4 py-2" href="laporan.php"><i class="fa fa-file me-2"></i> Laporan / Arsip</a></li>
        </ul>
    </div>
    <div class="px-4 mb-3">
        <a class="nav-link fw-bold fs-5" href="logout_admin.php"><i class="fa fa-sign-out-alt me-2"></i> Logout</a>
    </div>
</nav>

<main class="position-relative">
    <button class="btn theme-toggle" onclick="toggleTheme()">
        <i class="fa fa-moon me-1"></i> Mode Gelap
    </button>

    <h3 class="mb-4">Laporan Arsipan Data Pendaftaran</h3>

    <div class="data-card">
        <h3>Tabel Data Pasangan</h3>
        <div class="table-responsive">
            <table id="tablePasangan" class="table table-bordered table-striped table-sm text-center" style="font-size: 12px;">
                <thead class="table-info"> <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Bin/Binti</th>
                        <th>NIK</th>
                        <th>Email</th>
                        <th>HP</th>
                        <th>Tempat, Tanggal Lahir</th>
                        <th>Umur</th>
                        <th>Status Perkawinan</th>
                        <th>Warga Negara / Negara Asal</th>
                        <th>Paspor</th>
                        <th>Agama</th>
                        <th>Pekerjaan</th>
                        <th>Pendidikan</th>
                        <th>Alamat</th>
                        <th>Mas Kawin</th>
                        <th>Tanggal Akad</th>
                        <th>Jam Akad</th>
                        <th>Tempat Akad</th>
                        <th>Alamat Akad</th>
                        </tr>
                </thead>
                <tbody>
                    <?php $result->data_seek(0); // Reset pointer for output ?>
                    <?php $no_pasangan = 1; while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no_pasangan++ ?></td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['nama_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['nama_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['bin_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['binti_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['nik_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['nik_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['email_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['email_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['hp_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['hp_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars(($row['tempat_lahir_suami'] ?? '') . ', ' . ($row['tgl_lahir_suami'] ?? '')) ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars(($row['tempat_lahir_istri'] ?? '') . ', ' . ($row['tgl_lahir_istri'] ?? '')) ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['umur_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['umur_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['status_perkawinan_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['status_perkawinan_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars(($row['warga_suami'] ?? '') . ' / ' . ($row['negara_suami'] ?? '')) ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars(($row['warga_istri'] ?? '') . ' / ' . ($row['negara_istri'] ?? '')) ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['paspor_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['paspor_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['agama_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['agama_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['pekerjaan_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['pekerjaan_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($row['pendidikan_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($row['pendidikan_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= nl2br(htmlspecialchars($row['alamat_suami'] ?? '')) ?><br>
                                <small><strong>Istri:</strong> <?= nl2br(htmlspecialchars($row['alamat_istri'] ?? '')) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['mas_kawin'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['tanggal_akad'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['jam_akad'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['tempat_nikah'] ?? '-') ?></td>
                            <td><?= nl2br(htmlspecialchars($row['alamat_akad'] ?? '-')) ?></td>
                            </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="data-card">
        <h3>Tabel Data Orang Tua</h3>
        <div class="table-responsive">
            <table id="tableOrangTua" class="table table-bordered table-striped table-sm text-center" style="font-size: 12px;">
                <thead class="table-info"> <tr>
                        <th>No</th>
                        <th>Calon Suami / Istri</th>
                        <th>Ayah Meninggal</th>
                        <th>Nama Ayah</th>
                        <th>NIK Ayah</th>
                        <th>Tempat, Tanggal Lahir Ayah</th> <th>Warga Negara / Negara Asal Ayah</th> <th>No Paspor Ayah</th>
                        <th>Agama Ayah</th>
                        <th>Pekerjaan Ayah</th>
                        <th>Alamat Ayah</th>
                        <th>Ibu Meninggal</th>
                        <th>Nama Ibu</th>
                        <th>NIK Ibu</th>
                        <th>Tempat, Tanggal Lahir Ibu</th> <th>Warga Negara / Negara Asal Ibu</th> <th>No Paspor Ibu</th>
                        <th>Agama Ibu</th>
                        <th>Pekerjaan Ibu</th>
                        <th>Alamat Ibu</th>
                        </tr>
                </thead>
                <tbody>
                    <?php $no_ortu=1; $resultOrangTua->data_seek(0); while($rowOrangTua = $resultOrangTua->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no_ortu++ ?></td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['nama_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['nama_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= ($rowOrangTua['ayah_meninggal_suami'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?><br>
                            <small><strong>Istri:</strong> <?= ($rowOrangTua['ayah_meninggal_istri'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['nama_ayah_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['nama_ayah_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['nik_ayah_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['nik_ayah_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars(($rowOrangTua['tempat_lahir_ayah_suami'] ?? '') . ', ' . ($rowOrangTua['tgl_lahir_ayah_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars(($rowOrangTua['tempat_lahir_ayah_istri'] ?? '') . ', ' . ($rowOrangTua['tgl_lahir_ayah_istri'] ?? '')) ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars(($rowOrangTua['warga_ayah_suami'] ?? '') . ' / ' . ($rowOrangTua['negara_ayah_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars(($rowOrangTua['warga_ayah_istri'] ?? '') . ' / ' . ($rowOrangTua['negara_ayah_istri'] ?? '')) ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['paspor_ayah_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['paspor_ayah_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['agama_ayah_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['agama_ayah_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['pekerjaan_ayah_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['pekerjaan_ayah_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= nl2br(htmlspecialchars($rowOrangTua['alamat_ayah_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= nl2br(htmlspecialchars($rowOrangTua['alamat_ayah_istri'] ?? '')) ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= ($rowOrangTua['ibu_meninggal_suami'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?><br>
                            <small><strong>Istri:</strong> <?= ($rowOrangTua['ibu_meninggal_istri'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['nama_ibu_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['nama_ibu_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['nik_ibu_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['nik_ibu_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars(($rowOrangTua['tempat_lahir_ibu_suami'] ?? '') . ', ' . ($rowOrangTua['tgl_lahir_ibu_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars(($rowOrangTua['tempat_lahir_ibu_istri'] ?? '') . ', ' . ($rowOrangTua['tgl_lahir_ibu_istri'] ?? '')) ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars(($rowOrangTua['warga_ibu_suami'] ?? '') . ' / ' . ($rowOrangTua['negara_ibu_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars(($rowOrangTua['warga_ibu_istri'] ?? '') . ' / ' . ($rowOrangTua['negara_ibu_istri'] ?? '')) ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['paspor_ibu_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['paspor_ibu_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['agama_ibu_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['agama_ibu_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($rowOrangTua['pekerjaan_ibu_suami'] ?? '') ?><br>
                            <small><strong>Istri:</strong> <?= htmlspecialchars($rowOrangTua['pekerjaan_ibu_istri'] ?? '') ?></small>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= nl2br(htmlspecialchars($rowOrangTua['alamat_ibu_suami'] ?? '')) ?><br>
                            <small><strong>Istri:</strong> <?= nl2br(htmlspecialchars($rowOrangTua['alamat_ibu_istri'] ?? '')) ?></small>
                        </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="data-card">
        <h3>Tabel Data Wali Nikah</h3>
        <div class="table-responsive">
            <table id="tableWali" class="table table-bordered table-striped table-sm text-center" style="font-size: 12px;">
                <thead class="table-info"> <tr>
                        <th>No</th>
                        <th>Nama Pasangan</th>
                        <th>Nama Wali</th>
                        <th>Jenis Kelamin</th>
                        <th>Nama Ayah Wali</th>
                        <th>NIK Wali</th>
                        <th>Umur</th>
                        <th>Tempat, Tanggal Lahir</th>
                        <th>Warga Negara / Negara Asal</th>
                        <th>No Paspor</th>
                        <th>HP</th>
                        <th>Agama</th>
                        <th>Pekerjaan</th>
                        <th>Hubungan</th>
                        <th>Status Wali</th>
                        <th>Alasan</th>
                        <th>Alamat</th>
                        </tr>
                </thead>
                <tbody>
                    <?php $no_wali = 1; $result_wali->data_seek(0); while($wali = $result_wali->fetch_assoc()): ?>
                    <?php if (!empty($wali['nama_wali'] ?? '') && ($wali['hubungan_wali'] ?? '') !== 'Saksi Suami' && ($wali['hubungan_wali'] ?? '') !== 'Saksi Istri' ): // Hanya tampilkan jika nama_wali tidak kosong dan bukan saksi ?>
                        <tr>
                            <td><?= $no_wali++ ?></td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($wali['nama_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($wali['nama_istri'] ?? '') ?></small>
                            </td>
                            <td><?= htmlspecialchars($wali['nama_wali']) ?></td>
                            <td><?= htmlspecialchars($wali['jenis_kelamin_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['ayah_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['nik_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['umur_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars(($wali['tempat_wali'] ?? '') .', '. ($wali['tanggal_wali'] ?? '')) ?></td>
                            <td><?= htmlspecialchars(($wali['warga_wali'] ?? '') .'/'. ($wali['negara_wali'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($wali['paspor_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['hp_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['agama_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['pekerjaan_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['hubungan_wali'] ?? '') ?></td>
                            <td><?= htmlspecialchars($wali['status_wali'] ?? '') ?></td>
                            <td><?= nl2br(htmlspecialchars($wali['alasan_wali'] ?? '')) ?></td>
                            <td><?= nl2br(htmlspecialchars($wali['alamat_wali'] ?? '')) ?></td>
                            </tr>
                    <?php endif; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="data-card">
        <h3>Tabel Data Saksi Nikah</h3>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm text-center" id="tableSaksi">
                <thead class="table-info">
                    <tr>
                        <th>No</th>
                        <th>Nama Pasangan</th>
                        <th>Nama Saksi</th>
                        <th>Jenis Kelamin</th>
                        <th>NIK</th>
                        <th>Tempat, Tanggal Lahir</th>
                        <th>Agama</th>
                        <th>Pekerjaan</th>
                        <th>Kewarganegaraan</th>
                        <th>Alamat</th>
                        </tr>
                </thead>
                <tbody>
                    <?php
                    // Karena $result_wali juga berisi data saksi, kita reset pointer lagi
                    $result_wali->data_seek(0);
                    $no_saksi = 1;
                    while($saksi = $result_wali->fetch_assoc()): // Menggunakan $saksi sebagai variabel untuk data saksi
                    ?>
                    <?php if (!empty($saksi['nama_saksi_suami']) || !empty($saksi['nama_saksi_istri'])): // Hanya tampilkan jika nama saksi tidak kosong ?>
                        <tr>
                            <td><?= $no_saksi++ ?></td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['nama_suami'] ?? '') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['nama_istri'] ?? '') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['nama_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['nama_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['jenis_kelamin_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['jenis_kelamin_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['nik_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['nik_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= (!empty($saksi['tempat_saksi_suami']) && !empty($saksi['tanggal_saksi_suami'])) ? htmlspecialchars($saksi['tempat_saksi_suami'] . ', ' . $saksi['tanggal_saksi_suami']) : '' ?><br>
                                <small><strong>Istri:</strong> <?= (!empty($saksi['tempat_saksi_istri']) && !empty($saksi['tanggal_saksi_istri'])) ? htmlspecialchars($saksi['tempat_saksi_istri'] . ', ' . $saksi['tanggal_saksi_istri']) : '' ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['agama_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['agama_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['pekerjaan_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['pekerjaan_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= htmlspecialchars($saksi['kewarganegaraan_saksi_suami'] ?? '-') ?><br>
                                <small><strong>Istri:</strong> <?= htmlspecialchars($saksi['kewarganegaraan_saksi_istri'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong>Suami:</strong> <?= nl2br(htmlspecialchars($saksi['alamat_saksi_suami'] ?? '-')) ?><br>
                                <small><strong>Istri:</strong> <?= nl2br(htmlspecialchars($saksi['alamat_saksi_istri'] ?? '-')) ?></small>
                            </td>
                            </tr>
                    <?php endif; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

<script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>
<script>
    $(document).ready(function() {
        // Fungsi untuk menginisialisasi DataTable dengan tombol ekspor
        function initializeDataTable(tableId) {
            $('#' + tableId).DataTable({
                scrollX: true, // Mengaktifkan scroll horizontal
                responsive: true,
                dom: '<"row"<"col-sm-6"B><"col-sm-6"f>>rtip', // Menampilkan tombol dan filter di atas setiap tabel
                buttons: [
                    'copy', 'excel', 'pdf', 'print'
                ],
                "language": {
                    "search": "Search:",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
                    "infoFiltered": "(disaring dari _MAX_ total entri)",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Berikutnya",
                        "previous": "Sebelumnya"
                    },
                    "buttons": {
                        "copyTitle": "Salin ke Clipboard",
                        "copySuccess": {
                            _: '%d baris berhasil disalin',
                            1: '1 baris berhasil disalin'
                        }
                    }
                },
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true
            });
        }

        // Inisialisasi DataTables untuk setiap tabel laporan
        initializeDataTable('tablePasangan');
        initializeDataTable('tableOrangTua');
        initializeDataTable('tableWali');
        initializeDataTable('tableSaksi');

        // Logic untuk toggle tema
        const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        updateThemeToggleButton(storedTheme);

        document.querySelector('.theme-toggle').addEventListener('click', toggleTheme);

        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeToggleButton(newTheme);

            // Re-draw DataTables to apply new theme styles (important for proper rendering)
            $.fn.dataTable.tables(true).forEach(function(table) {
                $(table).DataTable().destroy(); // Destroy existing DataTable instance
                initializeDataTable($(table).attr('id')); // Re-initialize with new theme
            });
        }

        function updateThemeToggleButton(theme) {
            const toggleButton = document.querySelector('.theme-toggle');
            if (toggleButton) {
                toggleButton.innerHTML =
                    theme === 'light' ? '<i class="fa fa-moon me-1"></i> Mode Gelap' : '<i class="fa fa-sun me-1"></i> Mode Terang';
            }
        }
    });
</script>
</body>
</html>