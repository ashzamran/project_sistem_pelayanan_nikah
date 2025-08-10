<?php
session_start();
include('../inc/koneksi.php'); // Pastikan path ke koneksi.php sudah benar

$user_id = $_SESSION['user_id'] ?? null;
$success_message = '';
$error = '';
$active_tab = 'suami'; // Default tab aktif
$data_suami = []; // Inisialisasi array kosong untuk data

// Variabel untuk mengontrol editability form
$is_form_editable = true;
$user_registration_status = 'draft'; // Default status pendaftaran user

// Pastikan user sudah login
if (!$user_id) {
    header("Location: ../login.php"); // Arahkan ke halaman login jika belum
    exit;
}

// --- Ambil status_pendaftaran dari tabel users ---
// Ini adalah penentu utama apakah form bisa diedit atau tidak
$stmt_user_status = $koneksi->prepare("SELECT status_pendaftaran FROM users WHERE id = ? LIMIT 1");
if ($stmt_user_status) {
    $stmt_user_status->bind_param("i", $user_id);
    $stmt_user_status->execute();
    $result_user_status = $stmt_user_status->get_result();
    if ($row_user_status = $result_user_status->fetch_assoc()) {
        $user_registration_status = $row_user_status['status_pendaftaran'];
    }
    $stmt_user_status->close();
}

// Jika status pendaftaran user sudah 'finalized', maka form tidak bisa diedit
if ($user_registration_status === 'finalized') {
    $is_form_editable = false;
}


// Cek apakah data calon suami sudah ada di database
$data_sudah_ada = false;
if ($user_id) {
    $cek_stmt = $koneksi->prepare("SELECT * FROM calon_suami WHERE user_id = ?");
    $cek_stmt->bind_param("i", $user_id);
    $cek_stmt->execute();
    $result = $cek_stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $data_suami = $result->fetch_assoc();
        $data_sudah_ada = true;
    }
    $cek_stmt->close();
}

// Jika POST request (untuk menyimpan atau mengupdate) DAN form masih bisa diedit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_form_editable) {
    // Ambil semua data dari $_POST, gunakan null coalescing operator dan sanitasi HTML
    $nama_suami = htmlspecialchars($_POST['nama_suami'] ?? '');
    $bin_suami = htmlspecialchars($_POST['bin_suami'] ?? '');
    $nik_suami = htmlspecialchars($_POST['nik_suami'] ?? '');
    $email_suami = htmlspecialchars($_POST['email_suami'] ?? '');
    $hp_suami = htmlspecialchars($_POST['hp_suami'] ?? '');
    $tempat_lahir_suami = htmlspecialchars($_POST['tempat_lahir_suami'] ?? '');
    $tgl_lahir_suami = htmlspecialchars($_POST['tgl_lahir_suami'] ?? '');
    $umur_suami = htmlspecialchars($_POST['umur_suami'] ?? '');
    $status_suami = htmlspecialchars($_POST['status_suami'] ?? '');
    $warga_suami = htmlspecialchars($_POST['warga_suami'] ?? '');
    $negara_suami = htmlspecialchars($_POST['negara_suami'] ?? '');
    $paspor_suami = htmlspecialchars($_POST['paspor_suami'] ?? ''); // TIDAK WAJIB
    $agama_suami = htmlspecialchars($_POST['agama_suami'] ?? '');
    $pekerjaan_suami = htmlspecialchars($_POST['pekerjaan_suami'] ?? '');
    $pendidikan_suami = htmlspecialchars($_POST['pendidikan_suami'] ?? '');
    $alamat_suami = htmlspecialchars($_POST['alamat_suami'] ?? '');

    $ayah_meninggal = isset($_POST['ayah_meninggal']) ? 1 : 0;
    // Jika ayah meninggal, field selain nama akan dikosongkan saat di PHP
    $nama_ayah = htmlspecialchars($_POST['nama_ayah'] ?? ''); // Nama Ayah tetap wajib diisi
    $nik_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['nik_ayah'] ?? '');
    $tempat_lahir_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['tempat_lahir_ayah'] ?? '');
    $tgl_lahir_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['tgl_lahir_ayah'] ?? '');
    $warga_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['warga_ayah'] ?? '');
    $negara_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['negara_ayah'] ?? '');
    $paspor_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['paspor_ayah'] ?? '');
    $agama_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['agama_ayah'] ?? '');
    $pekerjaan_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['pekerjaan_ayah'] ?? '');
    $alamat_ayah = ($ayah_meninggal == 1) ? '' : htmlspecialchars($_POST['alamat_ayah'] ?? '');

    $ibu_meninggal = isset($_POST['ibu_meninggal']) ? 1 : 0;
    // Jika ibu meninggal, field selain nama akan dikosongkan saat di PHP
    $nama_ibu = htmlspecialchars($_POST['nama_ibu'] ?? ''); // Nama Ibu tetap wajib diisi
    $nik_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['nik_ibu'] ?? '');
    $tempat_lahir_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['tempat_lahir_ibu'] ?? '');
    $tgl_lahir_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['tgl_lahir_ibu'] ?? '');
    $warga_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['warga_ibu'] ?? '');
    $negara_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['negara_ibu'] ?? '');
    $paspor_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['paspor_ibu'] ?? '');
    $agama_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['agama_ibu'] ?? '');
    $pekerjaan_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['pekerjaan_ibu'] ?? '');
    $alamat_ibu = ($ibu_meninggal == 1) ? '' : htmlspecialchars($_POST['alamat_ibu'] ?? '');

    // Validasi SISI SERVER
    $form_valid = true;

    // Validasi data Suami
    if (empty($nama_suami) || empty($bin_suami) || empty($nik_suami) || empty($email_suami) || empty($hp_suami) ||
        empty($tempat_lahir_suami) || empty($tgl_lahir_suami) || empty($umur_suami) || empty($status_suami) ||
        empty($warga_suami) || empty($negara_suami) || empty($agama_suami) || empty($pekerjaan_suami) ||
        empty($pendidikan_suami) || empty($alamat_suami)) {
        $error = "Data Calon Suami (Suami) belum lengkap. Mohon isi semua kolom yang bertanda (*).";
        $form_valid = false;
        $active_tab = 'suami';
    }

    // Validasi data Ayah Suami (hanya nama jika ayah meninggal, semua jika tidak)
    if ($form_valid) { // Pastikan tab suami sudah valid
        if ($ayah_meninggal == 1) {
            if (empty($nama_ayah)) {
                $error = "Data Calon Suami (Ayah Suami) belum lengkap. Jika Ayah telah meninggal, Nama Ayah tetap wajib diisi.";
                $form_valid = false;
                $active_tab = 'ayah';
            }
        } else { // Ayah tidak meninggal, semua wajib diisi
            if (empty($nama_ayah) || empty($nik_ayah) || empty($tempat_lahir_ayah) || empty($tgl_lahir_ayah) ||
                empty($warga_ayah) || empty($negara_ayah) || empty($agama_ayah) || empty($pekerjaan_ayah) ||
                empty($alamat_ayah)) {
                $error = "Data Calon Suami (Ayah Suami) belum lengkap. Mohon isi semua kolom yang bertanda (*).";
                $form_valid = false;
                $active_tab = 'ayah';
            }
        }
    }

    // Validasi data Ibu Suami (hanya nama jika ibu meninggal, semua jika tidak)
    if ($form_valid) { // Pastikan tab suami dan ayah sudah valid
        if ($ibu_meninggal == 1) {
            if (empty($nama_ibu)) {
                $error = "Data Calon Suami (Ibu Suami) belum lengkap. Jika Ibu telah meninggal, Nama Ibu tetap wajib diisi.";
                $form_valid = false;
                $active_tab = 'ibu';
            }
        } else { // Ibu tidak meninggal, semua wajib diisi
            if (empty($nama_ibu) || empty($nik_ibu) || empty($tempat_lahir_ibu) || empty($tgl_lahir_ibu) ||
                empty($warga_ibu) || empty($negara_ibu) || empty($agama_ibu) || empty($pekerjaan_ibu) ||
                empty($alamat_ibu)) {
                $error = "Data Calon Suami (Ibu Suami) belum lengkap. Mohon isi semua kolom yang bertanda (*).";
                $form_valid = false;
                $active_tab = 'ibu';
            }
        }
    }

    // Jika validasi sukses, lakukan INSERT atau UPDATE
    if ($form_valid) {
        // Simpan data POST ke $data_suami agar form menampilkan data terbaru jika update
        $data_suami = $_POST;
        $data_suami['ayah_meninggal'] = $ayah_meninggal;
        $data_suami['ibu_meninggal'] = $ibu_meninggal;
        // Sesuaikan kembali nilai field yang harusnya kosong saat meninggal untuk ditampilkan di form
        if ($ayah_meninggal == 1) {
            $data_suami['nik_ayah'] = '';
            $data_suami['tempat_lahir_ayah'] = '';
            $data_suami['tgl_lahir_ayah'] = '';
            $data_suami['warga_ayah'] = '';
            $data_suami['negara_ayah'] = '';
            $data_suami['paspor_ayah'] = '';
            $data_suami['agama_ayah'] = '';
            $data_suami['pekerjaan_ayah'] = '';
            $data_suami['alamat_ayah'] = '';
        }
        if ($ibu_meninggal == 1) {
            $data_suami['nik_ibu'] = '';
            $data_suami['tempat_lahir_ibu'] = '';
            $data_suami['tgl_lahir_ibu'] = '';
            $data_suami['warga_ibu'] = '';
            $data_suami['negara_ibu'] = '';
            $data_suami['paspor_ibu'] = '';
            $data_suami['agama_ibu'] = '';
            $data_suami['pekerjaan_ibu'] = '';
            $data_suami['alamat_ibu'] = '';
        }


        if ($data_sudah_ada) { // Jika data sudah ada, lakukan UPDATE
            $stmt = $koneksi->prepare("
                UPDATE calon_suami SET
                    nama_suami = ?, bin_suami = ?, nik_suami = ?, email_suami = ?, hp_suami = ?,
                    tempat_lahir_suami = ?, tgl_lahir_suami = ?, umur_suami = ?, status_suami = ?,
                    warga_suami = ?, negara_suami = ?, paspor_suami = ?, agama_suami = ?, pekerjaan_suami = ?,
                    pendidikan_suami = ?, alamat_suami = ?,
                    ayah_meninggal = ?, nama_ayah = ?, nik_ayah = ?, tempat_lahir_ayah = ?, tgl_lahir_ayah = ?,
                    warga_ayah = ?, negara_ayah = ?, paspor_ayah = ?, agama_ayah = ?, pekerjaan_ayah = ?,
                    alamat_ayah = ?,
                    ibu_meninggal = ?, nama_ibu = ?, nik_ibu = ?, tempat_lahir_ibu = ?, tgl_lahir_ibu = ?,
                    warga_ibu = ?, negara_ibu = ?, paspor_ibu = ?, agama_ibu = ?, pekerjaan_ibu = ?,
                    alamat_ibu = ?
                WHERE user_id = ?
            ");

            if (!$stmt) {
                $error = "Prepare UPDATE gagal: " . $koneksi->error;
            } else {
                $stmt->bind_param(
                    "ssssssssssssssssissssssssssissssssssssi",
                    $nama_suami, $bin_suami, $nik_suami, $email_suami, $hp_suami,
                    $tempat_lahir_suami, $tgl_lahir_suami, $umur_suami, $status_suami,
                    $warga_suami, $negara_suami, $paspor_suami, $agama_suami,
                    $pekerjaan_suami, $pendidikan_suami, $alamat_suami,
                    $ayah_meninggal, $nama_ayah, $nik_ayah,
                    $tempat_lahir_ayah, $tgl_lahir_ayah, $warga_ayah, $negara_ayah,
                    $paspor_ayah, $agama_ayah, $pekerjaan_ayah, $alamat_ayah,
                    $ibu_meninggal, $nama_ibu, $nik_ibu,
                    $tempat_lahir_ibu, $tgl_lahir_ibu, $warga_ibu, $negara_ibu,
                    $paspor_ibu, $agama_ibu, $pekerjaan_ibu, $alamat_ibu,
                    $user_id
                );

                if ($stmt->execute()) {
                    header("Location: calon_istri.php"); // Redirect ke form berikutnya
                    exit;
                } else {
                    $error = "❌ Gagal memperbarui data: " . $stmt->error;
                }
                $stmt->close();
            }
        } else { // Jika data belum ada, lakukan INSERT
            $stmt = $koneksi->prepare("
                INSERT INTO calon_suami (
                    user_id, nama_suami, bin_suami, nik_suami, email_suami, hp_suami, tempat_lahir_suami, tgl_lahir_suami,
                    umur_suami, status_suami, warga_suami, negara_suami, paspor_suami, agama_suami, pekerjaan_suami,
                    pendidikan_suami, alamat_suami,
                    ayah_meninggal, nama_ayah, nik_ayah, tempat_lahir_ayah, tgl_lahir_ayah, warga_ayah, negara_ayah,
                    paspor_ayah, agama_ayah, pekerjaan_ayah, alamat_ayah,
                    ibu_meninggal, nama_ibu, nik_ibu, tempat_lahir_ibu, tgl_lahir_ibu, warga_ibu, negara_ibu,
                    paspor_ibu, agama_ibu, pekerjaan_ibu, alamat_ibu
                ) VALUES (
                    ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,?
                )
            ");

            if (!$stmt) {
                $error = "Prepare INSERT gagal: " . $koneksi->error;
            } else {
                $stmt->bind_param(
                    "issssssssssssssssissssssssssissssssssss",
                    $user_id,
                    $nama_suami, $bin_suami, $nik_suami, $email_suami, $hp_suami,
                    $tempat_lahir_suami, $tgl_lahir_suami, $umur_suami, $status_suami,
                    $warga_suami, $negara_suami, $paspor_suami, $agama_suami,
                    $pekerjaan_suami, $pendidikan_suami, $alamat_suami,
                    $ayah_meninggal, $nama_ayah, $nik_ayah,
                    $tempat_lahir_ayah, $tgl_lahir_ayah, $warga_ayah, $negara_ayah,
                    $paspor_ayah, $agama_ayah, $pekerjaan_ayah, $alamat_ayah,
                    $ibu_meninggal, $nama_ibu, $nik_ibu,
                    $tempat_lahir_ibu, $tgl_lahir_ibu, $warga_ibu, $negara_ibu,
                    $paspor_ibu, $agama_ibu, $pekerjaan_ibu, $alamat_ibu
                );

                if ($stmt->execute()) {
                    header("Location: calon_istri.php");
                    exit;
                } else {
                    $error = "❌ Gagal menyimpan data: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}
$koneksi->close(); // Tutup koneksi database
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Calon Suami</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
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
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="text-center mb-4">
            <h3 class="form-title">Form Daftar Nikah Online</h3>
            <p class="text-muted">Silakan isi data calon suami</p>
        </div>

        <ul class="nav justify-content-center mb-4 step-nav flex-wrap">
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Jadwal & Lokasi</a></li>
            <li class="nav-item"><a class="nav-link active bg-success text-white" href="calon_suami.php">Calon Suami</a></li>
            <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Calon Istri</a></li>
            <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Wali & Saksi Nikah</a></li>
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

        <?php if (!$is_form_editable): ?>
            <div class="alert alert-info alert-info-fixed" role="alert">
                <i class="bi bi-info-circle-fill"></i> Data pendaftaran Anda sudah **difinalisasi** dan tidak dapat diubah. Anda hanya dapat melihatnya.
            </div>
        <?php endif; ?>

        <div class="form-container">
            <ul class="nav nav-tabs mb-3" id="tabSuami" role="tablist">
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'suami' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#suami" type="button" role="tab">Suami</button></li>
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'ayah' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#ayah" type="button" role="tab">Ayah Suami</button></li>
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'ibu' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#ibu" type="button" role="tab">Ibu Suami</button></li>
            </ul>

            <form action="" method="POST" id="formCalonSuami">
                <div class="tab-content">
                    <div class="tab-pane fade <?= $active_tab == 'suami' ? 'show active' : '' ?>" id="suami" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama <span class="text-danger">*</span></label>
                                <input type="text" name="nama_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['nama_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Bin <span class="text-danger">*</span></label>
                                <input type="text" name="bin_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['bin_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['nik_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['email_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. HP <span class="text-danger">*</span></label>
                                <input type="text" name="hp_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['hp_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['tempat_lahir_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['tgl_lahir_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Umur<span class="text-danger">*</span></label>
                                <input type="number" name="umur_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['umur_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status_suami" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Status --</option>
                                    <?php
                                    $status_options = ['Belum Kawin', 'Sudah Kawin', 'Cerai Hidup', 'Cerai Mati'];
                                    foreach ($status_options as $opt) {
                                        $selected = ($data_suami['status_suami'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_suami" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options as $opt) {
                                        $selected = ($data_suami['warga_suami'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal <span class="text-danger">*</span></label>
                                <input type="text" name="negara_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['negara_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_suami" class="form-control" value="<?= htmlspecialchars($data_suami['paspor_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <input type="text" name="agama_suami" class="form-control" value="Islam" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_suami" class="form-control" required value="<?= htmlspecialchars($data_suami['pekerjaan_suami'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pendidikan Terakhir <span class="text-danger">*</span></label>
                                <select name="pendidikan_suami" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Pendidikan --</option>
                                    <?php
                                    $pendidikan = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];
                                    foreach ($pendidikan as $opt) {
                                        $selected = ($data_suami['pendidikan_suami'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_suami" class="form-control" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_suami['alamat_suami'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'ayah' ? 'show active' : '' ?>" id="ayah" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="ayahMeninggal" name="ayah_meninggal" value="1" <?= ($data_suami['ayah_meninggal'] ?? 0) == 1 ? 'checked' : '' ?> <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <label class="form-check-label" for="ayahMeninggal">Jika Ayah Telah Meninggal</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ayah <span class="text-danger">*</span></label>
                                <input type="text" name="nama_ayah" class="form-control" required value="<?= htmlspecialchars($data_suami['nama_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_ayah" class="form-control ayah-field" required value="<?= htmlspecialchars($data_suami['nik_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_ayah" class="form-control ayah-field" required value="<?= htmlspecialchars($data_suami['tempat_lahir_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_ayah" class="form-control ayah-field" required value="<?= htmlspecialchars($data_suami['tgl_lahir_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_ayah" class="form-select ayah-field" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options_ayah = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options_ayah as $opt) {
                                        $selected = ($data_suami['warga_ayah'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal <span class="text-danger">*</span></label>
                                <input type="text" name="negara_ayah" class="form-control ayah-field" required value="<?= htmlspecialchars($data_suami['negara_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_ayah" class="form-control ayah-field" value="<?= htmlspecialchars($data_suami['paspor_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <select name="agama_ayah" class="form-select ayah-field" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Agama --</option>
                                    <?php
                                    $agama_options_ayah = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                    foreach ($agama_options_ayah as $opt) {
                                        $selected = ($data_suami['agama_ayah'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_ayah" class="form-control ayah-field" required value="<?= htmlspecialchars($data_suami['pekerjaan_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_ayah" class="form-control ayah-field" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_suami['alamat_ayah'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'ibu' ? 'show active' : '' ?>" id="ibu" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="ibuMeninggal" name="ibu_meninggal" value="1" <?= ($data_suami['ibu_meninggal'] ?? 0) == 1 ? 'checked' : '' ?> <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <label class="form-check-label" for="ibuMeninggal">Jika Ibu Telah Meninggal</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ibu <span class="text-danger">*</span></label>
                                <input type="text" name="nama_ibu" class="form-control" required value="<?= htmlspecialchars($data_suami['nama_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_ibu" class="form-control ibu-field" required value="<?= htmlspecialchars($data_suami['nik_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_ibu" class="form-control ibu-field" required value="<?= htmlspecialchars($data_suami['tempat_lahir_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_ibu" class="form-control ibu-field" required value="<?= htmlspecialchars($data_suami['tgl_lahir_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_ibu" class="form-select ibu-field" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options_ibu = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options_ibu as $opt) {
                                        $selected = ($data_suami['warga_ibu'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal<span class="text-danger">*</span></label>
                                <input type="text" name="negara_ibu" class="form-control ibu-field" required value="<?= htmlspecialchars($data_suami['negara_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_ibu" class="form-control ibu-field" value="<?= htmlspecialchars($data_suami['paspor_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama<span class="text-danger">*</span></label>
                                <select name="agama_ibu" class="form-select ibu-field" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Agama --</option>
                                    <?php
                                    $agama_options_ibu = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                    foreach ($agama_options_ibu as $opt) {
                                        $selected = ($data_suami['agama_ibu'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_ibu" class="form-control ibu-field" required value="<?= htmlspecialchars($data_suami['pekerjaan_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_ibu" class="form-control ibu-field" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_suami['alamat_ibu'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-4">
                    <a href="jadwal.php" class="btn btn-next px-4">
                        <i class="bi bi-arrow-left-circle-fill me-2"></i> Sebelumnya
                    </a>

                    <?php if ($is_form_editable): // Tombol submit untuk insert/update hanya muncul jika form bisa diedit ?>
                        <?php if ($data_sudah_ada): ?>
                            <button type="submit" name="action" value="update_suami" class="btn btn-next px-4">
                                Update & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="insert_suami" class="btn btn-next px-4">
                                Simpan & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php endif; ?>
                    <?php else: // Jika form tidak bisa diedit (sudah difinalisasi) ?>
                        <a href="calon_istri.php" class="btn btn-next px-4">
                            Lanjut ke Data Calon Istri <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Ambil nilai dari PHP untuk menentukan apakah form bisa diedit
    const isFormEditable = <?= json_encode($is_form_editable) ?>;
    const activeTab = "<?= $active_tab ?>";

    // Fungsi untuk mengaktifkan/menonaktifkan field di seluruh form
    // Saya hapus setFormElementsEnabled karena logika disabled PHP sudah cukup kuat
    // dan toggleMeninggalFields akan mengurus sisanya untuk Ayah/Ibu
    // Hanya checkbox ayahMeninggal dan ibuMeninggal yang perlu dinonaktifkan jika form tidak editable
    const ayahMeninggalCheckbox = document.getElementById('ayahMeninggal');
    const ibuMeninggalCheckbox = document.getElementById('ibuMeninggal');
    const submitButton = document.querySelector('#formCalonSuami button[type="submit"]');

    if (!isFormEditable) {
        // Menonaktifkan semua input kecuali jika ada logika khusus
        document.querySelectorAll('#formCalonSuami input, #formCalonSuami select, #formCalonSuami textarea').forEach(el => {
            el.disabled = true;
            el.readOnly = true; // Tambahkan readOnly untuk teks yang tidak bisa diubah
        });
        if (ayahMeninggalCheckbox) ayahMeninggalCheckbox.disabled = true;
        if (ibuMeninggalCheckbox) ibuMeninggalCheckbox.disabled = true;
        if (submitButton) submitButton.disabled = true;
    } else {
        // Logika untuk mengaktifkan/menonaktifkan field berdasarkan checkbox "meninggal"
        const toggleMeninggalFields = (checkboxId, parentId, nameField, otherFieldsClass) => {
            const checkbox = document.getElementById(checkboxId);
            if (!checkbox) return;

            const nameInput = document.querySelector(`input[name="${nameField}"]`);
            const otherInputs = document.querySelectorAll(`.${otherFieldsClass}`);

            const applyToggle = () => {
                if (!isFormEditable) {
                    // Jika form tidak editable, biarkan semua disabled
                    return;
                }

                if (checkbox.checked) {
                    // Jika dicentang (meninggal), hanya nama yang wajib
                    if (nameInput) {
                        nameInput.setAttribute('required', 'required');
                        nameInput.disabled = false;
                        nameInput.readOnly = false;
                    }
                    otherInputs.forEach(input => {
                        // Simpan status required asli sebelum dihapus
                        if (input.hasAttribute('required')) {
                            input.dataset.originalRequired = 'true';
                        }
                        input.removeAttribute('required'); // Hapus required
                        input.disabled = true; // Nonaktifkan field
                        input.readOnly = true; // Buat read-only
                        // Kosongkan nilai field, kecuali untuk select yang perlu di-reset
                        if (input.tagName === 'SELECT') {
                            input.value = ''; // Reset select ke opsi default/kosong
                        } else {
                            input.value = ''; // Kosongkan input teks, tanggal, dll.
                        }
                    });
                } else {
                    // Jika tidak dicentang (masih hidup), semua wajib
                    if (nameInput) {
                        nameInput.setAttribute('required', 'required');
                        nameInput.disabled = false;
                        nameInput.readOnly = false;
                    }
                    otherInputs.forEach(input => {
                        // Kembalikan atribut 'required' jika sebelumnya ada
                        if (input.dataset.originalRequired === 'true') {
                            input.setAttribute('required', 'required');
                        }
                        input.disabled = false; // Aktifkan field
                        input.readOnly = false; // Hapus read-only
                    });
                }
            };

            // Event listener untuk perubahan checkbox
            checkbox.addEventListener("change", applyToggle);

            // Jalankan sekali saat DOMContentLoaded untuk setelan awal berdasarkan PHP
            applyToggle();
        };

        // Panggil fungsi toggle untuk Ayah dan Ibu
        toggleMeninggalFields("ayahMeninggal", "ayah", "nama_ayah", "ayah-field");
        toggleMeninggalFields("ibuMeninggal", "ibu", "nama_ibu", "ibu-field");
    }


    // Menjaga tab aktif setelah POST (jika ada error)
    const tabButton = document.querySelector(`#tabSuami button[data-bs-target="#${activeTab}"]`);
    if (tabButton) new bootstrap.Tab(tabButton).show();
});
</script>
</body>
</html>