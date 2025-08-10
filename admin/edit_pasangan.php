<?php
// Aktifkan laporan error untuk debugging (Hapus baris ini di produksi)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Koneksi ke database
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");

// Periksa koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Ambil ID dari URL (ini adalah user_id yang dikirim dari data_pasangan.php)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$suami = null;
$istri = null;

// Jika ID valid, ambil data pasangan
if ($id > 0) {
    $stmt_select = $koneksi->prepare("
        SELECT cs.*, ci.*
        FROM calon_suami cs
        LEFT JOIN calon_istri ci ON cs.user_id = ci.user_id
        WHERE cs.user_id = ?
    ");
    // Periksa apakah prepare berhasil
    if ($stmt_select === false) {
        error_log("Prepare statement failed: " . $koneksi->error);
        echo "<script>alert('Terjadi kesalahan database saat menyiapkan data.'); window.location='data_pasangan.php';</script>";
        exit;
    }

    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $data = $result->fetch_assoc();
    $stmt_select->close();

    // Jika data ditemukan, masukkan ke variabel suami dan istri
    if ($data) {
        $suami = $data;
        $istri = $data; // Data istri juga ada di $data karena JOIN
    } else {
        // Jika data tidak ditemukan, arahkan kembali dengan pesan
        echo "<script>alert('Data pasangan dengan ID tersebut tidak ditemukan.'); window.location='data_pasangan.php';</script>";
        exit;
    }
} else {
    // Jika ID tidak valid (misalnya 0 atau tidak ada di URL)
    echo "<script>alert('ID pasangan tidak valid.'); window.location='data_pasangan.php';</script>";
    exit;
}

// Proses jika formulir disubmit (metode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Update data calon suami ---
    $updateS = $koneksi->prepare("UPDATE calon_suami SET
        nama_suami=?, bin_suami=?, nik_suami=?, email_suami=?, hp_suami=?, tempat_lahir_suami=?, tgl_lahir_suami=?,
        umur_suami=?, status_suami=?, warga_suami=?, negara_suami=?, paspor_suami=?, agama_suami=?, pekerjaan_suami=?,
        pendidikan_suami=?, alamat_suami=?
        WHERE user_id=?
    ");

    // Periksa apakah prepare berhasil
    if ($updateS === false) {
        error_log("Prepare update suami failed: " . $koneksi->error);
        echo "<script>alert('Terjadi kesalahan database saat menyiapkan update data suami.');</script>";
    } else {
        $updateS->bind_param("ssssssssssssssssi",
            $_POST['nama_suami'], $_POST['bin_suami'], $_POST['nik_suami'], $_POST['email_suami'], $_POST['hp_suami'],
            $_POST['tempat_lahir_suami'], $_POST['tgl_lahir_suami'], $_POST['umur_suami'], $_POST['status_suami'],
            $_POST['warga_suami'], $_POST['negara_suami'], $_POST['paspor_suami'], $_POST['agama_suami'],
            $_POST['pekerjaan_suami'], $_POST['pendidikan_suami'], $_POST['alamat_suami'],
            $id // Menggunakan $id (user_id) untuk WHERE clause
        );

        if (!$updateS->execute()) {
            error_log("Error update suami: " . $updateS->error);
            echo "<script>alert('Terjadi kesalahan saat memperbarui data suami: " . addslashes($updateS->error) . "');</script>";
        }
        $updateS->close();
    }


    // --- Update data calon istri ---
    $updateI = $koneksi->prepare("UPDATE calon_istri SET
        nama_istri=?, binti_istri=?, nik_istri=?, email_istri=?, hp_istri=?, tempat_lahir_istri=?, tgl_lahir_istri=?,
        umur_istri=?, status_istri=?, warga_istri=?, negara_istri=?, paspor_istri=?, agama_istri=?, pekerjaan_istri=?,
        pendidikan_istri=?, alamat_istri=?
        WHERE user_id=?
    ");

    // Periksa apakah prepare berhasil
    if ($updateI === false) {
        error_log("Prepare update istri failed: " . $koneksi->error);
        echo "<script>alert('Terjadi kesalahan database saat menyiapkan update data istri.');</script>";
    } else {
        $updateI->bind_param("ssssssssssssssssi",
            $_POST['nama_istri'], $_POST['binti_istri'], $_POST['nik_istri'], $_POST['email_istri'], $_POST['hp_istri'],
            $_POST['tempat_lahir_istri'], $_POST['tgl_lahir_istri'], $_POST['umur_istri'], $_POST['status_istri'],
            $_POST['warga_istri'], $_POST['negara_istri'], $_POST['paspor_istri'], $_POST['agama_istri'],
            $_POST['pekerjaan_istri'], $_POST['pendidikan_istri'], $_POST['alamat_istri'],
            $id // Menggunakan $id (user_id) untuk WHERE clause
        );

        if (!$updateI->execute()) {
            error_log("Error update istri: " . $updateI->error);
            echo "<script>alert('Terjadi kesalahan saat memperbarui data istri: " . addslashes($updateI->error) . "');</script>";
        }
        $updateI->close();
    }


    // Redirect setelah semua update selesai
    echo "<script>alert('Data berhasil diperbarui.');window.location='data_pasangan.php';</script>";
    exit;
}

// Tutup koneksi database
$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Edit Data Pasangan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* Warna utama hijau untuk nuansa aplikasi */
        :root {
            --main-green: #14532d; /* Hijau tua */
            --light-green: #1e3a2f; /* Hijau agak muda, untuk hover/active */
            --very-light-green: #e9f5e9; /* Hijau sangat muda, hampir putih */
            --text-color-light: #f8f9fa; /* Warna teks terang */
            --text-color-dark: #333; /* Warna teks gelap */
            --border-color: #ced4da; /* Warna border default */
            --section-bg: #ffffff; /* Latar belakang section */
        }

        /* Mode gelap */
        [data-bs-theme="dark"] {
            --main-green: #0a2d1d; /* Hijau tua lebih gelap untuk dark mode */
            --light-green: #10422c; /* Hijau agak muda lebih gelap */
            --very-light-green: #2c3e2e; /* Hijau sangat muda lebih gelap untuk dark mode */
            --text-color-light: #e9ecef;
            --text-color-dark: #dee2e6;
            --border-color: #495057;
            background-color: #343a40 !important; /* Latar belakang gelap */
            color: var(--text-color-dark) !important;
            --section-bg: #495057; /* Latar belakang section di dark mode */
        }

        body {
            font-family: Arial, sans-serif;
            background-color: var(--very-light-green); /* Latar belakang hijau sangat muda */
            padding: 20px;
        }
        .container {
            background-color: var(--bs-body-bg); /* Menggunakan variabel Bootstrap untuk latar belakang kontainer */
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        h3, h4 {
            color: var(--text-color-dark);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--main-green);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
        }
        h3 i, h4 i {
            margin-right: 10px;
            color: var(--main-green);
        }
        .form-section {
            background-color: var(--section-bg); /* Latar belakang untuk setiap section suami/istri */
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            border: 1px solid var(--border-color); /* Border tipis untuk section */
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: var(--text-color-dark);
            display: flex;
            align-items: center;
        }
        label i {
            margin-right: 8px;
            color: var(--main-green);
        }
        input.form-control,
        textarea.form-control,
        select.form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            box-sizing: border-box;
            background-color: var(--bs-body-bg);
            color: var(--text-color-dark);
        }
        input.form-control:focus,
        textarea.form-control:focus,
        select.form-control:focus {
            border-color: var(--main-green);
            box-shadow: 0 0 0 0.25rem rgba(20, 83, 45, 0.25); /* rgba(main-green, 0.25) */
        }
        .btn-primary {
            background-color: var(--main-green);
            color: var(--text-color-light);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }
        .btn-primary:hover {
            background-color: var(--light-green);
        }
        .btn-secondary {
            background-color: #6c757d;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .theme-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: var(--bs-body-bg);
            color: var(--text-color-dark);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .theme-toggle:hover {
            background-color: var(--main-green);
            color: var(--text-color-light);
            border-color: var(--main-green);
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="btn theme-toggle" onclick="toggleTheme()">
            <i class="fa fa-moon me-1"></i> Mode Gelap
        </button>
        <h3><i class="fas fa-edit"></i> Edit Data Pasangan</h3>
        <p>Gunakan formulir di bawah ini untuk memperbarui informasi calon suami dan istri.</p>

        <?php if (!$suami || !$istri): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i> Data tidak ditemukan atau ada masalah saat memuat data.
            </div>
        <?php else: ?>
            <form method="post">
                <div class="form-section">
                    <h4><i class="fas fa-male"></i> Data Calon Suami</h4>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="nama_suami"><i class="fas fa-user"></i> Nama Lengkap:</label>
                            <input type="text" class="form-control" id="nama_suami" name="nama_suami" value="<?= htmlspecialchars($suami['nama_suami'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="bin_suami"><i class="fas fa-users"></i> Bin:</label>
                            <input type="text" class="form-control" id="bin_suami" name="bin_suami" value="<?= htmlspecialchars($suami['bin_suami'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="nik_suami"><i class="fas fa-id-card"></i> NIK:</label>
                            <input type="text" class="form-control" id="nik_suami" name="nik_suami" value="<?= htmlspecialchars($suami['nik_suami'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="email_suami"><i class="fas fa-envelope"></i> Email:</label>
                            <input type="email" class="form-control" id="email_suami" name="email_suami" value="<?= htmlspecialchars($suami['email_suami'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="hp_suami"><i class="fas fa-phone"></i> Nomor HP:</label>
                            <input type="text" class="form-control" id="hp_suami" name="hp_suami" value="<?= htmlspecialchars($suami['hp_suami'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="tempat_lahir_suami"><i class="fas fa-map-marker-alt"></i> Tempat Lahir:</label>
                            <input type="text" class="form-control" id="tempat_lahir_suami" name="tempat_lahir_suami" value="<?= htmlspecialchars($suami['tempat_lahir_suami'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="tgl_lahir_suami"><i class="fas fa-calendar-alt"></i> Tanggal Lahir:</label>
                            <input type="date" class="form-control" id="tgl_lahir_suami" name="tgl_lahir_suami" value="<?= htmlspecialchars($suami['tgl_lahir_suami'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="umur_suami"><i class="fas fa-birthday-cake"></i> Umur:</label>
                            <input type="number" class="form-control" id="umur_suami" name="umur_suami" value="<?= htmlspecialchars($suami['umur_suami'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="status_suami"><i class="fas fa-info-circle"></i> Status Pernikahan:</label>
                            <select class="form-control" id="status_suami" name="status_suami" required>
                                <option value="Belum Menikah" <?= ($suami['status_suami'] ?? '') === 'Belum Menikah' ? 'selected' : '' ?>>Belum Menikah</option>
                                <option value="Duda" <?= ($suami['status_suami'] ?? '') === 'Duda' ? 'selected' : '' ?>>Duda</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="warga_suami"><i class="fas fa-globe"></i> Kewarganegaraan:</label>
                            <input type="text" class="form-control" id="warga_suami" name="warga_suami" value="<?= htmlspecialchars($suami['warga_suami'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="negara_suami"><i class="fas fa-flag"></i> Negara:</label>
                            <input type="text" class="form-control" id="negara_suami" name="negara_suami" value="<?= htmlspecialchars($suami['negara_suami'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="paspor_suami"><i class="fas fa-passport"></i> Nomor Paspor (jika ada):</label>
                            <input type="text" class="form-control" id="paspor_suami" name="paspor_suami" value="<?= htmlspecialchars($suami['paspor_suami'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="agama_suami"><i class="fas fa-church"></i> Agama:</label>
                            <input type="text" class="form-control" id="agama_suami" name="agama_suami" value="<?= htmlspecialchars($suami['agama_suami'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="pekerjaan_suami"><i class="fas fa-briefcase"></i> Pekerjaan:</label>
                            <input type="text" class="form-control" id="pekerjaan_suami" name="pekerjaan_suami" value="<?= htmlspecialchars($suami['pekerjaan_suami'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="pendidikan_suami"><i class="fas fa-graduation-cap"></i> Pendidikan Terakhir:</label>
                            <input type="text" class="form-control" id="pendidikan_suami" name="pendidikan_suami" value="<?= htmlspecialchars($suami['pendidikan_suami'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="alamat_suami"><i class="fas fa-address-card"></i> Alamat Lengkap:</label>
                            <textarea class="form-control" id="alamat_suami" name="alamat_suami" rows="3"><?= htmlspecialchars($suami['alamat_suami'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-female"></i> Data Calon Istri</h4>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="nama_istri"><i class="fas fa-user"></i> Nama Lengkap:</label>
                            <input type="text" class="form-control" id="nama_istri" name="nama_istri" value="<?= htmlspecialchars($istri['nama_istri'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="binti_istri"><i class="fas fa-users"></i> Binti:</label>
                            <input type="text" class="form-control" id="binti_istri" name="binti_istri" value="<?= htmlspecialchars($istri['binti_istri'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="nik_istri"><i class="fas fa-id-card"></i> NIK:</label>
                            <input type="text" class="form-control" id="nik_istri" name="nik_istri" value="<?= htmlspecialchars($istri['nik_istri'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="email_istri"><i class="fas fa-envelope"></i> Email:</label>
                            <input type="email" class="form-control" id="email_istri" name="email_istri" value="<?= htmlspecialchars($istri['email_istri'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="hp_istri"><i class="fas fa-phone"></i> Nomor HP:</label>
                            <input type="text" class="form-control" id="hp_istri" name="hp_istri" value="<?= htmlspecialchars($istri['hp_istri'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="tempat_lahir_istri"><i class="fas fa-map-marker-alt"></i> Tempat Lahir:</label>
                            <input type="text" class="form-control" id="tempat_lahir_istri" name="tempat_lahir_istri" value="<?= htmlspecialchars($istri['tempat_lahir_istri'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="tgl_lahir_istri"><i class="fas fa-calendar-alt"></i> Tanggal Lahir:</label>
                            <input type="date" class="form-control" id="tgl_lahir_istri" name="tgl_lahir_istri" value="<?= htmlspecialchars($istri['tgl_lahir_istri'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="umur_istri"><i class="fas fa-birthday-cake"></i> Umur:</label>
                            <input type="number" class="form-control" id="umur_istri" name="umur_istri" value="<?= htmlspecialchars($istri['umur_istri'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="status_istri"><i class="fas fa-info-circle"></i> Status Pernikahan:</label>
                            <select class="form-control" id="status_istri" name="status_istri" required>
                                <option value="Belum Menikah" <?= ($istri['status_istri'] ?? '') === 'Belum Menikah' ? 'selected' : '' ?>>Belum Menikah</option>
                                <option value="Janda" <?= ($istri['status_istri'] ?? '') === 'Janda' ? 'selected' : '' ?>>Janda</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="warga_istri"><i class="fas fa-globe"></i> Kewarganegaraan:</label>
                            <input type="text" class="form-control" id="warga_istri" name="warga_istri" value="<?= htmlspecialchars($istri['warga_istri'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="negara_istri"><i class="fas fa-flag"></i> Negara:</label>
                            <input type="text" class="form-control" id="negara_istri" name="negara_istri" value="<?= htmlspecialchars($istri['negara_istri'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="paspor_istri"><i class="fas fa-passport"></i> Nomor Paspor (jika ada):</label>
                            <input type="text" class="form-control" id="paspor_istri" name="paspor_istri" value="<?= htmlspecialchars($istri['paspor_istri'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="agama_istri"><i class="fas fa-church"></i> Agama:</label>
                            <input type="text" class="form-control" id="agama_istri" name="agama_istri" value="<?= htmlspecialchars($istri['agama_istri'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="pekerjaan_istri"><i class="fas fa-briefcase"></i> Pekerjaan:</label>
                            <input type="text" class="form-control" id="pekerjaan_istri" name="pekerjaan_istri" value="<?= htmlspecialchars($istri['pekerjaan_istri'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="pendidikan_istri"><i class="fas fa-graduation-cap"></i> Pendidikan Terakhir:</label>
                            <input type="text" class="form-control" id="pendidikan_istri" name="pendidikan_istri" value="<?= htmlspecialchars($istri['pendidikan_istri'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="alamat_istri"><i class="fas fa-address-card"></i> Alamat Lengkap:</label>
                            <textarea class="form-control" id="alamat_istri" name="alamat_istri" rows="3"><?= htmlspecialchars($istri['alamat_istri'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-4"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                <a href="data_pasangan.php" class="btn btn-secondary mt-4 ms-2"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk mengaktifkan/menonaktifkan mode gelap
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);

            // Perbarui teks dan ikon tombol
            const themeToggleBtn = document.querySelector('.theme-toggle');
            if (newTheme === 'light') {
                themeToggleBtn.innerHTML = '<i class="fa fa-moon me-1"></i> Mode Gelap';
            } else {
                themeToggleBtn.innerHTML = '<i class="fa fa-sun me-1"></i> Mode Terang';
            }
        }

        // Setel status tombol mode gelap saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const themeToggleBtn = document.querySelector('.theme-toggle');
            if (currentTheme === 'light') {
                themeToggleBtn.innerHTML = '<i class="fa fa-moon me-1"></i> Mode Gelap';
            } else {
                themeToggleBtn.innerHTML = '<i class="fa fa-sun me-1"></i> Mode Terang';
            }
        });
    </script>
</body>
</html>