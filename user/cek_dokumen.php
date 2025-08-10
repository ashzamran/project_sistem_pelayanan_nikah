<?php
session_start(); // Pastikan ini selalu di awal file
include('../inc/koneksi.php'); // Pastikan path ini benar ke file koneksi database Anda

// Periksa apakah user sudah login dan memiliki user_id
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); // Arahkan ke halaman login jika belum
    exit();
}

$user_id = $_SESSION['user_id'];
$user_registration_status = 'draft'; // Default status dari kolom 'status_pendaftaran' di users
$success_message = "";
$error_message = "";

// --- Mengambil status_pendaftaran dari tabel users ---
// Ini adalah penentu utama apakah tombol finalisasi akan muncul
try {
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
} catch (Exception $e) {
    $error_message = "Terjadi kesalahan saat mengambil status pendaftaran user: " . $e->getMessage();
}

// Variabel penentu apakah formulir sudah difinalisasi oleh pengguna
$is_registration_finalized = ($user_registration_status === 'finalized');


// --- Logika untuk Tombol "Selesai dan Kirim Permohonan" ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalize_application'])) {
    // Hanya proses jika pendaftaran belum difinalisasi
    if (!$is_registration_finalized) {
        // Lakukan validasi akhir di sini jika diperlukan
        // Misalnya, pastikan semua data di tabel lain sudah terisi
        // Anda bisa menambahkan pengecekan $jadwal_data, $suami_data, dll. tidak kosong

        // Jika semua validasi sukses, update status_pendaftaran di tabel users
        $update_stmt = $koneksi->prepare("UPDATE users SET status_pendaftaran = 'finalized' WHERE id = ?");
            if ($update_stmt) {
                $update_stmt->bind_param("i", $user_id);
                if ($update_stmt->execute()) {
                    // Setelah berhasil difinalisasi, redirect ke dashboard.php
                    header("Location:dashboard.php");
                    exit();
            } else {
                $error_message = "❌ Gagal mengubah status permohonan: " . $update_stmt->error;
            }
            $update_stmt->close();
        } else {
            $error_message = "❌ Gagal menyiapkan query update status: " . $koneksi->error;
        }
    } else {
        $error_message = "Permohonan Anda sudah difinalisasi sebelumnya.";
    }
}


// --- Mengambil Semua Data dari Database untuk Tampilan ---
$jadwal_data = null;
$suami_data = null;
$istri_data = null;
$wali_saksi_data = null;
$dokumen_data = null;

try {
    // 1. Ambil data Jadwal dan statusnya
    $stmt_jadwal = $koneksi->prepare("SELECT * FROM jadwal_nikah WHERE user_id = ? LIMIT 1");
    if ($stmt_jadwal) {
        $stmt_jadwal->bind_param("i", $user_id);
        $stmt_jadwal->execute();
        $result_jadwal = $stmt_jadwal->get_result();
        $jadwal_data = $result_jadwal->fetch_assoc();
        $stmt_jadwal->close();

        if ($jadwal_data) {
            $current_status_jadwal = $jadwal_data['status'] ?? 'Proses'; // Ambil status dari tabel jadwal_nikah (ini status proses admin)
        }
    }

    // 2. Data Calon Suami
    $stmt = $koneksi->prepare("SELECT * FROM calon_suami WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $suami_data = $result->fetch_assoc();
        $stmt->close();
    }

    // 3. Data Calon Istri
    $stmt = $koneksi->prepare("SELECT * FROM calon_istri WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $istri_data = $result->fetch_assoc();
        $stmt->close();
    }

    // 4. Data Wali & Saksi
    $stmt = $koneksi->prepare("SELECT * FROM wali_saksi WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $wali_saksi_data = $result->fetch_assoc();
        $stmt->close();
    }

    // 5. Data Dokumen
    $stmt = $koneksi->prepare("SELECT * FROM dokumen_nikah WHERE user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $dokumen_data = $result->fetch_assoc();
        $stmt->close();

        // Decode JSON fields for documents
        if ($dokumen_data) {
            $dokumen_data['n1_n5_suami'] = json_decode($dokumen_data['n1_n5_suami'] ?? '[]', true);
            $dokumen_data['n1_n5_istri'] = json_decode($dokumen_data['n1_n5_istri'] ?? '[]', true);
        }
    }

} catch (Exception $e) {
    $error_message = "Terjadi kesalahan saat mengambil data: " . $e->getMessage();
}

$koneksi->close(); // Tutup koneksi setelah semua operasi database selesai
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verifikasi Data & Kirim Permohonan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(to bottom right, #f0fdfa, #d1fae5); font-family: 'Segoe UI', sans-serif; }
        .form-title { color: #065f46; font-weight: bold; }
        .step-nav .nav-link { border-radius: 25px; font-weight: 500; padding: 10px 20px; color: #065f46; border: 2px solid #16a34a; }
        .step-nav .nav-link.active { background-color: #16a34a; color: #fff; }
        .step-nav .nav-link.bg-success {
            background-color: #28a745 !important;
            color: #fff !important;
            pointer-events: auto; /* Enable if step is completed/active */
        }
        .form-container { background-color: #fff; border-radius: 15px; padding: 30px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); }
        .card-header { background-color: #16a34a; color: white; border-top-left-radius: 10px; border-top-right-radius: 10px; padding: 10px 20px; font-weight: bold; }
        .card-body { padding: 20px; }
        .detail-row { display: flex; margin-bottom: 8px; }
        .detail-label { flex: 0 0 160px; font-weight: 500; color: #333; }
        .detail-value { flex: 1; color: #555; }
        .document-preview { max-width: 120px; height: auto; border-radius: 5px; border: 1px solid #ddd; margin-top: 5px; }
        .document-list { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 10px; }
        .document-item { border: 1px solid #eee; padding: 10px; border-radius: 8px; text-align: center; width: 140px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .document-item img { max-width: 100%; max-height: 80px; display: block; margin: 0 auto 5px; object-fit: contain; }
        .document-item a { font-size: 0.85em; word-break: break-all; }
        .btn-finish { background-color: #dc3545; color: white; font-weight: 600; border-radius: 25px; }
        .btn-finish:hover { background-color: #c82333; }
        .btn-back { background-color: #6c757d; color: white; font-weight: 600; border-radius: 25px; }
        .btn-back:hover { background-color: #5a6268; }
        .status-badge { font-size: 1.1em; padding: 8px 15px; border-radius: 20px; }
        .alert-fixed { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1050; width: 80%; max-width: 600px; }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="text-center mb-4">
        <h3 class="form-title">Verifikasi Data Permohonan Nikah</h3>
        <p class="text-muted">Pastikan semua data sudah benar sebelum mengirim permohonan.</p>
    </div>

    <ul class="nav justify-content-center mb-4 step-nav">
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Jadwal & Lokasi</a></li>
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Suami</a></li>
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Istri</a></li>
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Wali & Saksi</a></li>
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Upload Dokumen</a></li>
        <li class="nav-item"><a class="nav-link active bg-success text-white" href="cek_dokumen.php">Cek Dokumen</a></li>
    </ul>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show alert-fixed" role="alert">
            <?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
            <?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <?php if ($is_registration_finalized): ?>
            <div class="text-center mb-4">
                <h4 class="text-success"><i class="bi bi-check-circle-fill"></i> Permohonan Anda Sudah Dikirim!</h4>
                <span class="badge bg-success status-badge">Status Pendaftaran: FINALIZED</span>
                <p class="mt-3 text-muted">Data permohonan Anda sudah final dan tidak dapat diubah lagi. Anda dapat melihat detailnya di setiap langkah form. Status persetujuan oleh admin adalah: **<?= htmlspecialchars($current_status_jadwal) ?>**.</p>
            </div>
        <?php else: ?>
            <div class="text-center mb-4">
                <p class="text-muted">Status pendaftaran Anda saat ini: **<?= htmlspecialchars($user_registration_status) ?>**</p>
            </div>
        <?php endif; ?>

        <div class="accordion" id="dataAccordion">
            <div class="card mb-3">
                <div class="card-header" id="headingJadwal">
                    <h2 class="mb-0">
                        <button class="btn btn-link text-white w-100 text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseJadwal" aria-expanded="true" aria-controls="collapseJadwal">
                            1. Data Jadwal & Lokasi Nikah
                        </button>
                    </h2>
                </div>
                <div id="collapseJadwal" class="collapse show" aria-labelledby="headingJadwal" data-bs-parent="#dataAccordion">
                    <div class="card-body">
                        <?php if ($jadwal_data): ?>
                            <div class="detail-row"><span class="detail-label">Tanggal Akad:</span> <span class="detail-value"><?= htmlspecialchars($jadwal_data['tanggal_akad'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Waktu Akad:</span> <span class="detail-value"><?= htmlspecialchars($jadwal_data['jam_akad'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Nikah:</span> <span class="detail-value"><?= htmlspecialchars($jadwal_data['tempat_nikah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat Lengkap:</span> <span class="detail-value"><?= htmlspecialchars($jadwal_data['alamat'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Mas Kawin:</span> <span class="detail-value"><?= htmlspecialchars($jadwal_data['mas_kawin'] ?? '-') ?></span></div>
                        <?php else: ?>
                            <p class="text-muted">Data jadwal belum diisi.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header" id="headingSuami">
                    <h2 class="mb-0">
                        <button class="btn btn-link text-white w-100 text-start collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSuami" aria-expanded="false" aria-controls="collapseSuami">
                            2. Data Calon Suami
                        </button>
                    </h2>
                </div>
                <div id="collapseSuami" class="collapse" aria-labelledby="headingSuami" data-bs-parent="#dataAccordion">
                    <div class="card-body">
                        <?php if ($suami_data): ?>
                            <h5>Data Diri Calon Suami</h5>
                            <div class="detail-row"><span class="detail-label">Nama Lengkap:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nama_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Bin:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['bin_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nik_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Email:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['email_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. HP:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['hp_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tempat_lahir_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tgl_lahir_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Umur:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['umur_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Status:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['status_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['warga_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['negara_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['paspor_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['agama_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['pekerjaan_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pendidikan Terakhir:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['pendidikan_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['alamat_suami'] ?? '-') ?></span></div>

                            <h5 class="mt-4">Data Ayah Calon Suami</h5>
                            <div class="detail-row"><span class="detail-label">Nama Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nama_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nik_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tempat_lahir_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tgl_lahir_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['warga_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['negara_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['paspor_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['agama_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['pekerjaan_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat Ayah:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['alamat_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Ayah Meninggal:</span> <span class="detail-value"><?= ($suami_data['ayah_meninggal'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></span></div>

                            <h5 class="mt-4">Data Ibu Calon Suami</h5>
                            <div class="detail-row"><span class="detail-label">Nama Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nama_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['nik_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tempat_lahir_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['tgl_lahir_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['warga_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['negara_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['paspor_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['agama_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['pekerjaan_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat Ibu:</span> <span class="detail-value"><?= htmlspecialchars($suami_data['alamat_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Ibu Meninggal:</span> <span class="detail-value"><?= ($suami_data['ibu_meninggal'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></span></div>
                        <?php else: ?>
                            <p class="text-muted">Data calon suami belum diisi.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header" id="headingIstri">
                    <h2 class="mb-0">
                        <button class="btn btn-link text-white w-100 text-start collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseIstri" aria-expanded="false" aria-controls="collapseIstri">
                            3. Data Calon Istri
                        </button>
                    </h2>
                </div>
                <div id="collapseIstri" class="collapse" aria-labelledby="headingIstri" data-bs-parent="#dataAccordion">
                    <div class="card-body">
                        <?php if ($istri_data): ?>
                            <h5>Data Diri Calon Istri</h5>
                            <div class="detail-row"><span class="detail-label">Nama Lengkap:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nama_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Binti:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['binti_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nik_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Email:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['email_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. HP:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['hp_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tempat_lahir_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tgl_lahir_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Umur:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['umur_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Status:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['status_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['warga_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['negara_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['paspor_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['agama_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['pekerjaan_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pendidikan Terakhir:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['pendidikan_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['alamat_istri'] ?? '-') ?></span></div>

                            <h5 class="mt-4">Data Ayah Calon Istri</h5>
                            <div class="detail-row"><span class="detail-label">Nama Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nama_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nik_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tempat_lahir_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tgl_lahir_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['warga_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['negara_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['paspor_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['agama_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['pekerjaan_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat Ayah:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['alamat_ayah'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Ayah Meninggal:</span> <span class="detail-value"><?= ($istri_data['ayah_meninggal'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></span></div>

                            <h5 class="mt-4">Data Ibu Calon Istri</h5>
                            <div class="detail-row"><span class="detail-label">Nama Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nama_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['nik_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tempat_lahir_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['tgl_lahir_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['warga_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['negara_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['paspor_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['agama_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['pekerjaan_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat Ibu:</span> <span class="detail-value"><?= htmlspecialchars($istri_data['alamat_ibu'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Ibu Meninggal:</span> <span class="detail-value"><?= ($istri_data['ibu_meninggal'] ?? 0) == 1 ? 'Ya' : 'Tidak' ?></span></div>
                        <?php else: ?>
                            <p class="text-muted">Data calon istri belum diisi.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header" id="headingWaliSaksi">
                    <h2 class="mb-0">
                        <button class="btn btn-link text-white w-100 text-start collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWaliSaksi" aria-expanded="false" aria-controls="collapseWaliSaksi">
                            4. Data Wali & Saksi
                        </button>
                    </h2>
                </div>
                <div id="collapseWaliSaksi" class="collapse" aria-labelledby="headingWaliSaksi" data-bs-parent="#dataAccordion">
                    <div class="card-body">
                        <?php if ($wali_saksi_data): ?>
                            <h5 class="mt-3">Wali Nikah</h5>
                            <div class="detail-row"><span class="detail-label">Nama Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nama_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Jenis Kelamin Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['jenis_kelamin_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Ayah Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['ayah_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nik_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Umur Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['umur_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tanggal_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tempat_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Warga Negara Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['warga_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Negara Asal Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['negara_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. Paspor Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['paspor_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['pekerjaan_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">No. HP Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['hp_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['agama_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Hubungan Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['hubungan_wali'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Status Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['status_wali'] ?? '-') ?></span></div>
                            <?php if (!empty($wali_saksi_data['alasan_wali'])): ?>
                                <div class="detail-row"><span class="detail-label">Alasan Wali Hakim:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['alasan_wali'] ?? '-') ?></span></div>
                            <?php endif; ?>
                            <div class="detail-row"><span class="detail-label">Alamat Wali:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['alamat_wali'] ?? '-') ?></span></div>

                            <h5 class="mt-4">Saksi Calon Istri</h5>
                            <div class="detail-row"><span class="detail-label">Nama Saksi Istri:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nama_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Jenis Kelamin:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['jenis_kelamin_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nik_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tanggal_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tempat_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['pekerjaan_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Kewarganegaraan:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['kewarganegaraan_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['agama_saksi_istri'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['alamat_saksi_istri'] ?? '-') ?></span></div>

                            <h5 class="mt-4">Saksi Calon Suami</h5>
                            <div class="detail-row"><span class="detail-label">Nama Saksi Suami:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nama_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Jenis Kelamin:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['jenis_kelamin_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">NIK:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['nik_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tanggal Lahir:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tanggal_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Tempat Lahir:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['tempat_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Pekerjaan:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['pekerjaan_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Kewarganegaraan:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['kewarganegaraan_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Agama:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['agama_saksi_suami'] ?? '-') ?></span></div>
                            <div class="detail-row"><span class="detail-label">Alamat:</span> <span class="detail-value"><?= htmlspecialchars($wali_saksi_data['alamat_saksi_suami'] ?? '-') ?></span></div>
                        <?php else: ?>
                            <p class="text-muted">Data wali & saksi belum diisi.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header" id="headingDokumen">
                    <h2 class="mb-0">
                        <button class="btn btn-link text-white w-100 text-start collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDokumen" aria-expanded="false" aria-controls="collapseDokumen">
                            5. Dokumen Persyaratan
                        </button>
                    </h2>
                </div>
                <div id="collapseDokumen" class="collapse" aria-labelledby="headingDokumen" data-bs-parent="#dataAccordion">
                    <div class="card-body">
                        <?php if ($dokumen_data): ?>
                            <h5>Dokumen Calon Suami</h5>
                            <div class="document-list">
                                <?php
                                $dokumen_suami_map = [
                                    'kk_suami' => 'Kartu Keluarga', 'ktp_suami' => 'KTP Calon', 'foto_suami' => 'Pas Foto',
                                    'ktp_ayah_suami' => 'KTP Ayah', 'ktp_ibu_suami' => 'KTP Ibu', 'ktp_saksi_suami' => 'KTP Saksi',
                                    'ijazah_suami' => 'Ijazah Terakhir', 'akta_suami' => 'Akta Kelahiran',
                                    'akta_cerai_suami' => 'Akta Cerai', 'akta_kematian_suami' => 'Akta Kematian'
                                ];
                                foreach ($dokumen_suami_map as $key => $label):
                                    $path = $dokumen_data[$key] ?? '';
                                    if (!empty($path)):
                                ?>
                                        <div class="document-item">
                                            <small><?= htmlspecialchars($label) ?></small>
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?>
                                                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3em;"></i>
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat PDF</a>
                                            <?php else: ?>
                                                <img src="<?= htmlspecialchars($path) ?>" alt="<?= htmlspecialchars($label) ?>">
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat Gambar</a>
                                            <?php endif; ?>
                                        </div>
                                <?php
                                    endif;
                                endforeach;
                                // N1_N5 Suami (multiple files)
                                if (!empty($dokumen_data['n1_n5_suami']) && is_array($dokumen_data['n1_n5_suami'])):
                                    foreach ($dokumen_data['n1_n5_suami'] as $path):
                                ?>
                                        <div class="document-item">
                                            <small>Formulir NA Suami</small>
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?>
                                                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3em;"></i>
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat PDF</a>
                                            <?php else: ?>
                                                <img src="<?= htmlspecialchars($path) ?>" alt="Formulir NA Suami">
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat Gambar</a>
                                            <?php endif; ?>
                                        </div>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </div>

                            <h5 class="mt-4">Dokumen Calon Istri</h5>
                            <div class="document-list">
                                <?php
                                $dokumen_istri_map = [
                                    'kk_istri' => 'Kartu Keluarga', 'ktp_istri' => 'KTP Calon', 'foto_istri' => 'Pas Foto',
                                    'ktp_ayah_istri' => 'KTP Ayah', 'ktp_ibu_istri' => 'KTP Ibu', 'ktp_saksi_istri' => 'KTP Saksi',
                                    'ktp_wali_istri' => 'KTP Wali', 'ijazah_istri' => 'Ijazah Terakhir', 'akta_istri' => 'Akta Kelahiran',
                                    'akta_cerai_istri' => 'Akta Cerai', 'akta_kematian_istri' => 'Akta Kematian'
                                ];
                                foreach ($dokumen_istri_map as $key => $label):
                                    $path = $dokumen_data[$key] ?? '';
                                    if (!empty($path)):
                                ?>
                                        <div class="document-item">
                                            <small><?= htmlspecialchars($label) ?></small>
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?>
                                                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3em;"></i>
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat PDF</a>
                                            <?php else: ?>
                                                <img src="<?= htmlspecialchars($path) ?>" alt="<?= htmlspecialchars($label) ?>">
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat Gambar</a>
                                            <?php endif; ?>
                                        </div>
                                <?php
                                    endif;
                                endforeach;
                                // N1_N5 Istri (multiple files)
                                if (!empty($dokumen_data['n1_n5_istri']) && is_array($dokumen_data['n1_n5_istri'])):
                                    foreach ($dokumen_data['n1_n5_istri'] as $path):
                                ?>
                                        <div class="document-item">
                                            <small>Formulir NA Istri</small>
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?>
                                                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3em;"></i>
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat PDF</a>
                                            <?php else: ?>
                                                <img src="<?= htmlspecialchars($path) ?>" alt="Formulir NA Istri">
                                                <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="d-block mt-1">Lihat Gambar</a>
                                            <?php endif; ?>
                                        </div>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Dokumen persyaratan belum diunggah.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="dokumen.php" class="btn btn-back px-4">
                <i class="bi bi-arrow-left-circle-fill me-2"></i> Kembali ke Dokumen
            </a>

            <?php if (!$is_registration_finalized): // Tampilkan tombol ini HANYA jika belum difinalisasi ?>
                <button type="button" id="btnFinalize" class="btn btn-finish px-4">
                    <i class="bi bi-send-fill me-2"></i> Selesai dan Kirim Permohonan
                </button>
            <?php else: // Jika sudah difinalisasi, tampilkan tombol yang dinonaktifkan dan tombol kembali ke dashboard ?>
                <button type="button" class="btn btn-finish px-4" disabled>
                    <i class="bi bi-check-circle-fill me-2"></i> Permohonan Sudah Terkirim
                </button>
                <a href="dashboard.php" class="btn btn-secondary px-4">
                    <i class="bi bi-house-fill me-2"></i> Kembali ke Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Pastikan Anda sudah menyertakan SweetAlert2 library di sini, contoh: -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const btnFinalize = document.getElementById('btnFinalize');

    // Hanya tambahkan event listener jika tombol finalize ada dan tidak disabled
    if (btnFinalize && !btnFinalize.disabled) {
        btnFinalize.addEventListener('click', function() {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Setelah dikirim, data permohonan tidak dapat diubah lagi!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#16a34a', // Warna hijau
                cancelButtonColor: '#dc3545', // Warna merah
                confirmButtonText: 'Ya, Kirim Sekarang!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Tampilkan SweetAlert sukses sebelum submit form
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Permohonan Pendaftaran Telah Dikirim, Terimakasih!',
                        icon: 'success',
                        confirmButtonColor: '#16a34a',
                        timer: 2500, // SweetAlert akan otomatis tertutup setelah 2.5 detik
                        timerProgressBar: true,
                        showConfirmButton: false // Sembunyikan tombol konfirmasi
                    }).then(() => {
                        // Setelah SweetAlert sukses tertutup, baru submit form
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = ''; // Submit ke halaman ini sendiri

                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'finalize_application';
                        input.value = '1';
                        form.appendChild(input);

                        document.body.appendChild(form);
                        form.submit(); // Kirim form
                    });
                }
            });
        });
    }
});
</script>
</body>
</html>
