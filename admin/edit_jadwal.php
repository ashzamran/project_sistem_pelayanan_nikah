<?php
// Aktifkan laporan error untuk debugging (Hapus baris ini di produksi)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
$koneksi->set_charset("utf8mb4");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data jadwal + join data pasangan & email
$jadwal = [];
if ($id > 0) {
    $stmt_select = $koneksi->prepare("
        SELECT jn.*, cs.nama_suami, ci.nama_istri, u.email
        FROM jadwal_nikah jn
        LEFT JOIN users u ON jn.user_id = u.id
        LEFT JOIN calon_suami cs ON cs.user_id = u.id
        LEFT JOIN calon_istri ci ON ci.user_id = u.id
        WHERE jn.id = ?
    ");
    if ($stmt_select === false) {
        error_log("Prepare select failed: " . $koneksi->error);
        die("Terjadi kesalahan database saat menyiapkan data.");
    }
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $jadwal = $result->fetch_assoc();
    $stmt_select->close();

    if (!$jadwal) {
        echo "<script>alert('Data jadwal tidak ditemukan.'); window.location='jadwal&lokasi.php';</script>"; // Diubah ke jadwal&lokasi.php
        exit;
    }
} else {
    echo "<script>alert('ID jadwal tidak valid.'); window.location='jadwal&lokasi.php';</script>"; // Diubah ke jadwal&lokasi.php
    exit;
}

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal_akad'];
    $jam = $_POST['jam_akad'];
    $tempat = $_POST['tempat_nikah'];
    $alamat = $_POST['alamat'];
    $status = $_POST['status'];
    $nama_suami = $_POST['nama_suami'];
    $nama_istri = $_POST['nama_istri'];
    $email = $_POST['email'];

    // Dapatkan user_id dari data jadwal yang sudah diambil
    $user_id_for_update = $jadwal['user_id'] ?? null;

    if ($user_id_for_update) {
        // update jadwal
        $stmt_jadwal = $koneksi->prepare("UPDATE jadwal_nikah SET tanggal_akad=?, jam_akad=?, tempat_nikah=?, alamat=?, status=? WHERE id=?");
        if ($stmt_jadwal === false) {
            error_log("Prepare update jadwal failed: " . $koneksi->error);
            echo "<script>alert('Terjadi kesalahan database saat menyiapkan update jadwal.');</script>";
        } else {
            $stmt_jadwal->bind_param("sssssi", $tanggal, $jam, $tempat, $alamat, $status, $id);
            if (!$stmt_jadwal->execute()) {
                error_log("Error executing jadwal update: " . $stmt_jadwal->error);
                echo "<script>alert('Terjadi kesalahan saat memperbarui jadwal: " . addslashes($stmt_jadwal->error) . "');</script>";
            }
            $stmt_jadwal->close();
        }

        // update nama suami
        $stmt_suami = $koneksi->prepare("UPDATE calon_suami SET nama_suami = ? WHERE user_id = ?");
        if ($stmt_suami === false) {
            error_log("Prepare update suami failed: " . $koneksi->error);
            echo "<script>alert('Terjadi kesalahan database saat menyiapkan update nama suami.');</script>";
        } else {
            $stmt_suami->bind_param("si", $nama_suami, $user_id_for_update);
            if (!$stmt_suami->execute()) {
                error_log("Error executing suami update: " . $stmt_suami->error);
                echo "<script>alert('Terjadi kesalahan saat memperbarui nama suami: " . addslashes($stmt_suami->error) . "');</script>";
            }
            $stmt_suami->close();
        }

        // update nama istri
        $stmt_istri = $koneksi->prepare("UPDATE calon_istri SET nama_istri = ? WHERE user_id = ?");
        if ($stmt_istri === false) {
            error_log("Prepare update istri failed: " . $koneksi->error);
            echo "<script>alert('Terjadi kesalahan database saat menyiapkan update nama istri.');</script>";
        } else {
            $stmt_istri->bind_param("si", $nama_istri, $user_id_for_update);
            if (!$stmt_istri->execute()) {
                error_log("Error executing istri update: " . $stmt_istri->error);
                echo "<script>alert('Terjadi kesalahan saat memperbarui nama istri: " . addslashes($stmt_istri->error) . "');</script>";
            }
            $stmt_istri->close();
        }

        // update email user
        $stmt_email = $koneksi->prepare("UPDATE users SET email = ? WHERE id = ?");
        if ($stmt_email === false) {
            error_log("Prepare update email failed: " . $koneksi->error);
            echo "<script>alert('Terjadi kesalahan database saat menyiapkan update email.');</script>";
        } else {
            $stmt_email->bind_param("si", $email, $user_id_for_update);
            if (!$stmt_email->execute()) {
                error_log("Error executing email update: " . $stmt_email->error);
                echo "<script>alert('Terjadi kesalahan saat memperbarui email: " . addslashes($stmt_email->error) . "');</script>";
            }
            $stmt_email->close();
        }

        echo "<script>alert('Data jadwal & lokasi berhasil diperbarui'); window.location='jadwal&lokasi.php';</script>"; // BARIS INI DIUBAH
        exit;
    } else {
        echo "<script>alert('Tidak dapat memperbarui data karena user ID tidak ditemukan.');</script>";
    }
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Edit Jadwal Nikah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
            border: 1px solid var(--border-color); /* Border tipis untuk konsistensi */
        }
        h3 {
            color: var(--text-color-dark);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--main-green);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
        }
        h3 i {
            margin-right: 10px;
            color: var(--main-green);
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
            z-index: 1000;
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
    <h3><i class="fas fa-calendar-check"></i> Edit Jadwal Nikah</h3>
    <p>Gunakan formulir di bawah ini untuk memperbarui informasi jadwal dan lokasi.</p>

    <form method="post">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="nama_suami"><i class="fas fa-male"></i> Nama Suami</label>
                <input type="text" name="nama_suami" id="nama_suami" class="form-control" value="<?= htmlspecialchars($jadwal['nama_suami'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="nama_istri"><i class="fas fa-female"></i> Nama Istri</label>
                <input type="text" name="nama_istri" id="nama_istri" class="form-control" value="<?= htmlspecialchars($jadwal['nama_istri'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-3">
            <label for="email"><i class="fas fa-envelope"></i> Email Pendaftar</label>
            <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($jadwal['email'] ?? '') ?>">
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="tanggal_akad"><i class="fas fa-calendar-alt"></i> Tanggal Akad</label>
                <input type="date" name="tanggal_akad" id="tanggal_akad" class="form-control" value="<?= htmlspecialchars($jadwal['tanggal_akad'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="jam_akad"><i class="fas fa-clock"></i> Jam Akad</label>
                <input type="time" name="jam_akad" id="jam_akad" class="form-control" value="<?= htmlspecialchars($jadwal['jam_akad'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-3">
            <label for="tempat_nikah"><i class="fas fa-map-marker-alt"></i> Tempat Nikah</label>
            <input type="text" name="tempat_nikah" id="tempat_nikah" class="form-control" value="<?= htmlspecialchars($jadwal['tempat_nikah'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label for="alamat"><i class="fas fa-home"></i> Alamat</label>
            <textarea name="alamat" id="alamat" class="form-control" rows="3"><?= htmlspecialchars($jadwal['alamat'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
            <label for="status"><i class="fas fa-tasks"></i> Status</label>
            <select name="status" id="status" class="form-select">
                <option value="Proses" <?= ($jadwal['status'] ?? '') == 'Proses' ? 'selected' : '' ?>>Proses</option>
                <option value="Disetujui" <?= ($jadwal['status'] ?? '') == 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="Selesai" <?= ($jadwal['status'] ?? '') == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                 </select>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Simpan Perubahan
            </button>
            <a href="jadwal&lokasi.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </form>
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