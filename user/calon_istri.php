<?php
session_start();
include('../inc/koneksi.php'); // Pastikan path ke koneksi.php sudah benar

$user_id = $_SESSION['user_id'] ?? null;
$success_message = '';
$error = '';
$active_tab = 'istri'; // Default tab aktif untuk calon istri
$data_istri = []; // Inisialisasi array kosong untuk data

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
// Menggunakan kolom 'id' di tabel 'users' sesuai dengan struktur database Anda
$stmt_user_status = $koneksi->prepare("SELECT status_pendaftaran FROM users WHERE id = ? LIMIT 1");
if ($stmt_user_status) {
    $stmt_user_status->bind_param("i", $user_id);
    $stmt_user_status->execute();
    $result_user_status = $stmt_user_status->get_result();
    if ($row_user_status = $result_user_status->fetch_assoc()) {
        $user_registration_status = $row_user_status['status_pendaftaran'];
    }
    $stmt_user_status->close();
} else {
    $error = "Gagal mengambil status pendaftaran user: " . $koneksi->error;
}

// Jika status pendaftaran user sudah 'finalized', maka form tidak bisa diedit
if ($user_registration_status === 'finalized') {
    $is_form_editable = false;
}


// Cek apakah data calon istri sudah ada di database
$data_sudah_ada = false;
if ($user_id) {
    $cek_stmt = $koneksi->prepare("SELECT * FROM calon_istri WHERE user_id = ?");
    if ($cek_stmt === false) {
        die("Prepare SELECT calon_istri gagal: " . $koneksi->error);
    }
    $cek_stmt->bind_param("i", $user_id);
    $cek_stmt->execute();
    $result = $cek_stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $data_istri = $result->fetch_assoc();
        $data_sudah_ada = true;
    }
    $cek_stmt->close();
}

// Jika POST request (untuk menyimpan atau mengupdate) DAN form masih bisa diedit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_form_editable) {
    // Ambil semua data dari $_POST, gunakan null coalescing operator dan sanitasi HTML
    $nama_istri = htmlspecialchars($_POST['nama_istri'] ?? '');
    $binti_istri = htmlspecialchars($_POST['binti_istri'] ?? '');
    $nik_istri = htmlspecialchars($_POST['nik_istri'] ?? '');
    $email_istri = htmlspecialchars($_POST['email_istri'] ?? '');
    $hp_istri = htmlspecialchars($_POST['hp_istri'] ?? '');
    $tempat_lahir_istri = htmlspecialchars($_POST['tempat_lahir_istri'] ?? '');
    $tgl_lahir_istri = htmlspecialchars($_POST['tgl_lahir_istri'] ?? '');
    $umur_istri = (int)($_POST['umur_istri'] ?? 0);
    $status_istri = htmlspecialchars($_POST['status_istri'] ?? '');
    $warga_istri = htmlspecialchars($_POST['warga_istri'] ?? '');
    $negara_istri = htmlspecialchars($_POST['negara_istri'] ?? '');
    $paspor_istri = htmlspecialchars($_POST['paspor_istri'] ?? ''); // TIDAK WAJIB
    $agama_istri = htmlspecialchars($_POST['agama_istri'] ?? '');
    $pekerjaan_istri = htmlspecialchars($_POST['pekerjaan_istri'] ?? '');
    $pendidikan_istri = htmlspecialchars($_POST['pendidikan_istri'] ?? '');
    $alamat_istri = htmlspecialchars($_POST['alamat_istri'] ?? '');

    $ayah_meninggal = isset($_POST['ayah_meninggal']) ? 1 : 0;
    // Jika ayah meninggal, kosongkan nilai field terkait di PHP sebelum validasi/insert
    $nama_ayah = htmlspecialchars($_POST['nama_ayah'] ?? '');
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
    // Jika ibu meninggal, kosongkan nilai field terkait di PHP sebelum validasi/insert
    $nama_ibu = htmlspecialchars($_POST['nama_ibu'] ?? '');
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

    // Validasi data Istri
    $required_fields_istri = [
        'nama_istri', 'binti_istri', 'nik_istri', 'email_istri', 'hp_istri',
        'tempat_lahir_istri', 'tgl_lahir_istri', 'umur_istri', 'status_istri',
        'warga_istri', 'negara_istri', 'agama_istri', 'pekerjaan_istri',
        'pendidikan_istri', 'alamat_istri'
    ];
    foreach ($required_fields_istri as $field) {
        if (empty(${$field})) {
            $error = "Kolom " . str_replace('_istri', '', $field) . " pada tab Istri wajib diisi.";
            $form_valid = false;
            $active_tab = 'istri';
            break;
        }
    }

    // Validasi data Ayah Istri (jika tidak meninggal)
    if ($form_valid) {
        if ($ayah_meninggal == 0) { // Ayah masih hidup, field harus diisi
            $required_fields_ayah = [
                'nama_ayah', 'nik_ayah', 'tempat_lahir_ayah', 'tgl_lahir_ayah',
                'warga_ayah', 'negara_ayah', 'agama_ayah', 'pekerjaan_ayah', 'alamat_ayah'
            ];
            foreach ($required_fields_ayah as $field) {
                if (empty(${$field})) {
                    $error = "Data Ayah Istri belum lengkap. Mohon isi semua kolom yang bertanda (*), atau centang 'Jika Ayah Telah Meninggal'.";
                    $form_valid = false;
                    $active_tab = 'ayah'; // Mengacu pada tab Ayah Istri
                    break;
                }
            }
        } else { // Ayah meninggal, hanya nama_ayah yang wajib diisi
            if (empty($nama_ayah)) {
                $error = "Kolom Nama Ayah pada tab Ayah Istri wajib diisi meskipun ayah telah meninggal.";
                $form_valid = false;
                $active_tab = 'ayah';
            }
        }
    }

    // Validasi data Ibu Istri (jika tidak meninggal)
    if ($form_valid) {
        if ($ibu_meninggal == 0) { // Ibu masih hidup, field harus diisi
            $required_fields_ibu = [
                'nama_ibu', 'nik_ibu', 'tempat_lahir_ibu', 'tgl_lahir_ibu',
                'warga_ibu', 'negara_ibu', 'agama_ibu', 'pekerjaan_ibu', 'alamat_ibu'
            ];
            foreach ($required_fields_ibu as $field) {
                if (empty(${$field})) {
                    $error = "Data Ibu Istri belum lengkap. Mohon isi semua kolom yang bertanda (*), atau centang 'Jika Ibu Telah Meninggal'.";
                    $form_valid = false;
                    $active_tab = 'ibu'; // Mengacu pada tab Ibu Istri
                    break;
                }
            }
        } else { // Ibu meninggal, hanya nama_ibu yang wajib diisi
            if (empty($nama_ibu)) {
                $error = "Kolom Nama Ibu pada tab Ibu Istri wajib diisi meskipun ibu telah meninggal.";
                $form_valid = false;
                $active_tab = 'ibu';
            }
        }
    }

    // Jika validasi sukses, lakukan INSERT atau UPDATE
    if ($form_valid) {
        // Simpan data POST ke $data_istri agar form menampilkan data terbaru jika update atau ada error validasi
        $data_istri = $_POST;
        $data_istri['ayah_meninggal'] = $ayah_meninggal;
        $data_istri['ibu_meninggal'] = $ibu_meninggal;
        // Pastikan nilai yang dikosongkan karena "meninggal" juga ikut di-update ke $data_istri
        if ($ayah_meninggal == 1) {
            $data_istri['nik_ayah'] = $nik_ayah;
            $data_istri['tempat_lahir_ayah'] = $tempat_lahir_ayah;
            $data_istri['tgl_lahir_ayah'] = $tgl_lahir_ayah;
            $data_istri['warga_ayah'] = $warga_ayah;
            $data_istri['negara_ayah'] = $negara_ayah;
            $data_istri['paspor_ayah'] = $paspor_ayah;
            $data_istri['agama_ayah'] = $agama_ayah;
            $data_istri['pekerjaan_ayah'] = $pekerjaan_ayah;
            $data_istri['alamat_ayah'] = $alamat_ayah;
        }
        if ($ibu_meninggal == 1) {
            $data_istri['nik_ibu'] = $nik_ibu;
            $data_istri['tempat_lahir_ibu'] = $tempat_lahir_ibu;
            $data_istri['tgl_lahir_ibu'] = $tgl_lahir_ibu;
            $data_istri['warga_ibu'] = $warga_ibu;
            $data_istri['negara_ibu'] = $negara_ibu;
            $data_istri['paspor_ibu'] = $paspor_ibu;
            $data_istri['agama_ibu'] = $agama_ibu;
            $data_istri['pekerjaan_ibu'] = $pekerjaan_ibu;
            $data_istri['alamat_ibu'] = $alamat_ibu;
        }

        if ($data_sudah_ada) { // Jika data sudah ada, lakukan UPDATE
            $sql = "UPDATE calon_istri SET
                                nama_istri = ?, binti_istri = ?, nik_istri = ?, email_istri = ?, hp_istri = ?,
                                tempat_lahir_istri = ?, tgl_lahir_istri = ?, umur_istri = ?, status_istri = ?,
                                warga_istri = ?, negara_istri = ?, paspor_istri = ?, agama_istri = ?, pekerjaan_istri = ?,
                                pendidikan_istri = ?, alamat_istri = ?,
                                ayah_meninggal = ?, nama_ayah = ?, nik_ayah = ?, tempat_lahir_ayah = ?, tgl_lahir_ayah = ?, warga_ayah = ?, negara_ayah = ?,
                                paspor_ayah = ?, agama_ayah = ?, pekerjaan_ayah = ?, alamat_ayah = ?,
                                ibu_meninggal = ?, nama_ibu = ?, nik_ibu = ?, tempat_lahir_ibu = ?, tgl_lahir_ibu = ?, warga_ibu = ?, negara_ibu = ?,
                                paspor_ibu = ?, agama_ibu = ?, pekerjaan_ibu = ?, alamat_ibu = ?
                            WHERE user_id = ?";

            $stmt = $koneksi->prepare($sql);
            if (!$stmt) {
                $error = "Prepare UPDATE gagal: " . $koneksi->error;
            } else {
                $stmt->bind_param(
                    "ssssssssssssssssissssssssssissssssssssi",// 39 parameter
                    $nama_istri, $binti_istri, $nik_istri, $email_istri, $hp_istri,
                    $tempat_lahir_istri, $tgl_lahir_istri, $umur_istri, $status_istri,
                    $warga_istri, $negara_istri, $paspor_istri, $agama_istri,
                    $pekerjaan_istri, $pendidikan_istri, $alamat_istri,
                    $ayah_meninggal, $nama_ayah, $nik_ayah,
                    $tempat_lahir_ayah, $tgl_lahir_ayah, $warga_ayah, $negara_ayah,
                    $paspor_ayah, $agama_ayah, $pekerjaan_ayah, $alamat_ayah,
                    $ibu_meninggal, $nama_ibu, $nik_ibu,
                    $tempat_lahir_ibu, $tgl_lahir_ibu, $warga_ibu, $negara_ibu,
                    $paspor_ibu, $agama_ibu, $pekerjaan_ibu, $alamat_ibu,
                    $user_id // Parameter untuk WHERE
                );

                if ($stmt->execute()) {
                    $success_message = "Data calon istri berhasil diperbarui!";
                    // Redirect ke halaman berikutnya (wali_saksi.php)
                    header("Location: wali_saksi.php");
                    exit;
                } else {
                    $error = "❌ Gagal memperbarui data: " . $stmt->error;
                }
                $stmt->close();
            }
        } else { // Jika data belum ada, lakukan INSERT
            $sql = "INSERT INTO calon_istri (
                                user_id, nama_istri, binti_istri, nik_istri, email_istri, hp_istri, tempat_lahir_istri, tgl_lahir_istri,
                                umur_istri, status_istri, warga_istri, negara_istri, paspor_istri, agama_istri, pekerjaan_istri,
                                pendidikan_istri, alamat_istri,
                                ayah_meninggal, nama_ayah, nik_ayah, tempat_lahir_ayah, tgl_lahir_ayah, warga_ayah, negara_ayah,
                                paspor_ayah, agama_ayah, pekerjaan_ayah, alamat_ayah,
                                ibu_meninggal, nama_ibu, nik_ibu, tempat_lahir_ibu, tgl_lahir_ibu, warga_ibu, negara_ibu,
                                paspor_ibu, agama_ibu, pekerjaan_ibu, alamat_ibu
                            ) VALUES (
                                 ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,?,
                    ?,?,?,?,?,?,?,?,?,?,?
                            )"; // 39 tanda tanya

                $stmt = $koneksi->prepare($sql);
                if (!$stmt) {
                    $error = "Prepare INSERT gagal: " . $koneksi->error;
                } else {
                    // Perbaikan ada di baris ini: ganti koma dengan titik koma
                    $type_string_insert = "issssssssssssssssissssssssssissssssssss"; // 39 parameter
                    $stmt->bind_param(
                        $type_string_insert,
                        $user_id,
                        $nama_istri, $binti_istri, $nik_istri, $email_istri, $hp_istri,
                        $tempat_lahir_istri, $tgl_lahir_istri, $umur_istri, $status_istri,
                        $warga_istri, $negara_istri, $paspor_istri, $agama_istri,
                        $pekerjaan_istri, $pendidikan_istri, $alamat_istri,
                        $ayah_meninggal, $nama_ayah, $nik_ayah,
                        $tempat_lahir_ayah, $tgl_lahir_ayah, $warga_ayah, $negara_ayah,
                        $paspor_ayah, $agama_ayah, $pekerjaan_ayah, $alamat_ayah,
                        $ibu_meninggal, $nama_ibu, $nik_ibu,
                        $tempat_lahir_ibu, $tgl_lahir_ibu, $warga_ibu, $negara_ibu,
                        $paspor_ibu, $agama_ibu, $pekerjaan_ibu, $alamat_ibu
                    );
                if ($stmt->execute()) {
                    $success_message = "Data calon istri berhasil disimpan!";
                    // Redirect ke halaman berikutnya (wali_saksi.php)
                    header("Location: wali_saksi.php");
                    exit;
                } else {
                    $error = "❌ Gagal menyimpan data: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_form_editable) {
    // Jika ada POST request tapi form tidak editable
    $error = "Data permohonan Anda telah dikirim dan tidak dapat diubah.";
}

$koneksi->close(); // Tutup koneksi database
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Calon Istri</title>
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
            position: relative; /* Penting untuk overlay */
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
        /* Style untuk overlay read-only */
        .read-only-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 255, 255, 0.7); /* Putih transparan */
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10;
            border-radius: 15px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: bold;
            color: #dc3545; /* Warna merah untuk pesan */
            padding: 20px;
            pointer-events: all; /* Untuk menangkap klik/interaksi */
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="text-center mb-4">
            <h3 class="form-title">Form Daftar Nikah Online</h3>
            <p class="text-muted">Silakan isi data calon istri</p>
        </div>

        <ul class="nav justify-content-center mb-4 step-nav flex-wrap">
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Jadwal & Lokasi</a></li>
            <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Suami</a></li>
            <li class="nav-item"><a class="nav-link active bg-success text-white" href="calon_istri.php">Calon Istri</a></li>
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
            <ul class="nav nav-tabs mb-3" id="tabIstri" role="tablist">
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'istri' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#istri" type="button" role="tab">Istri</button></li>
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'ayah' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#ayah" type="button" role="tab">Ayah Istri</button></li>
                <li class="nav-item"><button class="nav-link <?= $active_tab == 'ibu' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#ibu" type="button" role="tab">Ibu Istri</button></li>
            </ul>

            <form action="" method="POST" id="formCalonIstri">
                <div class="tab-content">
                    <div class="tab-pane fade <?= $active_tab == 'istri' ? 'show active' : '' ?>" id="istri" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama <span class="text-danger">*</span></label>
                                <input type="text" name="nama_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['nama_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Binti <span class="text-danger">*</span></label>
                                <input type="text" name="binti_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['binti_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['nik_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['email_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. HP <span class="text-danger">*</span></label>
                                <input type="text" name="hp_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['hp_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['tempat_lahir_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['tgl_lahir_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Umur<span class="text-danger">*</span></label>
                                <input type="number" name="umur_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['umur_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status_istri" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Status --</option>
                                    <?php
                                    $status_options = ['Belum Kawin', 'Sudah Kawin', 'Cerai Hidup', 'Cerai Mati'];
                                    foreach ($status_options as $opt) {
                                        $selected = ($data_istri['status_istri'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_istri" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options as $opt) {
                                        $selected = ($data_istri['warga_istri'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal <span class="text-danger">*</span></label>
                                <input type="text" name="negara_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['negara_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_istri" class="form-control" value="<?= htmlspecialchars($data_istri['paspor_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <input type="text" name="agama_istri" class="form-control" value="Islam" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_istri" class="form-control" required value="<?= htmlspecialchars($data_istri['pekerjaan_istri'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pendidikan Terakhir <span class="text-danger">*</span></label>
                                <select name="pendidikan_istri" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Pendidikan --</option>
                                    <?php
                                    $pendidikan = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];
                                    foreach ($pendidikan as $opt) {
                                        $selected = ($data_istri['pendidikan_istri'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_istri" class="form-control" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_istri['alamat_istri'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'ayah' ? 'show active' : '' ?>" id="ayah" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="ayahMeninggal" name="ayah_meninggal" value="1" <?= ($data_istri['ayah_meninggal'] ?? 0) == 1 ? 'checked' : '' ?> <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <label class="form-check-label" for="ayahMeninggal">Jika Ayah Telah Meninggal</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ayah <span class="text-danger">*</span></label>
                                <input type="text" name="nama_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['nama_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['nik_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['tempat_lahir_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['tgl_lahir_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_ayah" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options_ayah = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options_ayah as $opt) {
                                        $selected = ($data_istri['warga_ayah'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal <span class="text-danger">*</span></label>
                                <input type="text" name="negara_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['negara_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_ayah" class="form-control" value="<?= htmlspecialchars($data_istri['paspor_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama <span class="text-danger">*</span></label>
                                <select name="agama_ayah" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Agama --</option>
                                    <?php
                                    $agama_options_ayah = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                    foreach ($agama_options_ayah as $opt) {
                                        $selected = ($data_istri['agama_ayah'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_ayah" class="form-control" required value="<?= htmlspecialchars($data_istri['pekerjaan_ayah'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_ayah" class="form-control" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_istri['alamat_ayah'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade <?= $active_tab == 'ibu' ? 'show active' : '' ?>" id="ibu" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="ibuMeninggal" name="ibu_meninggal" value="1" <?= ($data_istri['ibu_meninggal'] ?? 0) == 1 ? 'checked' : '' ?> <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <label class="form-check-label" for="ibuMeninggal">Jika Ibu Telah Meninggal</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nama Ibu <span class="text-danger">*</span></label>
                                <input type="text" name="nama_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['nama_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['nik_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" name="tempat_lahir_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['tempat_lahir_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tgl_lahir_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['tgl_lahir_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warga Negara<span class="text-danger">*</span></label>
                                <select name="warga_ibu" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Warga Negara --</option>
                                    <?php
                                    $warga_options_ibu = ['1. WNI', '2. WNA'];
                                    foreach ($warga_options_ibu as $opt) {
                                        $selected = ($data_istri['warga_ibu'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Negara Asal<span class="text-danger">*</span></label>
                                <input type="text" name="negara_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['negara_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Paspor</label>
                                <input type="text" name="paspor_ibu" class="form-control" value="<?= htmlspecialchars($data_istri['paspor_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Agama<span class="text-danger">*</span></label>
                                <select name="agama_ibu" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                                    <option value="">-- Pilih Agama --</option>
                                    <?php
                                    $agama_options_ibu = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                    foreach ($agama_options_ibu as $opt) {
                                        $selected = ($data_istri['agama_ibu'] ?? '') == $opt ? 'selected' : '';
                                        echo "<option value=\"$opt\" $selected>$opt</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pekerjaan <span class="text-danger">*</span></label>
                                <input type="text" name="pekerjaan_ibu" class="form-control" required value="<?= htmlspecialchars($data_istri['pekerjaan_ibu'] ?? '') ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alamat <span class="text-danger">*</span></label>
                                <textarea name="alamat_ibu" class="form-control" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($data_istri['alamat_ibu'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-4">
                    <a href="calon_suami.php" class="btn btn-next px-4">
                        <i class="bi bi-arrow-left-circle-fill me-2"></i> Sebelumnya
                    </a>

                    <?php if ($is_form_editable): // Tombol submit untuk insert/update hanya muncul jika form bisa diedit ?>
                        <?php if ($data_sudah_ada): ?>
                            <button type="submit" name="action" value="update_istri" class="btn btn-next px-4">
                                Update & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="insert_istri" class="btn btn-next px-4">
                                Simpan & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                            </button>
                        <?php endif; ?>
                    <?php else: // Jika form tidak bisa diedit (sudah difinalisasi) ?>
                        <a href="wali_saksi.php" class="btn btn-next px-4">
                            Lanjut ke Wali & Saksi Nikah <i class="bi bi-arrow-right-circle-fill ms-2"></i>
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
    const setFormElementsEnabled = (enable) => {
        const form = document.getElementById('formCalonIstri');
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach(el => {
            // Kecuali checkbox ayahMeninggal dan ibuMeninggal, mereka memiliki logika sendiri
            if (el.id !== 'ayahMeninggal' && el.id !== 'ibuMeninggal') {
                el.disabled = !enable; // Set disabled berdasarkan enable
                el.readOnly = !enable; // Set readOnly juga
                if (enable) {
                    // Jika form editable, kembalikan atribut 'required' jika sebelumnya ada
                    if (el.dataset.originalRequired === 'true') {
                        el.setAttribute('required', 'required');
                    }
                } else {
                    // Jika form tidak editable, hapus atribut 'required'
                    if (el.hasAttribute('required')) {
                        el.dataset.originalRequired = 'true'; // Simpan status required asli
                        el.removeAttribute('required');
                    }
                }
            }
        });

        // Tombol submit juga dinonaktifkan jika form tidak editable
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = !enable;
        }

        // Checkbox ayahMeninggal dan ibuMeninggal juga harus dinonaktifkan jika form tidak editable
        const ayahMeninggalCheckbox = document.getElementById('ayahMeninggal');
        const ibuMeninggalCheckbox = document.getElementById('ibuMeninggal');
        if (ayahMeninggalCheckbox) ayahMeninggalCheckbox.disabled = !enable;
        if (ibuMeninggalCheckbox) ibuMeninggalCheckbox.disabled = !enable;
    };

    // Fungsi untuk mengaktifkan/menonaktifkan field berdasarkan checkbox "meninggal"
    // Fungsi ini sekarang akan mempertimbangkan status isFormEditable
    const toggleMeninggalFields = (checkboxId, targetTabId) => {
        const checkbox = document.getElementById(checkboxId);
        if (!checkbox) return;

        const targetPane = document.getElementById(targetTabId);
        if (!targetPane) return;

        const inputsInPane = targetPane.querySelectorAll('input, select, textarea');
        // Mendapatkan nama field yang relevan (nama_ayah atau nama_ibu)
        const namaField = targetPane.querySelector(`input[name="nama_${targetTabId}"]`);

        const applyToggle = () => {
            if (!isFormEditable) { // Jika form tidak editable secara keseluruhan, jangan lakukan apa-apa
                inputsInPane.forEach(input => {
                    input.disabled = true;
                    input.readOnly = true;
                    if (input.hasAttribute('required')) {
                        input.dataset.originalRequired = 'true';
                        input.removeAttribute('required');
                    }
                });
                return;
            }

            inputsInPane.forEach(input => {
                // Jangan ubah checkbox itu sendiri atau field "nama" (karena nama wajib diisi walaupun meninggal)
                if (input === checkbox || input === namaField) {
                    input.disabled = false;
                    input.readOnly = false;
                    return;
                }

                input.disabled = checkbox.checked;
                input.readOnly = checkbox.checked;

                if (checkbox.checked) {
                    if (input.hasAttribute('required')) {
                        input.dataset.originalRequired = 'true';
                    }
                    input.removeAttribute('required');
                    if (["text", "number", "email", "date"].includes(input.type) || input.tagName === "TEXTAREA") {
                        input.value = '';
                    } else if (input.tagName === "SELECT") {
                        input.selectedIndex = 0;
                        input.value = '';
                    }
                } else {
                    // Jika checkbox tidak dicentang, aktifkan field dan kembalikan 'required' jika diperlukan
                    input.disabled = false;
                    input.readOnly = false;
                    // Hanya kembalikan 'required' untuk field yang memang wajib diisi jika orang tua hidup
                    // dan bukan field paspor (karena paspor tidak wajib)
                    if (!input.name.includes('paspor')) {
                        // Daftar field yang wajib jika orang tua hidup (kecuali nama, yang sudah ditangani)
                        const requiredParentFields = [
                            'nik_ayah', 'tempat_lahir_ayah', 'tgl_lahir_ayah', 'warga_ayah', 'negara_ayah', 'agama_ayah', 'pekerjaan_ayah', 'alamat_ayah',
                            'nik_ibu', 'tempat_lahir_ibu', 'tgl_lahir_ibu', 'warga_ibu', 'negara_ibu', 'agama_ibu', 'pekerjaan_ibu', 'alamat_ibu'
                        ];
                        if (requiredParentFields.includes(input.name) && input.dataset.originalRequired === 'true') {
                            input.setAttribute('required', 'required');
                        }
                    }
                }
            });
            // Pastikan field nama (ayah/ibu) selalu required jika form editable
            if (namaField) {
                if (isFormEditable) {
                    namaField.setAttribute('required', 'required');
                } else {
                    namaField.removeAttribute('required');
                }
            }
        };

        checkbox.addEventListener("change", applyToggle);
        applyToggle(); // Jalankan saat DOMContentLoaded untuk setelan awal
    };

    // --- Main Logic on DOMContentLoaded ---

    // Terapkan status editability form secara global
    setFormElementsEnabled(isFormEditable);

    // Terapkan logika checkbox "meninggal" (ini akan bekerja jika isFormEditable true)
    toggleMeninggalFields("ayahMeninggal", "ayah");
    toggleMeninggalFields("ibuMeninggal", "ibu");

    // Menjaga tab aktif setelah POST (jika ada error)
    const tabButton = document.querySelector(`#tabIstri button[data-bs-target="#${activeTab}"]`);
    if (tabButton) new bootstrap.Tab(tabButton).show();
});
</script>
</body>
</html>
