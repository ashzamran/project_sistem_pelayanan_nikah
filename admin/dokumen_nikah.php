<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('../inc/koneksi.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: dokumen_nikah.php");
    exit;
}

$sql_data = "
    SELECT
        dn.*,
        cs.nama_suami,
        ci.nama_istri,
        jn.status AS status_persetujuan_jadwal,
        jn.tanggal_akad,
        jn.jam_akad
    FROM dokumen_nikah dn
    JOIN jadwal_nikah jn ON dn.user_id = jn.user_id
    LEFT JOIN calon_suami cs ON dn.user_id = cs.user_id
    LEFT JOIN calon_istri ci ON dn.user_id = ci.user_id
    WHERE jn.status = 'Disetujui'
    ORDER BY dn.id DESC
";

$documents = [];
$stmt = $koneksi->prepare($sql_data);

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['n1_n5_suami'] = !empty($row['n1_n5_suami']) ? json_decode($row['n1_n5_suami'], true) : [];
        if (!is_array($row['n1_n5_suami'])) {
            $row['n1_n5_suami'] = [];
        }

        $row['n1_n5_istri'] = !empty($row['n1_n5_istri']) ? json_decode($row['n1_n5_istri'], true) : [];
        if (!is_array($row['n1_n5_istri'])) {
            $row['n1_n5_istri'] = [];
        }

        $documents[] = $row;
    }
    $stmt->close();
} else {
    error_log("Error mempersiapkan statement data: " . $koneksi->error);
    $_SESSION['error_message'] = "Terjadi kesalahan dalam mengambil data dokumen. Silakan coba lagi. (Kode: " . $koneksi->errno . ")";
}
$koneksi->close();

$fields = [
    'nama_suami' => 'Nama Suami',
    'nama_istri' => 'Nama Istri',
    'kk_suami' => 'KK Suami', 'ktp_suami' => 'KTP Suami', 'foto_suami' => 'Foto Suami',
    'ktp_ayah_suami' => 'KTP Ayah Suami', 'ktp_ibu_suami' => 'KTP Ibu Suami',
    'ktp_saksi_suami' => 'KTP Saksi Suami', 'ijazah_suami' => 'Ijazah Suami',
    'akta_suami' => 'Akta Suami', 'akta_cerai_suami' => 'Akta Cerai Suami',
    'akta_kematian_suami' => 'Akta Kematian Suami',
    'n1_n5_suami' => 'N1 & N5 Suami',
    'kk_istri' => 'KK Istri', 'ktp_istri' => 'KTP Istri', 'foto_istri' => 'Foto Istri',
    'ktp_ayah_istri' => 'KTP Ayah Istri', 'ktp_ibu_istri' => 'KTP Ibu Istri',
    'ktp_saksi_istri' => 'KTP Saksi Istri', 'ktp_wali_istri' => 'KTP Wali Istri',
    'ijazah_istri' => 'Ijazah Istri', 'akta_istri' => 'Akta Istri',
    'akta_cerai_istri' => 'Akta Cerai Istri', 'akta_kematian_istri' => 'Akta Kematian Istri',
    'n1_n5_istri' => 'N1 & N5 Istri'
];

$header_column_count = 0;
$header_column_count += 1; // Untuk kolom "No"
$header_column_count += 1; // ✅ Untuk kolom "Status Akad"
$header_column_count += 1; // Untuk kolom "Nama Suami"
$header_column_count += 1; // Untuk kolom "Nama Istri"
foreach ($fields as $field_name => $label) {
    if ($field_name != 'nama_suami' && $field_name != 'nama_istri') {
        $header_column_count++;
    }
}
$header_column_count += 1; // Untuk kolom "Diunggah Pada"
$header_column_count += 1; // Untuk kolom "Aksi"
$expected_data_column_count = $header_column_count;

?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Dokumen Nikah - Admin KUA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>
        body { margin: 0; padding: 0; overflow-x: hidden; }
        .fixed-sidebar {
            position: fixed; top: 0; left: 0; width: 250px; height: 100vh;
            background-color: #14532d; color: white; z-index: 1000; overflow-y: auto;
        }
        .fixed-sidebar .nav-link { color: white; text-decoration: none; }
        .fixed-sidebar .nav-link:hover, .fixed-sidebar .nav-link.active { background-color: #1e3a2f; }
        main { margin-left: 220px; padding: 3rem; }
        .theme-toggle { position: absolute; top: 14px; right: 20px; }

        .table th { background-color: #e9ecef; }
        [data-bs-theme="dark"] .table th { background-color: #495057; color: white; }

        .file-link { color: #007bff; text-decoration: none; }
        .file-link:hover { text-decoration: underline; }
        [data-bs-theme="dark"] .file-link { color: #8ab4f8; }

        .status-badge { font-size: 0.8em; padding: 0.3em 0.6em; border-radius: 5px; }
        .status-ok { background-color: #d4edda; color: #155724; }
        .status-missing { background-color: #f8d7da; color: #721c24; }
        [data-bs-theme="dark"] .status-ok { background-color: #214d2e; color: #8fd1a1; }
        [data-bs-theme="dark"] .status-missing { background-color: #5c2c2c; color: #f1aeb5; }

        /* ✅ Style baru untuk badge status akad */
        .status-badge-sudah-akad { background-color: #198754; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }
        .status-badge-belum-akad { background-color: #0d6efd; color: white; padding: 0.3em 0.6em; border-radius: 0.25rem; font-size: 0.85em; }

        /* ✅ CSS tambahan untuk melebarkan kolom status akad */
        #dokumenTable th:nth-child(2),
        #dokumenTable td:nth-child(2) {
            min-width: 120px; /* Sesuaikan nilai ini sesuai kebutuhan, misalnya 120px, 150px, dll. */
            width: 120px; /* Juga set width agar konsisten */
            white-space: nowrap; /* Mencegah teks melompat ke baris baru jika sangat panjang */
        }
        /* Style untuk gambar di dalam tabel */
        #dokumenTable img {
            max-width: 80px; /* Ukuran thumbnail */
            height: auto;
            border: 1px solid #ddd;
            padding: 2px;
            box-sizing: border-box; /* Pastikan padding tidak menambah lebar total */
        }
        /* End of new CSS */


        [data-bs-theme="dark"] .dataTables_wrapper .btn {
            background-color: #343a40 !important;
            color: white !important;
            border-color: #495057 !important;
        }
        [data-bs-theme="dark"] .dataTables_wrapper .btn:hover {
            background-color: #343a40 !important;
            color: white !important;
            border-color: #6c757d !important;
        }
        .column-debug-info {
            position: fixed;
            bottom: 10px;
            right: 10px;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 0.85em;
            z-index: 10000;
            display: none; /* Sembunyikan secara default, akan ditampilkan jika ada masalah */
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
                    <a class="nav-link px-4 py-2" href="dashboard_admin.php"><i class="fa fa-dashboard me-2"></i> Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-4 py-2 dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" aria-expanded="true">
                        <i class="fa fa-folder-open me-2"></i> Pendaftaran
                    </a>
                    <div class="collapse show" id="pendaftaranMenu">
                        <ul class="nav flex-column ms-4">
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="data_pasangan.php"><i class="fa fa-users me-2"></i> Data Pasangan</a></li>
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="tua_wali_saksi.php"><i class="fa fa-users me-2"></i> Data Orang Tua & Wali & saksi</a></li>
                            <li class="nav-item"><a class="nav-link active rounded px-3 py-2 my-1" href="dokumen_nikah.php"><i class="fa fa-file-alt me-2"></i> Dokumen Pasangan</a></li>
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="jadwal&lokasi.php"><i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi</a></li>
                        </ul>
                    </div>
                </li>
                <li class="nav-item"><a class="nav-link px-4 py-2" href="kalender.php"><i class="fa fa-calendar me-2"></i> Kalender</a></li>
                <li class="nav-item"><a class="nav-link px-4 py-2" href="laporan.php"><i class="fa fa-file me-2"></i> Laporan / Arsip</a></li>
            </ul>
        </div>
        <div class="px-4 mb-3">
            <a class="nav-link fw-bold fs-5" href="logout_admin.php"><i class="fa fa-sign-out-alt me-2"></i> Logout</a>
        </div>
    </nav>
    <main class="position-relative">
        <button class="btn btn-outline-secondary theme-toggle" onclick="toggleTheme()">
            <i class="fa fa-moon me-1"></i> Mode Gelap
        </button>
        <h3 class="mb-4">Dokumen Pasangan</h3>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger" role="alert">
                <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>
        <div class="card">
            <div class="card-body table-responsive">
                <table id="dokumenTable" class="table table-bordered table-striped w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Status Akad</th>
                            <th>Nama Suami</th>
                            <th>Nama Istri</th>
                            <?php
                            foreach ($fields as $field_name => $label):
                                if ($field_name != 'nama_suami' && $field_name != 'nama_istri'):
                            ?>
                                <th><?= $label ?></th>
                            <?php
                                endif;
                            endforeach;
                            ?>
                            <th>Diunggah Pada</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr>
                                <td colspan="<?= $expected_data_column_count ?>" class="text-center">Tidak ada dokumen ditemukan untuk pendaftar yang disetujui.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($documents as $doc): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <?php
                                            $tanggal_akad_str = $doc['tanggal_akad'] ?? null;
                                            $jam_akad_str = $doc['jam_akad'] ?? '00:00:00';

                                            $status_display = 'Belum Ada Jadwal';
                                            $badge_class = 'status-badge-proses'; // Default badge, bisa disesuaikan

                                            if ($tanggal_akad_str) {
                                                try {
                                                    $akad_datetime_str = $tanggal_akad_str . ' ' . $jam_akad_str;
                                                    // Gunakan tanggal dan waktu saat ini di Teluk Ambon, Maluku, Indonesia (Waktu Indonesia Timur)
                                                    $current_datetime = new DateTime('now', new DateTimeZone('Asia/Jayapura')); // WIT timezone
                                                    $akad_datetime = new DateTime($akad_datetime_str, new DateTimeZone('Asia/Jayapura')); // Pastikan zona waktu sama

                                                    if ($akad_datetime < $current_datetime) {
                                                        $status_display = 'Sudah Akad';
                                                        $badge_class = 'status-badge-sudah-akad';
                                                    } else {
                                                        $status_display = 'Belum Akad';
                                                        $badge_class = 'status-badge-belum-akad';
                                                    }
                                                } catch (Exception $e) {
                                                    error_log("Error parsing date/time for user_id " . ($doc['user_id'] ?? 'N/A') . ": " . $e->getMessage());
                                                    $status_display = 'Error Tanggal/Jam';
                                                    $badge_class = 'status-missing';
                                                }
                                            }
                                        ?>
                                        <span class="status-badge <?= $badge_class ?>"><?= htmlspecialchars($status_display) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($doc['nama_suami'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($doc['nama_istri'] ?? 'N/A') ?></td>
                                    <?php
                                    // Path dasar untuk folder uploads
                                    $base_upload_dir_relative = '../user/uploads/'; // Path relatif dari admin/ ke user/uploads/
                                    $base_web_access_path = '/sistempernikahan/user/uploads/'; // Path yang diakses oleh web browser

                                    foreach ($fields as $field_name => $label):
                                        if ($field_name != 'nama_suami' && $field_name != 'nama_istri'):
                                    ?>
                                        <td>
                                            <?php
                                            if ($field_name === 'n1_n5_suami' || $field_name === 'n1_n5_istri') {
                                                // Handle multiple files for N1 & N5
                                                if (!empty($doc[$field_name]) && is_array($doc[$field_name])) {
                                                    foreach ($doc[$field_name] as $file_path_db) { // Ambil path dari DB
                                                        // Asumsi file_path_db bisa seperti 'uploads/filename.jpg' atau hanya 'filename.jpg'
                                                        $filename_only = basename($file_path_db); 

                                                        // Path di server untuk pengecekan file_exists
                                                        $server_file_path = realpath(__DIR__ . '/../user/uploads/' . $filename_only);
                                                        // Path yang akan diakses oleh web browser
                                                        $web_access_path_display = $base_web_access_path . $filename_only;

                                                        if (!empty($filename_only) && $server_file_path && file_exists($server_file_path)) {
                                                            $file_ext = strtolower(pathinfo($filename_only, PATHINFO_EXTENSION));
                                                            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                                                            echo '<div class="mb-1">';
                                                            if ($is_image) {
                                                                echo '<a href="' . htmlspecialchars($web_access_path_display) . '" target="_blank">';
                                                                echo '<img src="' . htmlspecialchars($web_access_path_display) . '" alt="' . htmlspecialchars($label) . '" title="' . htmlspecialchars($filename_only) . '">';
                                                                echo '</a>';
                                                            } else {
                                                                $icon = '';
                                                                if ($file_ext === 'pdf') {
                                                                    $icon = '<i class="fa fa-file-pdf"></i> ';
                                                                } else {
                                                                    $icon = '<i class="fa fa-file"></i> ';
                                                                }
                                                                echo '<a href="' . htmlspecialchars($web_access_path_display) . '" target="_blank" class="file-link">' . $icon . htmlspecialchars($filename_only) . '</a>';
                                                            }
                                                            echo '</div>';
                                                        } else {
                                                            echo '<div class="mb-1"><span class="status-missing">Tidak Ada (' . htmlspecialchars($filename_only) . ')</span></div>';
                                                        }
                                                    }
                                                } else {
                                                    echo '<span class="status-missing">Tidak Ada</span>';
                                                }
                                            } else {
                                                // Handle single files
                                                $current_file_db = $doc[$field_name] ?? ''; // Path dari database (misal: 'uploads/foto.jpeg')

                                                // Ekstrak hanya nama file dari path database
                                                $filename_only = basename($current_file_db); 

                                                // Path di server untuk pengecekan file_exists
                                                $server_file_path = realpath(__DIR__ . '/../user/uploads/' . $filename_only);
                                                // Path yang akan diakses oleh web browser
                                                $web_access_path_display = $base_web_access_path . $filename_only;

                                                if (!empty($current_file_db) && $server_file_path && file_exists($server_file_path)):
                                                    $file_ext = strtolower(pathinfo($filename_only, PATHINFO_EXTENSION));
                                                    $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                                                    if ($is_image) {
                                                        echo '<a href="' . htmlspecialchars($web_access_path_display) . '" target="_blank">';
                                                        echo '<img src="' . htmlspecialchars($web_access_path_display) . '" alt="' . htmlspecialchars($label) . '" title="' . htmlspecialchars($filename_only) . '">';
                                                        echo '</a>';
                                                    } else {
                                                        $icon = '';
                                                        if ($file_ext === 'pdf') {
                                                            $icon = '<i class="fa fa-file-pdf"></i> ';
                                                        } else {
                                                            $icon = '<i class="fa fa-file"></i> ';
                                                        }
                                                        echo '<a href="' . htmlspecialchars($web_access_path_display) . '" target="_blank" class="file-link">';
                                                        echo $icon . htmlspecialchars($filename_only);
                                                        echo '</a>';
                                                    }
                                                else:
                                                    echo '<span class="status-missing">Tidak Ada</span>';
                                                endif;
                                            }
                                            ?>
                                        </td>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                    <td><?= htmlspecialchars($doc['created_at'] ?? 'N/A') ?></td>
                                    <td>
                                        <a href="edit_dokumen.php?id=<?= $doc['id'] ?>" class="btn btn-primary btn-sm me-1" title="Edit Dokumen">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <a href="hapus_dokumen.php?id=<?= $doc['id'] ?>" class="btn btn-danger btn-sm" title="Hapus Dokumen" onclick="return confirm('Anda yakin ingin menghapus dokumen ini? Ini akan menghapus semua dokumen terkait dengan user ID ini.');">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="column-debug-info">
        PHP Header Cols (Expected): <span id="phpHeaderColCount"><?= $header_column_count ?></span><br>
        JS Actual Header Cols (DOM): <span id="jsHeaderColCount">Calculating...</span><br>
        JS Actual First Data Row Cols (DOM): <span id="jsDataColCount">Calculating...</span>
    </div>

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
        $(function() {
            const phpHeaderCount = parseInt($('#phpHeaderColCount').text());
            const jsActualHeaderCount = $('#dokumenTable thead tr th').length;
            $('#jsHeaderColCount').text(jsActualHeaderCount);

            let jsActualDataColCount = 0;
            if ($('#dokumenTable tbody tr:not(.dataTables_empty)').length > 0) {
                jsActualDataColCount = $('#dokumenTable tbody tr:first-child td').length;
                $('#jsDataColCount').text(jsActualDataColCount);
            } else {
                const colspanVal = $('#dokumenTable tbody tr td[colspan]').attr('colspan');
                if (colspanVal) {
                    jsActualDataColCount = parseInt(colspanVal);
                    $('#jsDataColCount').text("Empty Table (Colspan): " + jsActualDataColCount);
                } else {
                    $('#jsDataColCount').text("Empty Table (No Colspan)");
                }
            }

            let issueFound = false;
            if (phpHeaderCount !== jsActualHeaderCount) {
                console.error("DEBUG: Mismatch between PHP expected header count and JS actual header count!");
                issueFound = true;
            }

            if ($('#dokumenTable tbody tr:not(.dataTables_empty)').length > 0 && jsActualHeaderCount !== jsActualDataColCount) {
                console.error("DEBUG: Mismatch between JS actual header count and JS actual first data row count!");
                issueFound = true;
            }
            else if ($('#dokumenTable tbody tr.dataTables_empty').length > 0 && jsActualHeaderCount !== jsActualDataColCount) {
                console.error("DEBUG: Mismatch between JS actual header count and colspan for empty table!");
                issueFound = true;
            }

            if (issueFound) {
                $('.column-debug-info').css('display', 'block');
                $('.column-debug-info').css({'background-color': 'red', 'color': 'yellow'});
            } else {
                $('.column-debug-info').css('display', 'block');
                $('.column-debug-info').css({'background-color': 'green', 'color': 'white'});
                $('#jsDataColCount').text("Matches Header!");
            }

            $('#dokumenTable').DataTable({
                scrollX: true,
                responsive: true,
                paging: true,
                searching: true,
                info: true,
                order: [],
                dom: '<"d-flex justify-content-between align-items-center mb-3"Bf>rt<"d-flex justify-content-between mt-2"lip>',
                buttons: [
                    { extend: 'excel', className: 'btn btn-success me-2' },
                    { extend: 'pdf', className: 'btn btn-danger me-2' },
                    { extend: 'print', className: 'btn btn-secondary' }
                ],
                language: {
                    search: "Search:", lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Tidak ada data", zeroRecords: "Tidak ditemukan",
                    paginate: { first: "Pertama", last: "Terakhir", next: "›", previous: "‹" }
                }
            });

            const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', storedTheme);
            updateThemeToggleButton(storedTheme);
        });

        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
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