<?php
// Pastikan ini dimulai di setiap halaman yang menggunakan session
session_start();
// Pastikan path ke koneksi.php benar relatif dari lokasi file ini
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$sql = "
SELECT
    cs.user_id,
    cs.nama_suami, cs.bin_suami, cs.nik_suami, cs.email_suami, cs.hp_suami,
    cs.tempat_lahir_suami, cs.tgl_lahir_suami, cs.umur_suami, cs.status_suami AS status_perkawinan_suami, cs.warga_suami,
    cs.negara_suami, cs.paspor_suami, cs.agama_suami, cs.pekerjaan_suami, cs.pendidikan_suami,
    cs.alamat_suami,
    -- Kolom Ayah Suami (akan dihapus dari tampilan, tapi tetap di-select jika suatu saat dibutuhkan di detail)
    cs.ayah_meninggal AS ayah_meninggal_suami, cs.nama_ayah AS nama_ayah_suami, cs.nik_ayah AS nik_ayah_suami, cs.tempat_lahir_ayah AS tempat_lahir_ayah_suami, cs.tgl_lahir_ayah AS tgl_lahir_ayah_suami,
    cs.warga_ayah AS warga_ayah_suami, cs.negara_ayah AS negara_ayah_suami, cs.paspor_ayah AS paspor_ayah_suami, cs.agama_ayah AS agama_ayah_suami, cs.pekerjaan_ayah AS pekerjaan_ayah_suami, cs.alamat_ayah AS alamat_ayah_suami,
    -- Kolom Ibu Suami (akan dihapus dari tampilan, tapi tetap di-select jika suatu saat dibutuhkan di detail)
    cs.ibu_meninggal AS ibu_meninggal_suami, cs.nama_ibu AS nama_ibu_suami, cs.nik_ibu AS nik_ibu_suami, cs.tempat_lahir_ibu AS tempat_lahir_ibu_suami, cs.tgl_lahir_ibu AS tgl_lahir_ibu_suami,
    cs.warga_ibu AS warga_ibu_suami, cs.negara_ibu AS negara_ibu_suami, cs.paspor_ibu AS paspor_ibu_suami, cs.agama_ibu AS agama_ibu_suami, cs.pekerjaan_ibu AS pekerjaan_ibu_suami, cs.alamat_ibu AS alamat_ibu_ibu,

    ci.nama_istri, ci.binti_istri, ci.nik_istri, ci.email_istri, ci.hp_istri,
    ci.tempat_lahir_istri, ci.tgl_lahir_istri, ci.umur_istri, ci.status_istri AS status_perkawinan_istri, ci.warga_istri,
    ci.negara_istri, ci.paspor_istri, ci.agama_istri, ci.pekerjaan_istri, ci.pendidikan_istri,
    ci.alamat_istri,
    -- Kolom Ayah Istri (akan dihapus dari tampilan, tapi tetap di-select jika suatu saat dibutuhkan di detail)
    ci.ayah_meninggal AS ayah_meninggal_istri, ci.nama_ayah AS nama_ayah_istri, ci.nik_ayah AS nik_ayah_istri, ci.tempat_lahir_ayah AS tempat_lahir_ayah_istri, ci.tgl_lahir_ayah AS tgl_lahir_ayah_istri,
    ci.warga_ayah AS warga_ayah_istri, ci.negara_ayah AS negara_ayah_istri, ci.paspor_ayah AS paspor_ayah_istri, ci.agama_ayah AS agama_ayah_istri, ci.pekerjaan_ayah AS pekerjaan_ayah_istri, ci.alamat_ayah AS alamat_ayah_istri,
    -- Kolom Ibu Istri (akan dihapus dari tampilan, tapi tetap di-select jika suatu saat dibutuhkan di detail)
    ci.ibu_meninggal AS ibu_meninggal_istri, ci.nama_ibu AS nama_ibu_istri, ci.nik_ibu AS nik_ibu_istri, ci.tempat_lahir_ibu AS tempat_lahir_ibu_istri, ci.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
    ci.warga_ibu AS warga_ibu_istri, ci.negara_ibu AS negara_ibu_istri, ci.paspor_ibu AS paspor_ibu_istri, ci.agama_ibu AS agama_ibu_istri, ci.pekerjaan_ibu AS pekerjaan_ibu_istri, ci.alamat_ibu AS alamat_ibu_istri,

    u.email AS email_user,
    -- ✅ Tambahkan kolom tanggal_akad dan jam_akad dari jadwal_nikah
    jn.tanggal_akad,
    jn.jam_akad
FROM calon_suami cs
LEFT JOIN calon_istri ci ON cs.user_id = ci.user_id
LEFT JOIN users u ON cs.user_id = u.id
LEFT JOIN jadwal_nikah jn ON cs.user_id = jn.user_id
WHERE jn.status = 'Disetujui' -- Tetap filter yang sudah disetujui, lalu tentukan status akad di PHP
ORDER BY cs.id DESC;
";

$result = $koneksi->query($sql);

if (!$result) {
    die("Query data pasangan gagal: " . $koneksi->error);
}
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
        /* ✅ Style baru untuk badge status akad */
        .status-badge { font-size: 0.8em; padding: 0.3em 0.6em; border-radius: 5px; }
        .status-badge-sudah-akad { background-color: #198754; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        .status-badge-belum-akad { background-color: #0d6efd; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        /* Style untuk badge status lama (disetujui), bisa dihapus jika tidak digunakan lagi */
        .status-badge-disetujui { background-color: #198754; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        
        /* Gaya untuk menggabungkan dua baris dalam satu kolom */
        .pasangan-info {
            display: flex;
            flex-direction: column;
            gap: 5px; /* Spasi antar info suami dan istri */
        }
        .pasangan-info > div {
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }
        .pasangan-info > div:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }
        /* Styling untuk teks dalam sel */
        .pasangan-info p {
            margin-bottom: 2px; /* Lebih kecil antar baris info */
            font-size: 0.85em; /* Ukuran font lebih kecil */
        }
        .pasangan-info strong {
            display: inline-block; /* Agar label "Suami" dan "Istri" tetap di baris yang sama dengan isi */
            min-width: 50px; /* Lebar minimum untuk label agar rapi */
        }
        .pasangan-info .label {
            font-weight: bold;
            color: #555;
            min-width: 80px; /* Minimal lebar untuk label seperti "Email", "NIK" */
            display: inline-block;
        }

        /* CSS tambahan untuk melebarkan kolom status akad */
        #tablePasangan th:nth-child(2),
        #tablePasangan td:nth-child(2) {
            min-width: 120px; /* Sesuaikan nilai ini sesuai kebutuhan, misalnya 120px, 150px, dll. */
            width: 120px; /* Juga set width agar konsisten */
            white-space: nowrap; /* Mencegah teks melompat ke baris baru jika sangat panjang */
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
                                <a class="nav-link active rounded px-3 py-2 my-1" href="data_pasangan.php">
                                    <i class="fa fa-users me-2"></i> Data Pasangan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link px-3 py-2 my-1" href="tua_wali_saksi.php">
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
        <h3 class="mb-4">Data Pasangan yang Telah Disetujui (Akad)</h3>

        <div class="card">
            <div class="card-body table-responsive">
                <table id="tablePasangan" class="table table-bordered table-striped w-100">
                    <thead class="text-center">
                        <tr>
                            <th>No</th>
                            <th>Status Akad</th> <th>Nama Pasangan</th>
                            <th>Bin/Binti</th>
                            <th>NIK</th>
                            <th>Email</th>
                            <th>HP</th>
                            <th>Tempat Lahir</th>
                            <th>Tanggal Lahir</th>
                            <th>Umur</th>
                            <th>Status Perkawinan</th>
                            <th>Warga Negara</th>
                            <th>Negara Asal</th>
                            <th>Paspor</th>
                            <th>Agama</th>
                            <th>Pekerjaan</th>
                            <th>Pendidikan</th>
                            <th>Alamat</th>
                            <th>Email User</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        date_default_timezone_set('Asia/Jayapura'); // Set zona waktu ke WIT
                        while($row = $result->fetch_assoc()) {
                            // Logika untuk menentukan Status Akad
                            $status_akad_display = 'Belum Ada Jadwal'; // Default jika tanggal akad tidak ada
                            $badge_class = 'status-badge-proses'; // Default badge, bisa disesuaikan

                            $tanggal_akad_str = $row['tanggal_akad'] ?? null;
                            $jam_akad_str = $row['jam_akad'] ?? '00:00:00';

                            if ($tanggal_akad_str) {
                                try {
                                    $akad_datetime_str = $tanggal_akad_str . ' ' . $jam_akad_str;
                                    $current_datetime = new DateTime('now'); // Sudah diatur ke WIT di atas
                                    $akad_datetime = new DateTime($akad_datetime_str); // Akan menggunakan zona waktu default yang sudah diset

                                    if ($akad_datetime < $current_datetime) {
                                        $status_akad_display = 'Sudah Akad';
                                        $badge_class = 'status-badge-sudah-akad';
                                    } else {
                                        $status_akad_display = 'Belum Akad';
                                        $badge_class = 'status-badge-belum-akad';
                                    }
                                } catch (Exception $e) {
                                    // Handle error jika format tanggal/jam salah
                                    error_log("Error parsing date/time for user_id " . ($row['user_id'] ?? 'N/A') . ": " . $e->getMessage());
                                    $status_akad_display = 'Error Tanggal/Jam';
                                    $badge_class = 'status-missing'; // Anda bisa menambahkan CSS untuk ini jika perlu
                                }
                            }
                        ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <span class="status-badge <?= htmlspecialchars($badge_class) ?>"><?= htmlspecialchars($status_akad_display) ?></span>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['nama_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['nama_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['bin_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['binti_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['nik_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['nik_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['email_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['email_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['hp_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['hp_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['tempat_lahir_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['tempat_lahir_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['tgl_lahir_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['tgl_lahir_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['umur_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['umur_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['status_perkawinan_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['status_perkawinan_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['warga_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['warga_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['negara_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['negara_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['paspor_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['paspor_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['agama_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['agama_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['pekerjaan_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['pekerjaan_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= htmlspecialchars($row['pendidikan_suami'] ?? '-') ?></div>
                                            <div><strong>Istri:</strong> <?= htmlspecialchars($row['pendidikan_istri'] ?? '-') ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pasangan-info">
                                            <div><strong>Suami:</strong> <?= nl2br(htmlspecialchars($row['alamat_suami'] ?? '-')) ?></div>
                                            <div><strong>Istri:</strong> <?= nl2br(htmlspecialchars($row['alamat_istri'] ?? '-')) ?></div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['email_user'] ?? '-') ?></td>
                                    <td>
                                        <a href="edit_pasangan.php?id=<?= htmlspecialchars($row['user_id']) ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a href="hapus_pasangan.php?id=<?= htmlspecialchars($row['user_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">Hapus</a>
                                    </td>
                                </tr>
                        <?php
                        }
                        ?>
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
            $('#tablePasangan').DataTable({
                scrollX: true, // Mengaktifkan scroll horizontal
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

            // Pastikan tema terload saat halaman pertama kali dibuka
            const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', storedTheme);
            updateThemeToggleButton(storedTheme); // Panggil fungsi ini untuk mengupdate ikon tombol
        });

        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme); // Simpan preferensi tema
            updateThemeToggleButton(newTheme);
        }

        function updateThemeToggleButton(theme) {
            const toggleButton = document.querySelector('.theme-toggle');
            if (toggleButton) {
                toggleButton.innerHTML =
                    theme === 'light' ? '<i class="fa fa-moon me-1"></i> Mode Gelap' : '<i class="fa fa-sun me-1"></i> Mode Terang';
            }
        }
    </script>
</body>
</html>