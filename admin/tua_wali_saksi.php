<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// ✅ Filter hanya pendaftar yang disetujui, dan ambil tanggal/jam akad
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
        cs.tgl_lahir_ibu AS tgl_lahir_ibu_suami,
        cs.warga_ibu AS warga_ibu_suami,
        cs.negara_ibu AS negara_ibu_suami,
        cs.paspor_ibu AS paspor_ibu_suami,
        cs.agama_ibu AS agama_ibu_suami,
        cs.pekerjaan_ibu AS pekerjaan_ibu_suami,
        cs.alamat_ibu AS alamat_ibu_suami,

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
        ci.pekerjaan_ayah AS pekerjaan_ayah_istri,
        ci.alamat_ayah AS alamat_ayah_istri,
        ci.ibu_meninggal AS ibu_meninggal_istri,
        ci.nama_ibu AS nama_ibu_istri,
        ci.nik_ibu AS nik_ibu_istri,
        ci.tempat_lahir_ibu AS tempat_lahir_ibu_istri,
        ci.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
        ci.warga_ibu AS warga_ibu_istri,
        ci.negara_ibu AS negara_ibu_istri,
        ci.paspor_ibu AS paspor_ibu_istri,
        ci.agama_ibu AS agama_ibu_istri,
        ci.pekerjaan_ibu AS pekerjaan_ibu_istri,
        ci.alamat_ibu AS alamat_ibu_istri,
        jn.status AS status_persetujuan_akad, -- Mengganti nama alias untuk menghindari kebingungan
        jn.tanggal_akad, -- Menambahkan tanggal akad
        jn.jam_akad -- Menambahkan jam akad
    FROM calon_suami cs
    JOIN calon_istri ci ON cs.user_id = ci.user_id
    JOIN jadwal_nikah jn ON cs.user_id = jn.user_id
    WHERE jn.status = 'Disetujui'
";
$resultOrangTua = $koneksi->query($sqlOrangTua);

// ✅ Filter juga untuk data wali dan saksi, dan ambil tanggal/jam akad
$sqlWali = "
    SELECT
        ws.*,
        cs.nama_suami,
        ci.nama_istri,
        jn.status AS status_persetujuan_akad, -- Mengganti nama alias
        jn.tanggal_akad, -- Menambahkan tanggal akad
        jn.jam_akad -- Menambahkan jam akad
    FROM wali_saksi ws
    LEFT JOIN calon_suami cs ON ws.user_id = cs.user_id
    LEFT JOIN calon_istri ci ON ws.user_id = ci.user_id
    JOIN jadwal_nikah jn ON ws.user_id = jn.user_id
    WHERE jn.status = 'Disetujui'
";
$resultWali = $koneksi->query($sqlWali);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Data Pasangan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .fixed-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background-color: #14532d;
            color: white;
            z-index: 1000;
            overflow-y: auto;
        }
        .fixed-sidebar .nav-link {
            color: white;
            text-decoration: none;
        }
        .fixed-sidebar .nav-link:hover,
        .fixed-sidebar .nav-link.active {
            background-color: #1e3a2f;
        }
        main {
            margin-left: 220px;
            padding: 3rem;
        }
        td small {
            display: block;
            color: #6c757d;
        }
        .theme-toggle {
            position: absolute;
            top: 14px;
            right: 20px;
        }
        .wide-colum {
            width: 150px; /* Gunakan unit yang sesuai */
        }
        /* Style untuk badge status */
        .status-badge-sudah-akad { background-color: #198754; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        .status-badge-belum-akad { background-color: #ffc107; color: #343a40; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        /* Menyesuaikan lebar kolom Status Akad */
        #tableOrangTua th:nth-child(2), #tableOrangTua td:nth-child(2),
        #tableWali th:nth-child(2), #tableWali td:nth-child(2),
        #tableSaksi th:nth-child(2), #tableSaksi td:nth-child(2) {
            min-width: 120px; /* Lebar minimum untuk kolom status */
        }

        /* --- Gaya untuk Mode TERANG (tetap sama) --- */
        html[data-bs-theme="light"] #tableOrangTua thead th,
        html[data-bs-theme="light"] #tableWali thead th,
        html[data-bs-theme="light"] #tableSaksi thead th {
            background-color: #ffffff !important; /* Header putih */
            color: #212529 !important; /* Teks gelap */
        }

        html[data-bs-theme="light"] #tableOrangTua tbody tr,
        html[data-bs-theme="light"] #tableOrangTua tbody tr.odd,
        html[data-bs-theme="light"] #tableOrangTua tbody tr.even,
        html[data-bs-theme="light"] #tableWali tbody tr,
        html[data-bs-theme="light"] #tableWali tbody tr.odd,
        html[data-bs-theme="light"] #tableWali tbody tr.even,
        html[data-bs-theme="light"] #tableSaksi tbody tr,
        html[data-bs-theme="light"] #tableSaksi tbody tr.odd,
        html[data-bs-theme="light"] #tableSaksi tbody tr.even {
            background-color: #f0f0f0 !important; /* Baris data abu-abu terang */
        }

        html[data-bs-theme="light"] #tableOrangTua tbody tr:hover,
        html[data-bs-theme="light"] #tableWali tbody tr:hover,
        html[data-bs-theme="light"] #tableSaksi tbody tr:hover {
            background-color: #e0e0e0 !important; /* Hover abu-abu sedikit gelap */
        }

        html[data-bs-theme="light"] #tableOrangTua tbody td,
        html[data-bs-theme="light"] #tableWali tbody td,
        html[data-bs-theme="light"] #tableSaksi tbody td {
            background-color: inherit !important; /* TD mewarisi dari TR */
        }


        /* --- Gaya untuk Mode GELAP (DISESUAIKAN) --- */
        html[data-bs-theme="dark"] #tableOrangTua thead th,
        html[data-bs-theme="dark"] #tableWali thead th,
        html[data-bs-theme="dark"] #tableSaksi thead th {
            background-color: #212529 !important; /* Header abu-abu sangat gelap (sesuai gambar) */
            color: #f8f9fa !important; /* Teks putih terang */
            border-bottom: 1px solid #495057 !important; /* Border bawah header */
        }

        html[data-bs-theme="dark"] #tableOrangTua tbody tr,
        html[data-bs-theme="dark"] #tableOrangTua tbody tr.odd,
        html[data-bs-theme="dark"] #tableOrangTua tbody tr.even,
        html[data-bs-theme="dark"] #tableWali tbody tr,
        html[data-bs-theme="dark"] #tableWali tbody tr.odd,
        html[data-bs-theme="dark"] #tableWali tbody tr.even,
        html[data-bs-theme="dark"] #tableSaksi tbody tr,
        html[data-bs-theme="dark"] #tableSaksi tbody tr.odd,
        html[data-bs-theme="dark"] #tableSaksi tbody tr.even {
            background-color: #2b3035 !important; /* Baris data abu-abu gelap (sedikit lebih terang dari header) */
            color: #f8f9fa !important; /* Teks putih terang */
            border-top: 1px solid #495057 !important; /* Border atas baris data untuk pemisah */
        }

        html[data-bs-theme="dark"] #tableOrangTua tbody tr:hover,
        html[data-bs-theme="dark"] #tableWali tbody tr:hover,
        html[data-bs-theme="dark"] #tableSaksi tbody tr:hover {
            background-color: #343a40 !important; /* Hover abu-abu yang lebih gelap lagi */
        }

        html[data-bs-theme="dark"] #tableOrangTua tbody td,
        html[data-bs-theme="dark"] #tableWali tbody td,
        html[data-bs-theme="dark"] #tableSaksi tbody td {
            background-color: inherit !important; /* TD mewarisi dari TR */
            color: inherit !important; /* TD mewarisi warna teks dari TR */
            border-color: #495057 !important; /* Border sel untuk pemisah kolom */
        }


        /* Gaya untuk conditional styling (status akad) - pastikan ini berlaku untuk kedua mode */
        /* Anda bisa membuat versi dark mode-nya jika warna ini tidak cocok di mode gelap */
        .row-sudah-akad {
            background-color: #d4edda !important; /* Hijau muda */
        }
        .row-belum-akad {
            background-color: #fff3cd !important; /* Kuning muda */
        }

        /* Pastikan warna hover tidak menimpa warna conditional */
        .row-sudah-akad:hover {
            background-color: #c3e6cb !important; /* Hijau yang sedikit lebih gelap saat hover */
        }
        .row-belum-akad:hover {
            background-color: #ffeeba !important; /* Kuning yang sedikit lebih gelap saat hover */
        }

        /* Untuk conditional styling di mode gelap, Anda mungkin ingin warna yang berbeda */
        html[data-bs-theme="dark"] .row-sudah-akad {
            background-color: #1f5f3e !important; /* Hijau gelap untuk mode gelap */
            color: white !important;
        }
        html[data-bs-theme="dark"] .row-belum-akad {
            background-color: #7d6b0a !important; /* Kuning gelap untuk mode gelap */
            color: white !important;
        }
        html[data-bs-theme="dark"] .row-sudah-akad:hover {
            background-color: #2a7e54 !important;
        }
        html[data-bs-theme="dark"] .row-belum-akad:hover {
            background-color: #9c8a1e !important;
        }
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
            <li class="nav-item">
                <a class="nav-link px-4 py-2" href="dashboard_admin.php">
                    <i class="fa fa-dashboard me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link px-4 py-2 dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" role="button" aria-expanded="true">
                    <i class="fa fa-folder-open me-2"></i> Pendaftaran
                </a>
                <div class="collapse show" id="pendaftaranMenu">
                    <ul class="nav flex-column ms-4">
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 my-1" href="data_pasangan.php">
                                <i class="fa fa-users me-2"></i> Data Pasangan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active rounded px-3 py-2 my-1" href="tua_wali_saksi.php">
                                <i class="fa fa-users me-2"></i> Data Orang Tua & Wali & saksi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 my-1" href="dokumen_nikah.php">
                                <i class="fa fa-file-alt me-2"></i> Dokumen Pasangan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 my-1" href="jadwal&lokasi.php">
                                <i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link px-4 py-2" href="kalender.php">
                    <i class="fa fa-calendar me-2"></i> Kalender
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link px-4 py-2" href="laporan.php">
                    <i class="fa fa-file me-2"></i> Laporan / Arsip
                </a>
            </li>
        </ul>
    </div>
    <div class="px-4 mb-3">
        <a class="nav-link fw-bold fs-5" href="logout_admin.php">
            <i class="fa fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
</nav>

<main class="position-relative">
    <button class="btn btn-outline-secondary theme-toggle" onclick="toggleTheme()">
        <i class="fa fa-moon me-1"></i> Mode Gelap
    </button>

    <h3 class="mb-4">Data Orang Tua & Wali Nikah & Saksi Nikah</h3>

    <div class="container-fluid my-5">

        <h2 class="mb-4">Data Orang Tua</h2>
        <div class="table-responsive mb-5">
            <table class="table table-bordered" id="tableOrangTua">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Status Akad</th>
                        <th>Calon Suami / Istri</th>
                        <th>Ayah Meninggal</th>
                        <th>Nama Ayah</th>
                        <th>NIK Ayah</th>
                        <th>Tempat Lahir Ayah</th>
                        <th>Tanggal Lahir Ayah</th>
                        <th>Warga Negara Ayah</th>
                        <th>Negara Asal Ayah</th>
                        <th>No Paspor Ayah</th>
                        <th>Agama Ayah</th>
                        <th>Pekerjaan Ayah</th>
                        <th>Alamat Ayah</th>
                        <th>Ibu Meninggal</th>
                        <th>Nama Ibu</th>
                        <th>NIK Ibu</th>
                        <th>Tempat Lahir Ibu</th>
                        <th>Tanggal Lahir Ibu</th>
                        <th>Warga Negara Ibu</th>
                        <th>Negara Asal Ibu</th>
                        <th>No Paspor Ibu</th>
                        <th>Agama Ibu</th>
                        <th>Pekerjaan Ibu</th>
                        <th>Alamat Ibu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    while ($row = $resultOrangTua->fetch_assoc()):
                        // Gabungkan tanggal dan jam akad untuk perbandingan
                        $jadwal_datetime_str = $row['tanggal_akad'] . ' ' . $row['jam_akad'];
                        $jadwal_datetime = DateTime::createFromFormat('Y-m-d H:i:s', $jadwal_datetime_str);
                        $current_datetime = new DateTime();

                        $status_akad_display = 'Belum Terdaftar';
                        $badge_class = 'status-badge-belum-akad'; // Default untuk belum terdaftar atau belum disetujui

                        if ($row['status_persetujuan_akad'] === 'Disetujui' && $jadwal_datetime instanceof DateTime) {
                            if ($current_datetime >= $jadwal_datetime) {
                                $status_akad_display = 'Sudah Akad';
                                $badge_class = 'status-badge-sudah-akad';
                            } else {
                                $status_akad_display = 'Belum Akad';
                                $badge_class = 'status-badge-belum-akad';
                            }
                        } else {
                            // Jika status persetujuan bukan 'Disetujui', mungkin 'Proses' atau 'Ditolak'
                            // Ini akan mengikuti logika yang ada sebelumnya jika diperlukan,
                            // atau kita bisa membiarkannya sebagai 'Belum Akad' jika jadwal_nikah tidak disetujui
                            $status_akad_display = 'Belum Akad'; // Atau 'Menunggu Persetujuan'
                            $badge_class = 'status-badge-belum-akad';
                        }
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <span class="<?= $badge_class ?>"><?= $status_akad_display ?></span>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['nama_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['nama_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= ($row['ayah_meninggal_suami'] ?? '') ? 'Ya' : 'Tidak' ?><br>
                            <strong>Istri:</strong> <?= ($row['ayah_meninggal_istri'] ?? '') ? 'Ya' : 'Tidak' ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['nama_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['nama_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['nik_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['nik_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['tempat_lahir_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['tempat_lahir_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['tgl_lahir_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['tgl_lahir_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['warga_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['warga_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['negara_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['negara_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['paspor_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['paspor_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['agama_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['agama_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['pekerjaan_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['pekerjaan_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['alamat_ayah_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['alamat_ayah_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= ($row['ibu_meninggal_suami'] ?? '') ? 'Ya' : 'Tidak' ?><br>
                            <strong>Istri:</strong> <?= ($row['ibu_meninggal_istri'] ?? '') ? 'Ya' : 'Tidak' ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['nama_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['nama_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['nik_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['nik_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['tempat_lahir_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['tempat_lahir_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['tgl_lahir_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['tgl_lahir_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['warga_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['warga_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['negara_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['negara_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['paspor_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['paspor_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['agama_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['agama_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['pekerjaan_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['pekerjaan_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($row['alamat_ibu_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($row['alamat_ibu_istri'] ?? '') ?>
                        </td>
                        <td>
                            <a href="edit_ortu_walsak.php?type=ortu&id=<?= htmlspecialchars($row['user_id'] ?? '') ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                            <a href="hapus_ortu_walsak.php?type=ortu&id=<?= htmlspecialchars($row['user_id'] ?? '') ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus data orang tua ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 class="mb-4">Data Wali Calon Istri</h2>
        <div class="table-responsive mb-5">
            <table class="table table-bordered" id="tableWali">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Status Akad</th>
                        <th>Nama Pasangan</th>
                        <th>Nama Wali</th>
                        <th>Nama Ayah Wali</th>
                        <th>NIK</th>
                        <th>Umur</th>
                        <th>TTL</th>
                        <th>Warga/Negara</th>
                        <th>Paspor</th>
                        <th>HP</th>
                        <th>Agama</th>
                        <th>Pekerjaan</th>
                        <th>Hubungan</th>
                        <th>Status</th>
                        <th>Alasan</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $resultWali->data_seek(0);
                    $no = 1;
                    while ($wali = $resultWali->fetch_assoc()):
                        if (!empty($wali['nama_wali'] ?? '')): // Hanya tampilkan jika ada data wali

                            // Gabungkan tanggal dan jam akad untuk perbandingan
                            $jadwal_datetime_str = $wali['tanggal_akad'] . ' ' . $wali['jam_akad'];
                            $jadwal_datetime = DateTime::createFromFormat('Y-m-d H:i:s', $jadwal_datetime_str);
                            $current_datetime = new DateTime();

                            $status_akad_display = 'Belum Terdaftar';
                            $badge_class = 'status-badge-belum-akad'; // Default untuk belum terdaftar atau belum disetujui

                            if ($wali['status_persetujuan_akad'] === 'Disetujui' && $jadwal_datetime instanceof DateTime) {
                                if ($current_datetime >= $jadwal_datetime) {
                                    $status_akad_display = 'Sudah Akad';
                                    $badge_class = 'status-badge-sudah-akad';
                                } else {
                                    $status_akad_display = 'Belum Akad';
                                    $badge_class = 'status-badge-belum-akad';
                                }
                            } else {
                                $status_akad_display = 'Belum Akad'; // Atau 'Menunggu Persetujuan'
                                $badge_class = 'status-badge-belum-akad';
                            }
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <span class="<?= $badge_class ?>"><?= $status_akad_display ?></span>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($wali['nama_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($wali['nama_istri'] ?? '') ?>
                        </td>
                        <td><?= htmlspecialchars($wali['nama_wali'] ?? '') ?></td>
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
                        <td><?= htmlspecialchars($wali['alasan_wali'] ?? '') ?></td>
                        <td><?= htmlspecialchars($wali['alamat_wali'] ?? '') ?></td>
                        <td>
                            <a href="edit_ortu_walsak.php?type=wali&id=<?= htmlspecialchars($wali['id'] ?? '') ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                            <a href="hapus_ortu_walsak.php?type=wali&id=<?= htmlspecialchars($wali['id'] ?? '') ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus data wali ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 class="mb-4">Data Saksi Calon Istri & Suami</h2>
        <div class="table-responsive mb-5">
            <table class="table table-bordered" id="tableSaksi">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Status Akad</th>
                        <th>Nama Pasangan</th>
                        <th>Nama Saksi</th>
                        <th>NIK</th>
                        <th>TTL</th>
                        <th>Agama</th>
                        <th class="wide-colum">Pekerjaan</th>
                        <th>Kewarganegaraan</th>
                        <th class="wide-colum">Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $resultWali->data_seek(0);
                    $no = 1;
                    while ($saksi = $resultWali->fetch_assoc()):
                        // Memastikan variabel ada sebelum digunakan untuk menghindari peringatan
                        $nama_saksi_suami = $saksi['nama_saksi_suami'] ?? '';
                        $nama_saksi_istri = $saksi['nama_saksi_istri'] ?? '';
                        $nik_saksi_suami = $saksi['nik_saksi_suami'] ?? '';
                        $nik_saksi_istri = $saksi['nik_saksi_istri'] ?? '';
                        $tempat_saksi_suami = $saksi['tempat_saksi_suami'] ?? '';
                        $tanggal_saksi_suami = $saksi['tanggal_saksi_suami'] ?? '';
                        $tempat_saksi_istri = $saksi['tempat_saksi_istri'] ?? '';
                        $tanggal_saksi_istri = $saksi['tanggal_saksi_istri'] ?? '';
                        $agama_saksi_suami = $saksi['agama_saksi_suami'] ?? '';
                        $agama_saksi_istri = $saksi['agama_saksi_istri'] ?? '';
                        $pekerjaan_saksi_suami = $saksi['pekerjaan_saksi_suami'] ?? '';
                        $pekerjaan_saksi_istri = $saksi['pekerjaan_saksi_istri'] ?? '';
                        $kewarganegaraan_saksi_suami = $saksi['kewarganegaraan_saksi_suami'] ?? '';
                        $kewarganegaraan_saksi_istri = $saksi['kewarganegaraan_saksi_istri'] ?? '';
                        $alamat_saksi_suami = $saksi['alamat_saksi_suami'] ?? '';
                        $alamat_saksi_istri = $saksi['alamat_saksi_istri'] ?? '';

                        // Tampilkan baris hanya jika setidaknya ada nama saksi suami atau istri
                        if (!empty($nama_saksi_suami) || !empty($nama_saksi_istri)):

                            // Gabungkan tanggal dan jam akad untuk perbandingan
                            $jadwal_datetime_str = $saksi['tanggal_akad'] . ' ' . $saksi['jam_akad'];
                            $jadwal_datetime = DateTime::createFromFormat('Y-m-d H:i:s', $jadwal_datetime_str);
                            $current_datetime = new DateTime();

                            $status_akad_display = 'Belum Terdaftar';
                            $badge_class = 'status-badge-belum-akad'; // Default untuk belum terdaftar atau belum disetujui

                            if ($saksi['status_persetujuan_akad'] === 'Disetujui' && $jadwal_datetime instanceof DateTime) {
                                if ($current_datetime >= $jadwal_datetime) {
                                    $status_akad_display = 'Sudah Akad';
                                    $badge_class = 'status-badge-sudah-akad';
                                } else {
                                    $status_akad_display = 'Belum Akad';
                                    $badge_class = 'status-badge-belum-akad';
                                }
                            } else {
                                $status_akad_display = 'Belum Akad'; // Atau 'Menunggu Persetujuan'
                                $badge_class = 'status-badge-belum-akad';
                            }
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <span class="<?= $badge_class ?>"><?= $status_akad_display ?></span>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($saksi['nama_suami'] ?? '') ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($saksi['nama_istri'] ?? '') ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($nama_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($nama_saksi_istri) ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($nik_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($nik_saksi_istri) ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= (!empty($tempat_saksi_suami) && !empty($tanggal_saksi_suami)) ? htmlspecialchars($tempat_saksi_suami . ', ' . $tanggal_saksi_suami) : '' ?><br>
                            <strong>Istri:</strong> <?= (!empty($tempat_saksi_istri) && !empty($tanggal_saksi_istri)) ? htmlspecialchars($tempat_saksi_istri . ', ' . $tanggal_saksi_istri) : '' ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($agama_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($agama_saksi_istri) ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($pekerjaan_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($pekerjaan_saksi_istri) ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($kewarganegaraan_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($kewarganegaraan_saksi_istri) ?>
                        </td>
                        <td>
                            <strong>Suami:</strong> <?= htmlspecialchars($alamat_saksi_suami) ?><br>
                            <strong>Istri:</strong> <?= htmlspecialchars($alamat_saksi_istri) ?>
                        </td>
                        <td>
                            <a href="edit_ortu_walsak.php?type=saksi&id=<?= htmlspecialchars($saksi['id'] ?? '') ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                            <a href="hapus_ortu_walsak.php?type=saksi&id=<?= htmlspecialchars($saksi['id'] ?? '') ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus data saksi ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script>
    $(document).ready(function () {
        ['#tableOrangTua', '#tableWali', '#tableSaksi'].forEach(function(selector) {
            $(selector).DataTable({
                scrollX: true,
                responsive: true,
                dom: '<"d-flex justify-content-between align-items-center mb-3"Bf><"row"<"col-sm-12"tr>><"d-flex justify-content-between mt-2"lip>',
                buttons: [
                    { extend: 'excel', className: 'btn btn-success me-2' },
                    { extend: 'pdf', className: 'btn btn-danger me-2' },
                    { extend: 'print', className: 'btn btn-secondary me-2' }
                ],
                language: {
                    search: "Search:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Tidak ada data",
                    infoFiltered: "(difilter dari total _MAX_ data)",
                    zeroRecords: "Tidak ditemukan",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "›",
                        previous: "‹"
                    }
                }
            });
        });
    });

    function toggleTheme() {
        const html = document.documentElement;
        const newTheme = html.getAttribute('data-bs-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-bs-theme', newTheme);
        document.querySelector('.theme-toggle').innerHTML =
            newTheme === 'light'
                ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                : '<i class="fa fa-sun me-1"></i> Mode Terang';
    }
</script>
</body>
</html>