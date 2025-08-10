<?php
ob_start(); // Tambahkan ini di PALING ATAS untuk mengaktifkan output buffering
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('../inc/koneksi.php'); // Sesuaikan path koneksi database Anda

$document_id = null;
$doc = null;
$error_message = '';
$success_message = '';

// **DEFINISIKAN PATH UPLOADS DI SINI**
// Ini adalah path ke folder 'uploads' relatif dari lokasi 'admin/'
$uploads_base_path = '../user/uploads/';

// Daftar semua field dokumen yang dapat diedit
$fields_to_edit = [
    'kk_suami' => 'Kartu Keluarga Suami',
    'ktp_suami' => 'KTP Suami',
    'foto_suami' => 'Pas Foto Suami',
    'ktp_ayah_suami' => 'KTP Ayah Suami',
    'ktp_ibu_suami' => 'KTP Ibu Suami',
    'ktp_saksi_suami' => 'KTP Saksi Suami',
    'ijazah_suami' => 'Ijazah Suami',
    'akta_suami' => 'Akta Kelahiran Suami',
    'akta_cerai_suami' => 'Akta Cerai Suami',
    'akta_kematian_suami' => 'Akta Kematian Suami',
    'n1_n5_suami' => 'Surat Pengantar Nikah (N1) & Izin Orang Tua (N5) Suami', // Ini sekarang akan diperlakukan sebagai array

    'kk_istri' => 'Kartu Keluarga Istri',
    'ktp_istri' => 'KTP Istri',
    'foto_istri' => 'Pas Foto Istri',
    'ktp_ayah_istri' => 'KTP Ayah Istri',
    'ktp_ibu_istri' => 'KTP Ibu Istri',
    'ktp_saksi_istri' => 'KTP Saksi Istri',
    'ktp_wali_istri' => 'KTP Wali Istri',
    'ijazah_istri' => 'Ijazah Istri',
    'akta_istri' => 'Akta Kelahiran Istri',
    'akta_cerai_istri' => 'Akta Cerai Istri',
    'akta_kematian_istri' => 'Akta Kematian Istri',
    'n1_n5_istri' => 'Surat Pengantar Nikah (N1) & Izin Orang Tua (N5) Istri'    // Ini sekarang akan diperlakukan sebagai array
];

// Tentukan field mana yang akan di-handle sebagai JSON array
$json_fields = ['n1_n5_suami', 'n1_n5_istri'];

if (isset($_GET['id'])) {
    $document_id = $_GET['id'];

    // Ambil data dokumen dari database
    $stmt = $koneksi->prepare("SELECT * FROM dokumen_nikah WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $document_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $doc = $result->fetch_assoc();
            // Decode JSON strings for specified fields
            foreach ($json_fields as $json_field_name) {
                if (isset($doc[$json_field_name]) && !empty($doc[$json_field_name])) {
                    $decoded_data = json_decode($doc[$json_field_name], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_data)) {
                        $doc[$json_field_name] = $decoded_data;
                    } else {
                        // Jika bukan JSON valid, inisialisasi sebagai array kosong
                        $doc[$json_field_name] = [];
                    }
                } else {
                    $doc[$json_field_name] = []; // Inisialisasi sebagai array kosong jika null/empty
                }
            }
        } else {
            $error_message = "Dokumen tidak ditemukan.";
        }
        $stmt->close();
    } else {
        $error_message = "Error mempersiapkan statement: " . $koneksi->error;
    }
} else {
    $error_message = "ID Dokumen tidak diberikan.";
}

// Proses form jika ada POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $doc) {
    $updates = [];
    $params = [];
    $param_types = '';

    foreach ($fields_to_edit as $field_name => $label) {
        if (in_array($field_name, $json_fields)) {
            // --- Logika untuk field yang menyimpan array (JSON) ---
            $current_files_array = $doc[$field_name] ?? []; // Ambil array path file saat ini

            // 1. Handle penghapusan file yang sudah ada (menggunakan checkbox 'clear_N1N5Suami_index')
            foreach ($current_files_array as $index => $file_path_in_db) {
                $clear_checkbox_name = "clear_{$field_name}_{$index}";
                if (isset($_POST[$clear_checkbox_name]) && $_POST[$clear_checkbox_name] == 'on') {
                    $full_file_path_on_server = '../user/' . $file_path_in_db; // Path fisik di server
                    if (!empty($file_path_in_db) && file_exists($full_file_path_on_server)) {
                        if (!unlink($full_file_path_on_server)) {
                            error_log("Gagal menghapus file lama dari {$label} (index {$index}): " . $full_file_path_on_server);
                        }
                    }
                    // Hapus dari array yang sedang diproses
                    unset($current_files_array[$index]);
                }
            }
            // Re-index array setelah penghapusan
            $current_files_array = array_values($current_files_array);

            // 2. Handle upload file baru
            // Perhatikan bahwa untuk multiple file upload, input type="file" perlu name="fieldName[]"
            // Namun di sini kita akan mengizinkan satu input file baru untuk ditambahkan ke array
            if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES[$field_name]['tmp_name'];
                $file_name = $_FILES[$field_name]['name'];
                $file_size = $_FILES[$field_name]['size'];
                $file_type = $_FILES[$field_name]['type'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'webp', 'jfif'];
                $max_file_size = 5 * 1024 * 1024; // 5 MB

                if (!in_array($file_ext, $allowed_ext)) {
                    $error_message = "Ekstensi file untuk {$label} tidak diizinkan. Hanya JPG, JPEG, PNG, GIF, PDF, WEBP, JFIF.";
                    break;
                }
                if ($file_size > $max_file_size) {
                    $error_message = "Ukuran file untuk {$label} terlalu besar (maksimal 5MB).";
                    break;
                }

                $new_file_name = uniqid() . '_' . basename($file_name);
                $upload_dir = '../user/uploads/';
                $target_file = $upload_dir . $new_file_name;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (move_uploaded_file($file_tmp_name, $target_file)) {
                    $current_files_array[] = 'uploads/' . $new_file_name; // Tambahkan path relatif ke array
                } else {
                    $error_message = "Gagal mengunggah file baru untuk {$label}.";
                    break;
                }
            }

            // Setelah semua perubahan (hapus dan tambah), update database
            $updates[] = "{$field_name} = ?";
            $params[] = json_encode($current_files_array); // Encode kembali array ke JSON
            $param_types .= 's';

        } else {
            // --- Logika yang sudah ada untuk field yang menyimpan single file ---
            if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] === UPLOAD_ERR_OK) {
                $file_tmp_name = $_FILES[$field_name]['tmp_name'];
                $file_name = $_FILES[$field_name]['name'];
                $file_size = $_FILES[$field_name]['size'];
                $file_type = $_FILES[$field_name]['type'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'webp', 'jfif'];
                $max_file_size = 5 * 1024 * 1024; // 5 MB

                if (!in_array($file_ext, $allowed_ext)) {
                    $error_message = "Ekstensi file untuk {$label} tidak diizinkan. Hanya JPG, JPEG, PNG, GIF, PDF, WEBP, JFIF.";
                    break;
                }
                if ($file_size > $max_file_size) {
                    $error_message = "Ukuran file untuk {$label} terlalu besar (maksimal 5MB).";
                    break;
                }

                $new_file_name = uniqid() . '_' . basename($file_name);
                $upload_dir = '../user/uploads/';
                $target_file = $upload_dir . $new_file_name;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (move_uploaded_file($file_tmp_name, $target_file)) {
                    $old_file_path_db = $doc[$field_name];
                    if (!empty($old_file_path_db) && file_exists('../user/' . $old_file_path_db)) {
                        if (!unlink('../user/' . $old_file_path_db)) {
                            error_log("Gagal menghapus file lama: " . '../user/' . $old_file_path_db);
                        }
                    }
                    $updates[] = "{$field_name} = ?";
                    $params[] = 'uploads/' . $new_file_name;
                    $param_types .= 's';
                } else {
                    $error_message = "Gagal mengunggah file untuk {$label}.";
                    break;
                }
            } elseif (isset($_POST["clear_{$field_name}"]) && $_POST["clear_{$field_name}"] == 'on') {
                $old_file_path_db = $doc[$field_name];
                if (!empty($old_file_path_db) && file_exists('../user/' . $old_file_path_db)) {
                    if (!unlink('../user/' . $old_file_path_db)) {
                        error_log("Gagal menghapus file lama via clear checkbox: " . '../user/' . $old_file_path_db);
                    }
                }
                $updates[] = "{$field_name} = NULL";
            }
        }
    }

    if (empty($error_message) && !empty($updates)) {
        $sql_update = "UPDATE dokumen_nikah SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt_update = $koneksi->prepare($sql_update);

        if ($stmt_update) {
            $params[] = $document_id;
            $param_types .= 'i';

            $bind_args_update = array_merge([$param_types], $params);
            $references = [];
            foreach ($bind_args_update as $key => $value) {
                $references[$key] = &$bind_args_update[$key];
            }
            call_user_func_array([$stmt_update, 'bind_param'], $references);

            if ($stmt_update->execute()) {
                $success_message = "Dokumen berhasil diperbarui.";
                // Refresh data $doc setelah update berhasil
                $stmt_refresh = $koneksi->prepare("SELECT * FROM dokumen_nikah WHERE id = ?");
                $stmt_refresh->bind_param("i", $document_id);
                $stmt_refresh->execute();
                $result_refresh = $stmt_refresh->get_result();
                $doc_refreshed = $result_refresh->fetch_assoc();
                $stmt_refresh->close();

                // Decode JSON fields again for refreshed $doc
                foreach ($json_fields as $json_field_name) {
                    if (isset($doc_refreshed[$json_field_name]) && !empty($doc_refreshed[$json_field_name])) {
                        $decoded_data = json_decode($doc_refreshed[$json_field_name], true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_data)) {
                            $doc_refreshed[$json_field_name] = $decoded_data;
                        } else {
                            $doc_refreshed[$json_field_name] = [];
                        }
                    } else {
                        $doc_refreshed[$json_field_name] = [];
                    }
                }
                $doc = $doc_refreshed; // Update $doc dengan data terbaru
            } else {
                $error_message = "Error saat memperbarui dokumen: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $error_message = "Error mempersiapkan statement update: " . $koneksi->error;
        }
    } elseif (empty($error_message) && empty($updates)) {
        $error_message = "Tidak ada perubahan yang dilakukan.";
    }
}

// Penting: Tutup koneksi setelah semua operasi database selesai dan sebelum output HTML
$koneksi->close();
// ob_end_flush(); // Komen atau hapus baris ini untuk sementara jika SweetAlert tidak muncul. Akan kita tambahkan lagi nanti.
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Edit Dokumen Nikah - Admin KUA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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

        /* Gaya untuk preview file di tabel */
        .file-preview {
            max-width: 150px; /* Atur lebar maksimal untuk gambar */
            max-height: 150px; /* Atur tinggi maksimal untuk gambar */
            width: auto;
            height: auto;
            display: block;
            margin-top: 5px;
            border: 1px solid #ddd;
            padding: 2px;
            object-fit: contain; /* Memastikan gambar tidak terdistorsi */
        }
        /* Optional: Gaya untuk iframe PDF jika Anda menggunakannya */
        iframe {
            border: 1px solid #ddd;
            margin-top: 5px;
            width: 100%;
            height: 300px; /* Sesuaikan tinggi sesuai kebutuhan */
        }

        .form-label { font-weight: bold; }
        .file-link { color: #007bff; text-decoration: none; }
        .file-link:hover { text-decoration: underline; }
        [data-bs-theme="dark"] .file-link { color: #8ab4f8; }

        /* Untuk tabel yang lebih responsif */
        .table-responsive {
            overflow-x: auto;
        }
        .table th, .table td {
            vertical-align: middle; /* Pusatkan konten vertikal di sel tabel */
        }

        /* Gaya khusus untuk multiple file */
        .file-list-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            border: 1px solid #eee;
            padding: 5px;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        [data-bs-theme="dark"] .file-list-item {
            background-color: #3a3f44;
            border-color: #555;
        }
        .file-list-item .file-name {
            flex-grow: 1;
            margin-right: 10px;
        }
        .file-list-item .form-check {
            margin-left: auto; /* Push checkbox to the right */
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
        <h3 class="mb-4">Edit Dokumen Nikah</h3>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <?php
        // Hapus blok alert success bawaan karena akan diganti SweetAlert
        /*
        if (!empty($success_message)):
            <div class="alert alert-success" role="alert">
                <?= htmlspecialchars($success_message) ?>
            </div>
        endif;
        */
        ?>

        <?php if ($doc): ?>
            <div class="card">
                <div class="card-header">
                    Dokumen ID: <?= htmlspecialchars($doc['id']) ?> (User ID: <?= htmlspecialchars($doc['user_id']) ?>)
                </div>
                <div class="card-body">
                    <form action="edit_dokumen.php?id=<?= htmlspecialchars($document_id) ?>" method="POST" enctype="multipart/form-data">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Dokumen</th>
                                        <th>File Saat Ini</th>
                                        <th>Upload File Baru</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fields_to_edit as $field_name => $label): ?>
                                        <tr>
                                            <td>
                                                <label for="<?= $field_name ?>" class="form-label mb-0"><?= $label ?>:</label>
                                            </td>
                                            <td>
                                                <?php if (in_array($field_name, $json_fields)): ?>
                                                    <?php
                                                    $current_files_for_display = $doc[$field_name] ?? [];
                                                    if (!empty($current_files_for_display) && is_array($current_files_for_display)):
                                                        foreach ($current_files_for_display as $index => $file_path_in_db):
                                                            $filename_only = basename($file_path_in_db);
                                                            $display_path_current = $uploads_base_path . $filename_only;
                                                            $file_exists_on_server = file_exists($display_path_current);
                                                            $file_ext_current = strtolower(pathinfo($filename_only, PATHINFO_EXTENSION));
                                                            $is_image = in_array($file_ext_current, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif']);
                                                            $is_pdf = ($file_ext_current === 'pdf');
                                                    ?>
                                                            <div class="file-list-item">
                                                                <span class="file-name">
                                                                    <?php if ($file_exists_on_server): ?>
                                                                        <a href="<?= htmlspecialchars($display_path_current) ?>" target="_blank" class="file-link">
                                                                            <?php if ($is_image): ?><i class="fa fa-image me-1"></i><?php elseif ($is_pdf): ?><i class="fa fa-file-pdf me-1"></i><?php else: ?><i class="fa fa-file me-1"></i><?php endif; ?>
                                                                            <?= htmlspecialchars($filename_only) ?>
                                                                        </a>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">File tidak ditemukan (<?= htmlspecialchars($filename_only) ?>)</span>
                                                                    <?php endif; ?>
                                                                </span>
                                                                <?php if ($file_exists_on_server): ?>
                                                                    <div class="form-check ms-auto">
                                                                        <input class="form-check-input" type="checkbox" name="clear_<?= $field_name ?>_<?= $index ?>" id="clear_<?= $field_name ?>_<?= $index ?>">
                                                                        <label class="form-check-label" for="clear_<?= $field_name ?>_<?= $index ?>">
                                                                            Hapus
                                                                        </label>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php if ($is_image && $file_exists_on_server): ?>
                                                                <img src="<?= htmlspecialchars($display_path_current) ?>" alt="Preview" class="file-preview mb-2">
                                                            <?php endif; ?>
                                                    <?php
                                                        endforeach;
                                                    else:
                                                    ?>
                                                        <p class="text-muted">Tidak ada file terunggah atau file tidak ditemukan.</p>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php
                                                    $current_file = $doc[$field_name] ?? '';
                                                    $display_path_current = '';
                                                    $filename_current = '';
                                                    $file_exists_on_server = false;
                                                    if (!empty($current_file)) {
                                                        $filename_current = basename($current_file);
                                                        $display_path_current = $uploads_base_path . $filename_current;
                                                        if (file_exists($display_path_current)) {
                                                            $file_exists_on_server = true;
                                                        }
                                                    }
                                                    ?>

                                                    <?php if ($file_exists_on_server): ?>
                                                        <?php
                                                        $file_ext_current = strtolower(pathinfo($filename_current, PATHINFO_EXTENSION));
                                                        $is_image = in_array($file_ext_current, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif']);
                                                        $is_pdf = ($file_ext_current === 'pdf');
                                                        ?>
                                                        <div class="mb-2">
                                                            <a href="<?= htmlspecialchars($display_path_current) ?>" target="_blank" class="file-link">
                                                                <?= htmlspecialchars($filename_current) ?>
                                                            </a>
                                                        </div>
                                                        <?php if ($is_image): ?>
                                                            <img src="<?= htmlspecialchars($display_path_current) ?>" alt="Preview" class="file-preview">
                                                        <?php elseif ($is_pdf): ?>
                                                            <div class="mt-2">
                                                                <a href="<?= htmlspecialchars($display_path_current) ?>" target="_blank" class="btn btn-sm btn-info">
                                                                    <i class="fa fa-eye me-1"></i> Lihat PDF
                                                                </a>
                                                            </div>
                                                        <?php else: ?>
                                                            <p class="text-muted">Pratinjau tidak tersedia untuk jenis file ini.</p>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <p class="text-muted">Tidak ada file terunggah atau file tidak ditemukan.</p>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <input type="file" class="form-control" id="<?= $field_name ?>" name="<?= $field_name ?>">
                                                <?php if (in_array($field_name, $json_fields)): ?>
                                                    <small class="form-text text-muted">Upload file baru untuk ditambahkan ke daftar (Max 5MB)</small>
                                                <?php else: ?>
                                                    <small class="form-text text-muted">Max 5MB (JPG, JPEG, PNG, GIF, PDF, WEBP, JFIF)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!in_array($field_name, $json_fields)): // Aksi "Hapus" hanya untuk single file di sini, karena untuk multiple file sudah di dalam loop ?>
                                                    <?php if ($file_exists_on_server): ?>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="clear_<?= $field_name ?>" id="clear_<?= $field_name ?>">
                                                            <label class="form-check-label" for="clear_<?= $field_name ?>">
                                                                Hapus
                                                            </label>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Lihat kolom sebelumnya untuk aksi hapus</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-success mt-4"><i class="fa fa-save me-2"></i>Simpan Perubahan</button>
                        <a href="dokumen_nikah.php" class="btn btn-secondary mt-4 ms-2"><i class="fa fa-arrow-left me-2"></i>Kembali</a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <p>Silakan pilih dokumen untuk diedit dari halaman <a href="dokumen_nikah.php">Manajemen Dokumen Nikah</a>.</p>
        <?php endif; ?>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Pastikan tema disetel saat halaman dimuat berdasarkan localStorage
        const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', storedTheme);
        updateThemeToggleButton(storedTheme);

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

        // --- SweetAlert2 Logic ---
        <?php if (!empty($success_message)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= htmlspecialchars($success_message) ?>',
                showConfirmButton: false,
                timer: 2000 // SweetAlert akan hilang setelah 2 detik
            }).then(() => {
                // Opsional: Redirect atau refresh halaman setelah SweetAlert hilang
                // window.location.href = 'dokumen_nikah.php'; // Contoh redirect
            });
        <?php endif; ?>
    </script>
</body>
</html>
<?php
// ob_end_flush(); // Pindahkan ob_end_flush() ke akhir file jika diperlukan,
                   // atau biarkan di awal jika sudah memastikan tidak ada output sebelum SweetAlert.
                   // Dalam kasus ini, karena SweetAlert dijalankan di sisi klien,
                   // output buffering yang penting adalah di awal file.
?>