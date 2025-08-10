<?php
session_start();
include('../inc/koneksi.php'); // Pastikan path ke koneksi.php sudah benar

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); // Sesuaikan path login.php jika perlu
    exit;
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error = '';
// Mengganti ?? dengan operator ternary untuk kompatibilitas PHP lama
$active_tab = isset($_POST['active_tab']) ? $_POST['active_tab'] : 'wali'; // Pertahankan tab aktif setelah submit

// Variabel untuk mengontrol penguncian form
$is_form_locked = false; // Default: form tidak terkunci

// 1. Ambil status_pendaftaran dari tabel users
// Ini adalah penentu utama apakah form bisa diedit atau tidak
$stmt_user_status = $koneksi->prepare("SELECT status_pendaftaran FROM users WHERE id = ? LIMIT 1"); // 'id' adalah nama kolom user_id di tabel users
if ($stmt_user_status) {
    $stmt_user_status->bind_param("i", $user_id);
    $stmt_user_status->execute();
    $result_user_status = $stmt_user_status->get_result();
    if ($row_user_status = $result_user_status->fetch_assoc()) {
        // Jika status_pendaftaran adalah 'finalized', set is_form_locked menjadi true
        if ($row_user_status['status_pendaftaran'] === 'finalized') {
            $is_form_locked = true;
        }
    }
    $stmt_user_status->close();
} else {
    $error = "Gagal mengambil status pendaftaran user: " . $koneksi->error;
}


// Cek apakah data wali_saksi sudah ada di database
$data_wali_saksi = [];
$data_sudah_ada = false;
$cek_stmt = $koneksi->prepare("SELECT * FROM wali_saksi WHERE user_id = ?");
if ($cek_stmt) {
    $cek_stmt->bind_param("i", $user_id);
    $cek_stmt->execute();
    $result = $cek_stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $data_wali_saksi = $result->fetch_assoc();
        $data_sudah_ada = true;
    }
    $cek_stmt->close();
} else {
    $error = "Gagal menyiapkan query cek data wali_saksi: " . $koneksi->error;
}

/**
 * Fungsi pembantu untuk membersihkan nilai dropdown dari awalan numerik (misal "1. ")
 * agar cocok dengan opsi dropdown yang tidak memiliki awalan tersebut.
 * @param string $value Nilai dari database.
 * @return string Nilai yang sudah dibersihkan.
 */
function cleanDropdownValue($value) {
    // Hapus "1. ", "2. ", dll., jika ada di awal string
    if (preg_match('/^\d+\.\s*(.*)/', $value, $matches)) {
        return $matches[1];
    }
    return $value;
}


// Penanganan POST request (Insert atau Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // --- PROTEKSI SERVER-SIDE: Tolak jika form sudah dikunci ---
    if ($is_form_locked) {
        $error = "Data Anda sudah difinalisasi dan tidak dapat diubah lagi. Anda hanya bisa melihatnya.";
        // Penting: Hentikan eksekusi selanjutnya untuk POST request ini
        // Jika Anda ingin redirect, lakukan di sini: header("Location: dashboard.php"); exit;
    } else {
        // Ambil dan sanitasi data POST
        // Data Wali Nikah
        $nama_wali = htmlspecialchars(isset($_POST['nama_wali']) ? $_POST['nama_wali'] : '');
        $jenis_kelamin_wali = htmlspecialchars(isset($_POST['jenis_kelamin_wali']) ? $_POST['jenis_kelamin_wali'] : '');
        $ayah_wali = htmlspecialchars(isset($_POST['ayah_wali']) ? $_POST['ayah_wali'] : '');
        $nik_wali = htmlspecialchars(isset($_POST['nik_wali']) ? $_POST['nik_wali'] : '');
        $umur_wali = htmlspecialchars(isset($_POST['umur_wali']) ? $_POST['umur_wali'] : '');
        $tanggal_wali = htmlspecialchars(isset($_POST['tanggal_wali']) ? $_POST['tanggal_wali'] : '');
        $tempat_wali = htmlspecialchars(isset($_POST['tempat_wali']) ? $_POST['tempat_wali'] : '');
        $warga_wali = htmlspecialchars(isset($_POST['warga_wali']) ? $_POST['warga_wali'] : '');
        $negara_wali = htmlspecialchars(isset($_POST['negara_wali']) ? $_POST['negara_wali'] : '');
        $paspor_wali = htmlspecialchars(isset($_POST['paspor_wali']) ? $_POST['paspor_wali'] : '');
        $pekerjaan_wali = htmlspecialchars(isset($_POST['pekerjaan_wali']) ? $_POST['pekerjaan_wali'] : '');
        $hp_wali = htmlspecialchars(isset($_POST['hp_wali']) ? $_POST['hp_wali'] : '');
        $agama_wali = htmlspecialchars(isset($_POST['agama_wali']) ? $_POST['agama_wali'] : '');
        $hubungan_wali = htmlspecialchars(isset($_POST['hubungan_wali']) ? $_POST['hubungan_wali'] : '');
        $status_wali = htmlspecialchars(isset($_POST['status_wali']) ? $_POST['status_wali'] : '');
        $alasan_wali = htmlspecialchars(isset($_POST['alasan_wali']) ? $_POST['alasan_wali'] : '');
        $alamat_wali = htmlspecialchars(isset($_POST['alamat_wali']) ? $_POST['alamat_wali'] : '');

        // Data Saksi Calon Istri
        $nama_saksi_istri = htmlspecialchars(isset($_POST['nama_saksi_istri']) ? $_POST['nama_saksi_istri'] : '');
        $jenis_kelamin_saksi_istri = htmlspecialchars(isset($_POST['jenis_kelamin_saksi_istri']) ? $_POST['jenis_kelamin_saksi_istri'] : '');
        $nik_saksi_istri = htmlspecialchars(isset($_POST['nik_saksi_istri']) ? $_POST['nik_saksi_istri'] : '');
        $tanggal_saksi_istri = htmlspecialchars(isset($_POST['tanggal_saksi_istri']) ? $_POST['tanggal_saksi_istri'] : '');
        $tempat_saksi_istri = htmlspecialchars(isset($_POST['tempat_saksi_istri']) ? $_POST['tempat_saksi_istri'] : '');
        $pekerjaan_saksi_istri = htmlspecialchars(isset($_POST['pekerjaan_saksi_istri']) ? $_POST['pekerjaan_saksi_istri'] : '');
        $kewarganegaraan_saksi_istri = htmlspecialchars(isset($_POST['kewarganegaraan_saksi_istri']) ? $_POST['kewarganegaraan_saksi_istri'] : '');
        $agama_saksi_istri = htmlspecialchars(isset($_POST['agama_saksi_istri']) ? $_POST['agama_saksi_istri'] : '');
        $alamat_saksi_istri = htmlspecialchars(isset($_POST['alamat_saksi_istri']) ? $_POST['alamat_saksi_istri'] : '');

        // Data Saksi Calon Suami
        $nama_saksi_suami = htmlspecialchars(isset($_POST['nama_saksi_suami']) ? $_POST['nama_saksi_suami'] : '');
        $jenis_kelamin_saksi_suami = htmlspecialchars(isset($_POST['jenis_kelamin_saksi_suami']) ? $_POST['jenis_kelamin_saksi_suami'] : '');
        $nik_saksi_suami = htmlspecialchars(isset($_POST['nik_saksi_suami']) ? $_POST['nik_saksi_suami'] : '');
        $tanggal_saksi_suami = htmlspecialchars(isset($_POST['tanggal_saksi_suami']) ? $_POST['tanggal_saksi_suami'] : '');
        $tempat_saksi_suami = htmlspecialchars(isset($_POST['tempat_saksi_suami']) ? $_POST['tempat_saksi_suami'] : '');
        $pekerjaan_saksi_suami = htmlspecialchars(isset($_POST['pekerjaan_saksi_suami']) ? $_POST['pekerjaan_saksi_suami'] : '');
        $kewarganegaraan_saksi_suami = htmlspecialchars(isset($_POST['kewarganegaraan_saksi_suami']) ? $_POST['kewarganegaraan_saksi_suami'] : '');
        $agama_saksi_suami = htmlspecialchars(isset($_POST['agama_saksi_suami']) ? $_POST['agama_saksi_suami'] : '');
        $alamat_saksi_suami = htmlspecialchars(isset($_POST['alamat_saksi_suami']) ? $_POST['alamat_saksi_suami'] : '');

        // Validasi SISI SERVER
        $form_valid = true;
        $errors_list = []; // Menggunakan array untuk mengumpulkan pesan kesalahan

        // Required fields untuk Wali Nikah
        $required_wali = ['nama_wali', 'jenis_kelamin_wali', 'ayah_wali', 'nik_wali', 'umur_wali', 'tanggal_wali', 'tempat_wali', 'warga_wali', 'negara_wali', 'pekerjaan_wali', 'agama_wali', 'hubungan_wali', 'status_wali', 'alamat_wali'];
        foreach ($required_wali as $field) {
            if (empty($$field)) {
                $errors_list[] = "Data Wali Nikah belum lengkap. Kolom " . ucwords(str_replace('_', ' ', str_replace('wali', '', $field))) . " wajib diisi.";
                $active_tab = 'wali';
                $form_valid = false;
            }
        }
        if ($status_wali === 'wali hakim' && empty($alasan_wali)) {
            $errors_list[] = "Kolom 'Sebab Wali Hakim' wajib diisi jika status wali adalah Wali Hakim.";
            $active_tab = 'wali';
            $form_valid = false;
        }

        // Required fields untuk Saksi Calon Istri
        $required_saksi_istri = ['nama_saksi_istri', 'jenis_kelamin_saksi_istri', 'nik_saksi_istri', 'tanggal_saksi_istri', 'tempat_saksi_istri', 'pekerjaan_saksi_istri', 'kewarganegaraan_saksi_istri', 'agama_saksi_istri', 'alamat_saksi_istri'];
        foreach ($required_saksi_istri as $field) {
            if (empty($$field)) {
                $errors_list[] = "Data Saksi Calon Istri belum lengkap. Kolom " . ucwords(str_replace('_', ' ', str_replace('_saksi_istri', '', $field))) . " wajib diisi.";
                $active_tab = 'saksi_istri';
                $form_valid = false;
            }
        }

        // Required fields untuk Saksi Calon Suami
        $required_saksi_suami = ['nama_saksi_suami', 'jenis_kelamin_saksi_suami', 'nik_saksi_suami', 'tanggal_saksi_suami', 'tempat_saksi_suami', 'pekerjaan_saksi_suami', 'kewarganegaraan_saksi_suami', 'agama_saksi_suami', 'alamat_saksi_suami'];
        foreach ($required_saksi_suami as $field) {
            if (empty($$field)) {
                $errors_list[] = "Data Saksi Calon Suami belum lengkap. Kolom " . ucwords(str_replace('_', ' ', str_replace('_saksi_suami', '', $field))) . " wajib diisi.";
                $active_tab = 'saksi_suami';
                $form_valid = false;
            }
        }

        if (!empty($errors_list)) {
            $error = implode('<br>', $errors_list);
            // Penting: Isi ulang $data_wali_saksi dari $_POST agar data tidak hilang saat ada error
            $data_wali_saksi = $_POST;
        } else {
            // Jika validasi sukses, lakukan INSERT atau UPDATE
            $action = $_POST['action'];

            if ($action === 'update_wali_saksi') {
                $sql = "UPDATE wali_saksi SET
                                nama_wali = ?, jenis_kelamin_wali = ?, ayah_wali = ?, nik_wali = ?, umur_wali = ?,
                                tanggal_wali = ?, tempat_wali = ?, warga_wali = ?, negara_wali = ?, paspor_wali = ?,
                                pekerjaan_wali = ?, hp_wali = ?, agama_wali = ?, hubungan_wali = ?, status_wali = ?,
                                alasan_wali = ?, alamat_wali = ?,
                                nama_saksi_istri = ?, jenis_kelamin_saksi_istri = ?, nik_saksi_istri = ?,
                                tanggal_saksi_istri = ?, tempat_saksi_istri = ?, pekerjaan_saksi_istri = ?,
                                kewarganegaraan_saksi_istri = ?, agama_saksi_istri = ?, alamat_saksi_istri = ?,
                                nama_saksi_suami = ?, jenis_kelamin_saksi_suami = ?, nik_saksi_suami = ?,
                                tanggal_saksi_suami = ?, tempat_saksi_suami = ?, pekerjaan_saksi_suami = ?,
                                kewarganegaraan_saksi_suami = ?, agama_saksi_suami = ?, alamat_saksi_suami = ?
                            WHERE user_id = ?";

                $stmt = $koneksi->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param(
                        "sssssssssssssssssssssssssssssssssssi",
                        $nama_wali, $jenis_kelamin_wali, $ayah_wali, $nik_wali, $umur_wali,
                        $tanggal_wali, $tempat_wali, $warga_wali, $negara_wali, $paspor_wali,
                        $pekerjaan_wali, $hp_wali, $agama_wali, $hubungan_wali, $status_wali,
                        $alasan_wali, $alamat_wali,
                        $nama_saksi_istri, $jenis_kelamin_saksi_istri, $nik_saksi_istri,
                        $tanggal_saksi_istri, $tempat_saksi_istri, $pekerjaan_saksi_istri,
                        $kewarganegaraan_saksi_istri, $agama_saksi_istri, $alamat_saksi_istri,
                        $nama_saksi_suami, $jenis_kelamin_saksi_suami, $nik_saksi_suami,
                        $tanggal_saksi_suami, $tempat_saksi_suami, $pekerjaan_saksi_suami,
                        $kewarganegaraan_saksi_suami, $agama_saksi_suami, $alamat_saksi_suami,
                        $user_id
                    );
                    if ($stmt->execute()) {
                        $success_message = "Data Wali & Saksi berhasil diperbarui!";
                        header("Location: dokumen.php"); // Redirect ke halaman dokumen
                        exit;
                    } else {
                        $error = "❌ Gagal memperbarui data: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = "Gagal menyiapkan statement update: " . $koneksi->error;
                }
            } elseif ($action === 'insert_wali_saksi') {
                $sql = "INSERT INTO wali_saksi (
                                user_id, nama_wali, jenis_kelamin_wali, ayah_wali, nik_wali, umur_wali,
                                tanggal_wali, tempat_wali, warga_wali, negara_wali, paspor_wali,
                                pekerjaan_wali, hp_wali, agama_wali, hubungan_wali, status_wali,
                                alasan_wali, alamat_wali,
                                nama_saksi_istri, jenis_kelamin_saksi_istri, nik_saksi_istri,
                                tanggal_saksi_istri, tempat_saksi_istri, pekerjaan_saksi_istri,
                                kewarganegaraan_saksi_istri, agama_saksi_istri, alamat_saksi_istri,
                                nama_saksi_suami, jenis_kelamin_saksi_suami, nik_saksi_suami,
                                tanggal_saksi_suami, tempat_saksi_suami, pekerjaan_saksi_suami,
                                kewarganegaraan_saksi_suami, agama_saksi_suami, alamat_saksi_suami
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $koneksi->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param(
                        "isssssssssssssssssssssssssssssssssss",
                        $user_id, $nama_wali, $jenis_kelamin_wali, $ayah_wali, $nik_wali, $umur_wali,
                        $tanggal_wali, $tempat_wali, $warga_wali, $negara_wali, $paspor_wali,
                        $pekerjaan_wali, $hp_wali, $agama_wali, $hubungan_wali, $status_wali,
                        $alasan_wali, $alamat_wali,
                        $nama_saksi_istri, $jenis_kelamin_saksi_istri, $nik_saksi_istri,
                        $tanggal_saksi_istri, $tempat_saksi_istri, $pekerjaan_saksi_istri,
                        $kewarganegaraan_saksi_istri, $agama_saksi_istri, $alamat_saksi_istri,
                        $nama_saksi_suami, $jenis_kelamin_saksi_suami, $nik_saksi_suami,
                        $tanggal_saksi_suami, $tempat_saksi_suami, $pekerjaan_saksi_suami,
                        $kewarganegaraan_saksi_suami, $agama_saksi_suami, $alamat_saksi_suami
                    );
                    if ($stmt->execute()) {
                        $success_message = "Data Wali & Saksi berhasil disimpan!";
                        header("Location: dokumen.php");
                        exit;
                    } else {
                        $error = "❌ Gagal menyimpan data: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = "Gagal menyiapkan statement insert: " . $koneksi->error;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wali & Saksi Nikah - Pendaftaran Nikah Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Hapus atau ganti link ke style.css jika Anda ingin mengintegrasikan CSS langsung di sini -->
    <!-- <link rel="stylesheet" href="../css/style.css"> -->
    <style>
        body {
            background: linear-gradient(to bottom right, #f0fdfa, #d1fae5);
            font-family: 'Segoe UI', sans-serif;
        }
        .step-nav .nav-link {
            border-radius: 25px;
            font-weight: 500;
            padding: 8px 20px;
            margin: 0 5px;
            white-space: nowrap;
        }
        .step-nav .nav-link.active {
            background-color: #16a34a !important;
            color: white !important;
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.3);
        }
        .step-nav .nav-link.text-success {
            border-color: #16a34a !important;
            color: #16a34a !important;
            background-color: white;
        }
        .form-container {
            background-color: #fff;
            border-radius: 15px; /* Lebih bulat */
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05); /* Shadow lebih lembut */
            margin-top: 20px;
        }
        .form-label {
            font-weight: 600;
            color: #065f46;
        }
        .btn-next {
            background-color: #16a34a;
            color: white;
            font-weight: 600;
            border-radius: 25px;
            padding: 10px 25px;
            transition: background-color 0.3s ease;
        }
        .btn-next:hover {
            background-color: #15803d;
        }
        .form-title {
            font-weight: bold;
            color: #065f46;
        }
        .nav-tabs .nav-link.active {
            background-color: #16a34a;
            color: #fff !important;
        }
        .nav-tabs .nav-link {
            color: #065f46;
            font-weight: 500;
        }
        .alert-info-fixed {
            position: sticky; /* Atau fixed */
            top: 20px;
            z-index: 1000;
            width: 90%;
            margin: 0 auto;
            text-align: center;
        }
        /* Style untuk input yang terkunci (read-only/disabled) */
        input[readonly], select[disabled], textarea[readonly],
        input:disabled, select:disabled, textarea:disabled {
            background-color: #e9ecef; /* Lighter background for read-only fields */
            cursor: not-allowed; /* Menunjukkan tidak bisa diklik */
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="text-center mb-4">
            <h3 class="form-title">Form Daftar Nikah Online</h3>
            <p class="text-muted">Silakan isi data Wali & Saksi Nikah</p>
        </div>

        <ul class="nav justify-content-center mb-4 step-nav flex-wrap">
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Jadwal & Lokasi</a></li>
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Suami</a></li>
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Istri</a></li>
            <li class="nav-item"><a class="nav-link active bg-success text-white" href="wali_saksi.php">Wali & Saksi Nikah</a></li>
            <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Upload Dokumen</a></li>
            <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Cek Dokumen</a></li>
        </ul>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($is_form_locked): ?>
            <div class="alert alert-info alert-info-fixed" role="alert">
                <i class="bi bi-info-circle-fill"></i> Data pendaftaran Anda sudah **difinalisasi** dan tidak dapat diubah. Anda hanya dapat melihatnya.
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" id="formWaliSaksi"> <!-- Tambahkan ID form -->
                <input type="hidden" name="active_tab" id="active_tab" value="<?= htmlspecialchars($active_tab) ?>">

                <ul class="nav nav-tabs mb-4" id="tabForm" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?= $active_tab == 'wali' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#wali" type="button">Wali Nikah</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= $active_tab == 'saksi_istri' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#saksi_istri" type="button">Saksi Calon Istri</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= $active_tab == 'saksi_suami' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#saksi_suami" type="button">Saksi Calon Suami</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade <?= $active_tab == 'wali' ? 'show active' : '' ?>" id="wali">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Wali <span class="text-danger">*</span></label>
                                <input type="text" name="nama_wali" class="form-control" value="<?= htmlspecialchars($data_wali_saksi['nama_wali'] ?? '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <input type="text" name="jenis_kelamin_wali" class="form-control" value="Laki-Laki" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ayah Wali <span class="text-danger">*</span></label>
                                <input type="text" name="ayah_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['ayah_wali']) ? $data_wali_saksi['ayah_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['nik_wali']) ? $data_wali_saksi['nik_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Umur <span class="text-danger">*</span></label>
                                <input type="number" name="umur_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['umur_wali']) ? $data_wali_saksi['umur_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tanggal_wali']) ? $data_wali_saksi['tanggal_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tempat_wali']) ? $data_wali_saksi['tempat_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara <span class="text-danger">*</span></label>
                                <select name="warga_wali" class="form-select" required <?= $is_form_locked ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="1. WNI" <?= (cleanDropdownValue(isset($data_wali_saksi['warga_wali']) ? $data_wali_saksi['warga_wali'] : '') == 'WNI') ? 'selected' : '' ?>>1. WNI</option>
                                    <option value="2. WNA" <?= (cleanDropdownValue(isset($data_wali_saksi['warga_wali']) ? $data_wali_saksi['warga_wali'] : '') == 'WNA') ? 'selected' : '' ?>>2. WNA</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal <span class="text-danger">*</span></label>
                                <input type="text" name="negara_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['negara_wali']) ? $data_wali_saksi['negara_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['paspor_wali']) ? $data_wali_saksi['paspor_wali'] : '') ?>" <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['pekerjaan_wali']) ? $data_wali_saksi['pekerjaan_wali'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Hp</label>
                                <input type="text" name="hp_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['hp_wali']) ? $data_wali_saksi['hp_wali'] : '') ?>" <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <input type="text" name="agama_wali" class="form-control" value="Islam" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Hubungan Wali <span class="text-danger">*</span></label>
                                <select name="hubungan_wali" class="form-select" required <?= $is_form_locked ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="Ayah Kandung" <?= (isset($data_wali_saksi['hubungan_wali']) ? $data_wali_saksi['hubungan_wali'] : '') == 'Ayah Kandung' ? 'selected' : '' ?>>Ayah Kandung</option>
                                    <option value="Saudara Kandung" <?= (isset($data_wali_saksi['hubungan_wali']) ? $data_wali_saksi['hubungan_wali'] : '') == 'Saudara Kandung' ? 'selected' : '' ?>>Saudara Kandung</option>
                                    <option value="Paman" <?= (isset($data_wali_saksi['hubungan_wali']) ? $data_wali_saksi['hubungan_wali'] : '') == 'Paman' ? 'selected' : '' ?>>Paman</option>
                                    <option value="Kakek" <?= (isset($data_wali_saksi['hubungan_wali']) ? $data_wali_saksi['hubungan_wali'] : '') == 'Kakek' ? 'selected' : '' ?>>Kakek</option>
                                    <option value="Lainnya" <?= (isset($data_wali_saksi['hubungan_wali']) ? $data_wali_saksi['hubungan_wali'] : '') == 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status Wali <span class="text-danger">*</span></label>
                                <select name="status_wali" class="form-select" id="status_wali" required <?= $is_form_locked ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="wali nasab" <?= (isset($data_wali_saksi['status_wali']) ? $data_wali_saksi['status_wali'] : '') == 'wali nasab' ? 'selected' : '' ?>>Wali Nasab</option>
                                    <option value="wali hakim" <?= (isset($data_wali_saksi['status_wali']) ? $data_wali_saksi['status_wali'] : '') == 'wali hakim' ? 'selected' : '' ?>>Wali Hakim</option>
                                </select>
                            </div>
                            <div class="col-md-6" id="alasan_wali_container" style="<?= ((isset($data_wali_saksi['status_wali']) ? $data_wali_saksi['status_wali'] : '') == 'wali hakim') ? '' : 'display:none;' ?>">
                                <label class="form-label">Sebab Wali Hakim <span class="text-danger">*</span></label>
                                <input type="text" name="alasan_wali" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['alasan_wali']) ? $data_wali_saksi['alasan_wali'] : '') ?>" <?= ((isset($data_wali_saksi['status_wali']) ? $data_wali_saksi['status_wali'] : '') == 'wali hakim') ? 'required' : '' ?> <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_wali" class="form-control" rows="1" required <?= $is_form_locked ? 'disabled' : '' ?>><?= htmlspecialchars(isset($data_wali_saksi['alamat_wali']) ? $data_wali_saksi['alamat_wali'] : '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'saksi_istri' ? 'show active' : '' ?>" id="saksi_istri">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Saksi Istri <span class="text-danger">*</span></label>
                                <input type="text" name="nama_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['nama_saksi_istri']) ? $data_wali_saksi['nama_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="jenis_kelamin_saksi_istri" class="form-select" required <?= $is_form_locked ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="Laki-Laki" <?= (strtolower(cleanDropdownValue(isset($data_wali_saksi['jenis_kelamin_saksi_istri']) ? $data_wali_saksi['jenis_kelamin_saksi_istri'] : '')) == 'laki-laki') ? 'selected' : '' ?>>Laki-Laki</option>
                                    <option value="Perempuan" <?= (strtolower(cleanDropdownValue(isset($data_wali_saksi['jenis_kelamin_saksi_istri']) ? $data_wali_saksi['jenis_kelamin_saksi_istri'] : '')) == 'perempuan') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['nik_saksi_istri']) ? $data_wali_saksi['nik_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tanggal_saksi_istri']) ? $data_wali_saksi['tanggal_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tempat_saksi_istri']) ? $data_wali_saksi['tempat_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['pekerjaan_saksi_istri']) ? $data_wali_saksi['pekerjaan_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kewarganegaraan <span class="text-danger">*</span></label>
                                <input type="text" name="kewarganegaraan_saksi_istri" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['kewarganegaraan_saksi_istri']) ? $data_wali_saksi['kewarganegaraan_saksi_istri'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <input type="text" name="agama_saksi_istri" class="form-control" value="Islam" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_saksi_istri" class="form-control" rows="1" required <?= $is_form_locked ? 'disabled' : '' ?>><?= htmlspecialchars(isset($data_wali_saksi['alamat_saksi_istri']) ? $data_wali_saksi['alamat_saksi_istri'] : '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'saksi_suami' ? 'show active' : '' ?>" id="saksi_suami">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Saksi Suami <span class="text-danger">*</span></label>
                                <input type="text" name="nama_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['nama_saksi_suami']) ? $data_wali_saksi['nama_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="jenis_kelamin_saksi_suami" class="form-select" required <?= $is_form_locked ? 'disabled' : '' ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="Laki-Laki" <?= (strtolower(cleanDropdownValue(isset($data_wali_saksi['jenis_kelamin_saksi_suami']) ? $data_wali_saksi['jenis_kelamin_saksi_suami'] : '')) == 'laki-laki') ? 'selected' : '' ?>>Laki-Laki</option>
                                    <option value="Perempuan" <?= (strtolower(cleanDropdownValue(isset($data_wali_saksi['jenis_kelamin_saksi_suami']) ? $data_wali_saksi['jenis_kelamin_saksi_suami'] : '')) == 'perempuan') ? 'selected' : ''?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['nik_saksi_suami']) ? $data_wali_saksi['nik_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tanggal_saksi_suami']) ? $data_wali_saksi['tanggal_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['tempat_saksi_suami']) ? $data_wali_saksi['tempat_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['pekerjaan_saksi_suami']) ? $data_wali_saksi['pekerjaan_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kewarganegaraan <span class="text-danger">*</span></label>
                                <input type="text" name="kewarganegaraan_saksi_suami" class="form-control" value="<?= htmlspecialchars(isset($data_wali_saksi['kewarganegaraan_saksi_suami']) ? $data_wali_saksi['kewarganegaraan_saksi_suami'] : '') ?>" required <?= $is_form_locked ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <input type="text" name="agama_saksi_suami" class="form-control" value="Islam" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_saksi_suami" class="form-control" rows="1" required <?= $is_form_locked ? 'disabled' : '' ?>><?= htmlspecialchars(isset($data_wali_saksi['alamat_saksi_suami']) ? $data_wali_saksi['alamat_saksi_suami'] : '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="calon_istri.php" class="btn btn-next px-4">
                        <i class="bi bi-arrow-left-circle-fill me-2"></i> Sebelumnya
                    </a>

                    <?php if (!$is_form_locked): // Tampilkan tombol simpan/update HANYA jika form TIDAK terkunci ?>
                        <?php if ($data_sudah_ada): ?>
                            <button type="submit" name="action" value="update_wali_saksi" class="btn btn-next px-4">
                                Update & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="insert_wali_saksi" class="btn btn-next px-4">
                                Simpan & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php endif; ?>
                    <?php else: // Jika form tidak bisa diedit (sudah difinalisasi) ?>
                        <a href="dokumen.php" class="btn btn-next px-4">
                            Lanjut ke Upload Dokumen <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // Ambil status kunci dari PHP
            const isFormLocked = <?= json_encode($is_form_locked) ?>;
            
            const statusWaliSelect = document.getElementById('status_wali');
            const alasanWaliContainer = document.getElementById('alasan_wali_container');
            const alasanWaliInput = alasanWaliContainer.querySelector('input[name="alasan_wali"]');
            const activeTabInput = document.getElementById('active_tab');
            const tabButtons = document.querySelectorAll('#tabForm button[data-bs-toggle="tab"]');
            const formElements = document.querySelectorAll('#formWaliSaksi input, #formWaliSaksi select, #formWaliSaksi textarea'); // Ambil semua elemen form

            /**
             * Mengatur atribut disabled pada elemen form dan tombol tab
             * berdasarkan status penguncian.
             * Menggunakan 'disabled' untuk input, select, textarea agar tidak bisa diinteraksi.
             * @param {boolean} lock - True untuk mengunci, false untuk membuka.
             */
            function setFormElementsLocked(lock) {
                formElements.forEach(element => {
                    // Kecuali hidden input active_tab
                    if (element.id === 'active_tab') return;

                    if (lock) {
                        element.setAttribute('disabled', 'disabled');
                        // Simpan status required asli sebelum dihapus
                        if (element.hasAttribute('required')) {
                            element.dataset.originalRequired = 'true';
                            element.removeAttribute('required');
                        }
                    } else {
                        element.removeAttribute('disabled');
                        // Kembalikan atribut 'required' jika sebelumnya ada
                        if (element.dataset.originalRequired === 'true') {
                            element.setAttribute('required', 'required');
                        }
                    }
                });

                // Kunci tombol submit/update
                const submitButton = document.querySelector('#formWaliSaksi button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = lock;
                }
                // Catatan: Tombol tab (tabButtons) TIDAK akan dinonaktifkan di sini
                // agar pengguna tetap bisa melihat semua tab saat form terkunci.
            }

            // Terapkan status penguncian saat halaman dimuat
            setFormElementsLocked(isFormLocked);

            /**
             * Mengaktifkan/menonaktifkan field "Sebab Wali Hakim" berdasarkan pilihan "Status Wali".
             * Fungsi ini akan diabaikan jika formulir terkunci.
             */
            function toggleAlasanWali() {
                if (isFormLocked) { // Hentikan fungsi jika form terkunci
                    return; 
                }

                if (statusWaliSelect.value === 'wali hakim') {
                    alasanWaliContainer.style.display = 'block';
                    alasanWaliInput.setAttribute('required', 'required');
                    alasanWaliInput.removeAttribute('disabled'); // Pastikan tidak disabled jika diaktifkan
                } else {
                    alasanWaliContainer.style.display = 'none';
                    alasanWaliInput.removeAttribute('required');
                    alasanWaliInput.value = ''; // Kosongkan nilai jika disembunyikan
                    alasanWaliInput.setAttribute('disabled', 'disabled'); // Pastikan disabled jika disembunyikan
                }
            }

            // Jalankan fungsi saat halaman dimuat untuk menyesuaikan tampilan awal
            toggleAlasanWali();

            // Dengarkan perubahan pada dropdown status_wali
            statusWaliSelect.addEventListener('change', toggleAlasanWali);
            
            // Perbarui hidden input active_tab saat tab berubah
            tabButtons.forEach(button => {
                button.addEventListener('shown.bs.tab', function (event) {
                    activeTabInput.value = event.target.getAttribute('data-bs-target').substring(1);
                });
            });

            // Aktifkan tab yang benar saat halaman dimuat berdasarkan nilai PHP
            const triggerTab = document.querySelector(`#tabForm button[data-bs-target="#${activeTabInput.value}"]`);
            if (triggerTab) {
                new bootstrap.Tab(triggerTab).show();
            }
        });
    </script>
</body>
</html>
