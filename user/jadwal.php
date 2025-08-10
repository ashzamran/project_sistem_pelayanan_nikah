<?php
session_start();
include('../inc/koneksi.php'); // Pastikan path ke koneksi.php sudah benar

$error = '';
$data_sudah_ada = false;
$tanggal_akad_val = '';
$jam_akad_val = '';
$tempat_nikah_val = '';
$mas_kawin_val = '';
$alamat_val = '';

// Variabel untuk mengontrol editability form
$is_form_editable = true;
$user_registration_status = 'draft'; // Default status pendaftaran user

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); // Arahkan ke halaman login jika belum
    exit;
}
$user_id = $_SESSION['user_id'];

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

// Cek apakah data jadwal sudah ada di DB
// Menggunakan prepared statement untuk keamanan
$stmt = $koneksi->prepare("SELECT tanggal_akad, jam_akad, tempat_nikah, mas_kawin, alamat FROM jadwal_nikah WHERE user_id = ?");
if ($stmt === false) {
    die("Prepare SELECT jadwal_nikah gagal: " . $koneksi->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->bind_result($tanggal_akad_val, $jam_akad_val, $tempat_nikah_val, $mas_kawin_val, $alamat_val);
    $stmt->fetch();
    $data_sudah_ada = true;
}
$stmt->close(); // Tutup statement setelah digunakan

// Tangani penyimpanan atau pembaruan data HANYA JIKA FORM EDITABLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_form_editable) {
    // Sanitasi input untuk mencegah XSS (Cross-Site Scripting)
    $tanggal_akad = htmlspecialchars($_POST['tanggal_akad'] ?? '');
    $jam_akad = htmlspecialchars($_POST['jam_akad'] ?? '');
    $tempat_nikah = htmlspecialchars($_POST['tempat_nikah'] ?? '');
    $mas_kawin = htmlspecialchars($_POST['mas_kawin'] ?? '');
    $alamat = htmlspecialchars($_POST['alamat'] ?? '');

    // Validasi sederhana (Anda bisa menambahkan validasi lebih kompleks di sini)
    if (empty($tanggal_akad) || empty($jam_akad) || empty($tempat_nikah) || empty($mas_kawin) || empty($alamat)) {
        $error = "Semua bidang wajib diisi.";
    } else {
        if ($data_sudah_ada) {
            // Jika data sudah ada, lakukan UPDATE
            $stmt = $koneksi->prepare("UPDATE jadwal_nikah SET tanggal_akad = ?, jam_akad = ?, tempat_nikah = ?, mas_kawin = ?, alamat = ? WHERE user_id = ?");
            if (!$stmt) {
                $error = "Prepare UPDATE gagal: " . $koneksi->error;
            } else {
                $stmt->bind_param("sssssi", $tanggal_akad, $jam_akad, $tempat_nikah, $mas_kawin, $alamat, $user_id);
                $action = "memperbarui";
            }
        } else {
            // Jika data belum ada, lakukan INSERT
            $stmt = $koneksi->prepare("INSERT INTO jadwal_nikah (user_id, tanggal_akad, jam_akad, tempat_nikah, mas_kawin, alamat) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                $error = "Prepare INSERT gagal: " . $koneksi->error;
            } else {
                $stmt->bind_param("isssss", $user_id, $tanggal_akad, $jam_akad, $tempat_nikah, $mas_kawin, $alamat);
                $action = "menyimpan";
            }
        }

        if (empty($error)) { // Hanya jalankan execute jika tidak ada error prepare
            if ($stmt->execute()) {
                // Set session jadwal untuk digunakan di halaman berikutnya (jika diperlukan)
                $_SESSION['jadwal'] = [
                    'tanggal_akad' => $tanggal_akad,
                    'jam_akad' => $jam_akad,
                    'tempat_nikah' => $tempat_nikah,
                    'mas_kawin' => $mas_kawin,
                    'alamat' => $alamat
                ];

                header("Location: calon_suami.php"); // Redirect ke form berikutnya
                exit;
            } else {
                $error = "Gagal " . $action . " data jadwal. Error: " . $stmt->error; // Tambahkan pesan error dari MySQL
            }
            $stmt->close(); // Tutup statement setelah digunakan
        }
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_form_editable) {
    // Jika ada POST request tapi form tidak editable
    $error = "Data permohonan Anda telah dikirim dan tidak dapat diubah.";
}
$koneksi->close(); // Tutup koneksi database di akhir script
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Form Daftar Nikah - Jadwal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            background: linear-gradient(to bottom right, #f0fdfa, #d1fae5);
            font-family: 'Segoe UI', sans-serif;
        }
        .step-nav .nav-link {
            border-radius: 25px;
            font-weight: 500;
            padding: 8px 20px; /* Sedikit lebih padat */
            margin: 0 5px; /* Jarak antar item */
            white-space: nowrap; /* Mencegah teks pecah baris */
        }
        .step-nav .nav-link.active {
            background-color: #16a34a !important;
            color: white !important;
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.3); /* Sedikit shadow */
        }
        .step-nav .nav-link.text-success {
            border-color: #16a34a !important;
            color: #16a34a !important;
            background-color: white; /* Pastikan background putih */
        }
        .form-container {
            background-color: #fff;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.05);
            margin-top: 20px; /* Memberi jarak dari navigasi */
            /* Removed position: relative; as overlay is removed */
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
            padding: 10px 25px; /* Padding lebih besar */
            transition: background-color 0.3s ease; /* Transisi hover */
        }
        .btn-next:hover {
            background-color: #15803d;
        }
        .form-title {
            font-weight: bold;
            color: #065f46;
        }
        .alert-success { /* Styling untuk pesan sukses */
            background-color: #d1fae5;
            color: #065f46;
            border-color: #a7f3d0;
        }
        .alert-info-fixed {
            position: sticky; /* Atau fixed */
            top: 20px;
            z-index: 1000;
            width: 90%;
            margin: 0 auto;
            text-align: center;
        }
        /* Removed .read-only-overlay style as it's no longer needed */
    </style>
</head>
<body>

<div class="container my-5">
    <div class="text-center mb-4">
        <h3 class="form-title">Form Daftar Nikah Online</h3>
        <p class="text-muted">Silakan isi data jadwal akad nikah Anda</p>
    </div>

    <ul class="nav justify-content-center mb-4 step-nav flex-wrap">
        <li class="nav-item"><a class="nav-link active bg-success text-white" href="jadwal.php">Jadwal & Lokasi</a></li>
        <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Calon Suami</a></li>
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

    <?php
    // Menampilkan pesan sukses jika ada
    if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars($_SESSION['success_message']); ?>
        </div>
        <?php unset($_SESSION['success_message']); // Hapus pesan setelah ditampilkan
    endif;
    ?>

    <?php if (!$is_form_editable): ?>
        <div class="alert alert-info alert-info-fixed" role="alert">
            <i class="bi bi-info-circle-fill"></i> Data pendaftaran Anda sudah **difinalisasi** dan tidak dapat diubah. Anda hanya dapat melihatnya.
        </div>
    <?php endif; ?>

    <div class="form-container">
        <?php /* Removed read-only-overlay as per user request to match calon_suami.php */ ?>

        <form action="jadwal.php" method="POST" id="formJadwal">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="tanggal_akad">Tanggal Akad <span class="text-danger">*</span></label>
                    <input type="date" id="tanggal_akad" name="tanggal_akad" class="form-control" required
                            value="<?= htmlspecialchars($tanggal_akad_val) ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="jam_akad">Jam Akad <span class="text-danger">*</span></label>
                    <input type="time" id="jam_akad" name="jam_akad" class="form-control" required
                            value="<?= htmlspecialchars($jam_akad_val) ?>" <?= ($is_form_editable ? '' : 'disabled') ?>>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="tempat_nikah">Tempat Nikah <span class="text-danger">*</span></label>
                    <select id="tempat_nikah" name="tempat_nikah" class="form-select" required <?= ($is_form_editable ? '' : 'disabled') ?>>
                        <option value="" disabled <?= empty($tempat_nikah_val) ? 'selected' : '' ?>>Pilih Tempat</option>
                        <option value="KUA" <?= ($tempat_nikah_val == 'KUA') ? 'selected' : '' ?>>KUA</option>
                        <option value="Rumah" <?= ($tempat_nikah_val == 'Rumah') ? 'selected' : '' ?>>Rumah</option>
                        <option value="Masjid" <?= ($tempat_nikah_val == 'Masjid') ? 'selected' : '' ?>>Masjid</option>
                        <option value="Gedung" <?= ($tempat_nikah_val == 'Gedung') ? 'selected' : '' ?>>Gedung</option>
                        <option value="Lainnya" <?= ($tempat_nikah_val == 'Lainnya') ? 'selected' : '' ?>>Lainnya</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="mas_kawin">Mas Kawin <span class="text-danger">*</span></label>
                    <textarea id="mas_kawin" name="mas_kawin" class="form-control" rows="1" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($mas_kawin_val) ?></textarea>
                </div>

                <div class="col-md-12">
                    <label class="form-label" for="alamat">Alamat Lengkap Akad Nikah <span class="text-danger">*</span></label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="3" required <?= ($is_form_editable ? '' : 'disabled') ?>><?= htmlspecialchars($alamat_val) ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <?php if ($is_form_editable): // Jika form bisa diedit (belum difinalisasi) ?>
                    <?php if ($data_sudah_ada): // Jika data jadwal sudah ada, berarti update ?>
                        <button type="submit" class="btn btn-next px-4">
                            Update & Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                        </button>
                    <?php else: // Jika data jadwal belum ada, berarti pertama kali mengisi ?>
                        <button type="submit" class="btn btn-next px-4">
                            Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                        </button>
                    <?php endif; ?>
                <?php else: // Jika form tidak bisa diedit (sudah difinalisasi) ?>
                    <a href="calon_suami.php" class="btn btn-next px-4">
                        Lanjut ke Data Calon Suami <i class="bi bi-arrow-right-circle-fill ms-2"></i>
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

    // Fungsi untuk mengaktifkan/menonaktifkan field di seluruh form
    const setFormElementsEnabled = (enable) => {
        const form = document.getElementById('formJadwal'); // ID form jadwal
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach(el => {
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
        });
    };

    // --- Main Logic on DOMContentLoaded ---

    // Terapkan status editability form secara global
    setFormElementsEnabled(isFormEditable);
});
</script>
</body>
</html>
