<?php
// Memulai atau melanjutkan sesi PHP.
session_start(); // Memulai atau melanjutkan sesi PHP. Ini penting untuk mengelola data sesi pengguna (misalnya, apakah admin sudah login).

// Menyertakan file koneksi database.
include('../inc/koneksi.php'); // Menyertakan file 'koneksi.php' yang berisi detail koneksi ke database Anda. Path '../inc/koneksi.php' berarti file tersebut berada satu level di atas direktori saat ini, di dalam folder 'inc'.

// ====================================================================================
// Proteksi Halaman: Pastikan hanya admin yang bisa mengakses.
// ====================================================================================
if (!isset($_SESSION['admin_id'])) { // Memeriksa apakah variabel sesi 'admin_id' belum diatur. Ini berarti pengguna belum login sebagai admin.
    header("Location: ../user/login.php"); // Jika bukan admin, arahkan pengguna ke halaman login. Path '../user/login.php' mengasumsikan file login berada di folder 'user' satu level di atas.
    exit; // Menghentikan eksekusi skrip setelah pengalihan header untuk mencegah kode lain dijalankan.
}

$pendaftaran_data = null; // Menginisialisasi variabel untuk menyimpan data pendaftaran yang akan diedit. Defaultnya null.
$error_message = ''; // Menginisialisasi variabel untuk menyimpan pesan error.
$success_message = ''; // Menginisialisasi variabel untuk menyimpan pesan sukses.

// Memeriksa apakah ID pendaftaran dikirim melalui URL (saat tombol 'Edit' diklik dari dashboard)
if (isset($_GET['id'])) { // Memeriksa apakah parameter 'id' ada di URL (contoh: edit_pendaftaran.php?id=123).
    $id_jadwal_nikah = intval($_GET['id']); // Mengambil nilai 'id' dari URL dan mengonversinya menjadi integer untuk keamanan (mencegah SQL injection).

    // Query untuk mengambil data pendaftaran lengkap dari berbagai tabel
    // Hanya mengambil kolom yang relevan untuk ditampilkan atau diedit
    $query_fetch = "
        SELECT 
            jn.id AS jadwal_id, jn.user_id, jn.tanggal_akad, jn.jam_akad, jn.tempat_nikah,
            cs.id AS suami_id, cs.nama_suami, cs.hp_suami AS no_hp_suami, -- Mengambil ID, nama, dan nomor HP suami. 'AS no_hp_suami' memberikan alias agar mudah diakses.
            ci.id AS istri_id, ci.nama_istri, ci.hp_istri AS no_hp_istri, -- Mengambil ID, nama, dan nomor HP istri. 'AS no_hp_istri' memberikan alias.
            u.id AS user_table_id, u.email AS email_pendaftar -- Mengambil ID dan email pendaftar dari tabel 'users'.
        FROM jadwal_nikah jn
        JOIN users u ON u.id = jn.user_id -- Menggabungkan tabel jadwal_nikah dengan tabel users berdasarkan user_id.
        JOIN calon_suami cs ON cs.user_id = jn.user_id -- Menggabungkan tabel jadwal_nikah dengan calon_suami berdasarkan user_id.
        JOIN calon_istri ci ON ci.user_id = jn.user_id -- Menggabungkan tabel jadwal_nikah dengan calon_istri berdasarkan user_id.
        WHERE jn.id = ? -- Memfilter hasil berdasarkan ID jadwal_nikah yang diterima.
    ";
    $stmt_fetch = $koneksi->prepare($query_fetch); // Mempersiapkan statement SQL untuk eksekusi yang aman (prepared statement).
    $stmt_fetch->bind_param("i", $id_jadwal_nikah); // Mengikat parameter ID ke placeholder (?) sebagai integer ('i').
    $stmt_fetch->execute(); // Mengeksekusi prepared statement.
    $result_fetch = $stmt_fetch->get_result(); // Mendapatkan hasil dari eksekusi query.

    if ($result_fetch && $result_fetch->num_rows > 0) { // Memeriksa apakah query berhasil dan mengembalikan setidaknya satu baris data.
        $pendaftaran_data = $result_fetch->fetch_assoc(); // Mengambil baris data sebagai array asosiatif dan menyimpannya ke $pendaftaran_data.
    } else {
        $error_message = "Data pendaftaran tidak ditemukan."; // Menyetel pesan error jika data tidak ditemukan.
    }
    $stmt_fetch->close(); // Menutup prepared statement untuk membebaskan sumber daya.
} else {
    $error_message = "ID pendaftaran tidak disediakan."; // Menyetel pesan error jika parameter 'id' tidak ada di URL.
}

// ====================================================================================
// Logika Pemrosesan Form Update (ketika form disubmit)
// Bagian ini dijalankan ketika admin menekan tombol 'Simpan Perubahan' pada formulir.
// ====================================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pendaftaran'])) { // Memeriksa apakah permintaan adalah POST dan tombol 'update_pendaftaran' telah disubmit.
    // Pastikan data pendaftaran sudah dimuat sebelum mencoba update
    if ($pendaftaran_data) { // Memastikan bahwa $pendaftaran_data sudah terisi (berarti ID valid).
        // Ambil data dari form dan amankan dari SQL injection
        $nama_suami_baru = mysqli_real_escape_string($koneksi, $_POST['nama_suami']); // Mengambil dan mengamankan input nama suami.
        $nama_istri_baru = mysqli_real_escape_string($koneksi, $_POST['nama_istri']); // Mengambil dan mengamankan input nama istri.
        $email_pendaftar_baru = mysqli_real_escape_string($koneksi, $_POST['email_pendaftar']); // Mengambil dan mengamankan input email pendaftar.
        $hp_suami_baru = mysqli_real_escape_string($koneksi, $_POST['hp_suami']); // Mengambil dan mengamankan input nomor HP suami.
        $hp_istri_baru = mysqli_real_escape_string($koneksi, $_POST['hp_istri']); // Mengambil dan mengamankan input nomor HP istri.
        $tanggal_akad_baru = mysqli_real_escape_string($koneksi, $_POST['tanggal_akad']); // Mengambil dan mengamankan input tanggal akad.
        $jam_akad_baru = mysqli_real_escape_string($koneksi, $_POST['jam_akad']); // Mengambil dan mengamankan input jam akad.
        $tempat_nikah_baru = mysqli_real_escape_string($koneksi, $_POST['tempat_nikah']); // Mengambil dan mengamankan input lokasi akad.

        // Ambil ID dari data yang sudah dimuat (ini adalah ID asli dari database)
        $user_id = $pendaftaran_data['user_id']; // Mengambil user_id dari data yang sudah dimuat.
        $suami_id = $pendaftaran_data['suami_id']; // Mengambil suami_id dari data yang sudah dimuat.
        $istri_id = $pendaftaran_data['istri_id']; // Mengambil istri_id dari data yang sudah dimuat.
        $user_table_id = $pendaftaran_data['user_table_id']; // Mengambil ID dari tabel 'users' untuk update email.

        $update_success = true; // Flag untuk melacak keberhasilan semua operasi update. Defaultnya true.

        // 1. Update tabel jadwal_nikah
        $stmt_jn = $koneksi->prepare("UPDATE jadwal_nikah SET tanggal_akad = ?, jam_akad = ?, tempat_nikah = ? WHERE id = ?"); // Mempersiapkan query UPDATE untuk jadwal_nikah.
        $stmt_jn->bind_param("sssi", $tanggal_akad_baru, $jam_akad_baru, $tempat_nikah_baru, $id_jadwal_nikah); // Mengikat parameter. 's' untuk string, 'i' untuk integer.
        if (!$stmt_jn->execute()) { // Mengeksekusi query. Jika gagal:
            $error_message .= "Gagal memperbarui Jadwal Nikah: " . $stmt_jn->error . "<br>"; // Tambahkan pesan error.
            $update_success = false; // Set flag update_success menjadi false.
        }
        $stmt_jn->close(); // Menutup statement.

        // 2. Update tabel calon_suami
        $stmt_cs = $koneksi->prepare("UPDATE calon_suami SET nama_suami = ?, hp_suami = ? WHERE id = ?"); // Mempersiapkan query UPDATE untuk calon_suami.
        $stmt_cs->bind_param("ssi", $nama_suami_baru, $hp_suami_baru, $suami_id); // Mengikat parameter.
        if (!$stmt_cs->execute()) { // Mengeksekusi query. Jika gagal:
            $error_message .= "Gagal memperbarui Calon Suami: " . $stmt_cs->error . "<br>"; // Tambahkan pesan error.
            $update_success = false; // Set flag update_success menjadi false.
        }
        $stmt_cs->close(); // Menutup statement.

        // 3. Update tabel calon_istri
        $stmt_ci = $koneksi->prepare("UPDATE calon_istri SET nama_istri = ?, hp_istri = ? WHERE id = ?"); // Mempersiapkan query UPDATE untuk calon_istri.
        $stmt_ci->bind_param("ssi", $nama_istri_baru, $hp_istri_baru, $istri_id); // Mengikat parameter.
        if (!$stmt_ci->execute()) { // Mengeksekusi query. Jika gagal:
            $error_message .= "Gagal memperbarui Calon Istri: " . $stmt_ci->error . "<br>"; // Tambahkan pesan error.
            $update_success = false; // Set flag update_success menjadi false.
        }
        $stmt_ci->close(); // Menutup statement.

        // 4. Update tabel users (untuk email pendaftar)
        $stmt_u = $koneksi->prepare("UPDATE users SET email = ? WHERE id = ?"); // Mempersiapkan query UPDATE untuk tabel users.
        $stmt_u->bind_param("si", $email_pendaftar_baru, $user_table_id); // Mengikat parameter.
        if (!$stmt_u->execute()) { // Mengeksekusi query. Jika gagal:
            $error_message .= "Gagal memperbarui Email Pendaftar: " . $stmt_u->error . "<br>"; // Tambahkan pesan error.
            $update_success = false; // Set flag update_success menjadi false.
        }
        $stmt_u->close(); // Menutup statement.

        if ($update_success) { // Jika semua operasi update berhasil:
            $_SESSION['success'] = "Data pendaftaran berhasil diperbarui."; // Set pesan sukses di sesi.
            // Redirect untuk merefresh data yang ditampilkan di form (agar data terbaru muncul)
            header("Location: edit_pendaftaran.php?id=" . $id_jadwal_nikah); // Arahkan kembali ke halaman ini dengan ID yang sama.
            exit; // Menghentikan eksekusi skrip.
        } else { // Jika ada setidaknya satu operasi update yang gagal:
            $_SESSION['error'] = "Terjadi kesalahan saat memperbarui data: " . $error_message; // Set pesan error di sesi dengan detail kesalahan.
            header("Location: edit_pendaftaran.php?id=" . $id_jadwal_nikah); // Arahkan kembali ke halaman ini.
            exit; // Menghentikan eksekusi skrip.
        }
    } else {
        $error_message = "Tidak ada data pendaftaran yang dapat diperbarui."; // Pesan error jika $pendaftaran_data kosong saat update.
    }
}

// Ambil pesan sukses/error dari sesi setelah redirect
if (isset($_SESSION['success'])) { // Memeriksa apakah ada pesan sukses di sesi.
    $success_message = $_SESSION['success']; // Mengambil pesan sukses.
    unset($_SESSION['success']); // Menghapus pesan sukses dari sesi agar tidak muncul lagi setelah refresh.
}
if (isset($_SESSION['error'])) { // Memeriksa apakah ada pesan error di sesi.
    $error_message = $_SESSION['error']; // Mengambil pesan error.
    unset($_SESSION['error']); // Menghapus pesan error dari sesi.
}
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8"> <!-- Menentukan encoding karakter untuk dokumen. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Mengatur viewport untuk responsivitas di berbagai perangkat. -->
    <title>Edit Pendaftaran - Admin KUA</title> <!-- Judul halaman yang akan muncul di tab browser. -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"> <!-- Mengimpor Font Awesome untuk ikon. -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Mengimpor Bootstrap CSS untuk styling. -->
    <style>
        /* Gaya dasar untuk body */
        body {
            background-color: var(--bs-body-bg); /* Menggunakan variabel CSS Bootstrap untuk warna latar belakang body. */
            color: var(--bs-body-color); /* Menggunakan variabel CSS Bootstrap untuk warna teks body. */
            min-height: 100vh; /* Memastikan body memiliki tinggi minimal 100% dari viewport. */
            display: flex; /* Menggunakan flexbox untuk tata letak. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
        }
        /* Gaya untuk container utama */
        .container-fluid {
            flex-grow: 1; /* Memungkinkan container untuk mengisi ruang yang tersedia. */
            display: flex; /* Menggunakan flexbox. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
        }
        /* Gaya untuk baris utama */
        .row {
            flex-grow: 1; /* Memungkinkan baris untuk mengisi ruang yang tersedia. */
            display: flex; /* Menggunakan flexbox. */
        }
        /* Gaya untuk sidebar navigasi */
        .sidebar {
            background-color: #14532d; /* Warna latar belakang hijau gelap. */
            color: white; /* Warna teks putih. */
            display: flex; /* Menggunakan flexbox. */
            flex-direction: column; /* Mengatur arah flex item secara vertikal. */
            justify-content: space-between; /* Mendistribusikan item dengan ruang di antara mereka. */
            min-height: 100%; /* Memastikan sidebar memiliki tinggi minimal 100%. */
        }
        /* Gaya untuk tautan di sidebar */
        .sidebar a {
            color: white; /* Warna teks putih. */
            text-decoration: none; /* Menghilangkan garis bawah tautan. */
        }
        /* Gaya untuk tautan di sidebar saat di-hover atau aktif */
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #1e3a2f; /* Warna latar belakang saat di-hover/aktif. */
            display: block; /* Memastikan tautan mengisi lebar penuh. */
        }
        /* Gaya untuk tautan navigasi yang aktif */
        .nav-link.active {
            font-weight: bold; /* Teks tebal. */
            background-color: #1e3a2f; /* Warna latar belakang. */
        }
        /* Gaya untuk tombol pengalih tema */
        .theme-toggle {
            position: absolute; /* Posisi absolut. */
            top: 14px; /* Jarak dari atas. */
            right: 20px; /* Jarak dari kanan. */
        }
        /* Gaya untuk mode gelap */
        html[data-bs-theme="dark"] body {
            background-color: #212529; /* Warna latar belakang gelap. */
            color: #f8f9fa; /* Warna teks terang. */
        }
        html[data-bs-theme="dark"] .sidebar {
            background-color: #212529; /* Warna sidebar gelap. */
        }
        html[data-bs-theme="dark"] .sidebar a:hover,
        html[data-bs-theme="dark"] .sidebar a.active {
            background-color: #343a40; /* Warna latar belakang hover/aktif di mode gelap. */
        }
    </style>
</head>
<body>

<div class="container-fluid d-flex flex-column min-vh-100">
    <div class="row flex-grow-1">
        <nav class="col-md-2 sidebar py-4">
            <div>
                <div class="text-center mb-3">
                    <img src="../gambar/logokua.jpg" alt="Logo" class="img-fluid" style="width:80px; height:80px; object-fit: contain;"> <!-- Menampilkan logo KUA. -->
                    <h5 class="mt-2">ADMIN KUA</h5> <!-- Menampilkan teks "ADMIN KUA". -->
                </div>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard_admin.php"><i class="fa fa-dashboard me-2"></i> Dashboard</a> <!-- Tautan navigasi ke Dashboard. -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link dropdown-toggle active" data-bs-toggle="collapse" href="#pendaftaranMenu" role="button" aria-expanded="true" aria-controls="pendaftaranMenu">
                            <i class="fa fa-folder-open me-2"></i> Pendaftaran <!-- Tautan navigasi dropdown untuk Pendaftaran. -->
                        </a>
                        <div class="collapse show ms-2" id="pendaftaranMenu"> <!-- Konten dropdown Pendaftaran, diatur agar selalu terbuka ('show'). -->
                            <ul class="nav flex-column ms-3">
                                <li class="nav-item mb-1"><a class="nav-link" href="data_pasangan.php"><i class="fa fa-users me-2"></i> Data Pasangan</a></li> <!-- Sub-menu Data Pasangan. -->
                                <li class="nav-item mb-1"><a class="nav-link" href="tua_wali_saksi.php"><i class="fa fa-users me-2"></i> Data Orang Tua & Wali & Saksi</a></li> <!-- Sub-menu Data Orang Tua & Wali & Saksi. -->
                                <li class="nav-item mb-1"><a class="nav-link" href="dokumen_nikah.php"><i class="fa fa-file-alt me-2"></i> Dokumen Pasangan</a></li> <!-- Sub-menu Dokumen Pasangan. -->
                                <li class="nav-item"><a class="nav-link" href="jadwal&lokasi.php"><i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi</a></li> <!-- Sub-menu Jadwal & Lokasi. -->
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kalender.php"><i class="fa fa-calendar me-2"></i> Kalender</a> <!-- Tautan navigasi ke Kalender. -->
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="laporan.php"><i class="fa fa-file me-2"></i> Laporan / Arsip</a> <!-- Tautan navigasi ke Laporan / Arsip. -->
                    </li>
                </ul>
            </div>
            <div class="mt-4 px-3 text-center">
                <a class="nav-link fw-bold fs-5 d-inline-block" href="logout_admin.php"><i class="fa fa-sign-out-alt me-2"></i> Logout</a> <!-- Tautan Logout. -->
            </div>
        </nav>

        <main class="col-md-10 p-4 position-relative">
            <button class="btn btn-outline-secondary theme-toggle align-middle" onclick="toggleTheme()">
                <i class="fa fa-moon me-1"></i> Mode Gelap <!-- Tombol untuk mengganti tema (mode gelap/terang). -->
            </button>
            <h2 class="mt-0 d-inline-block align-middle">Edit Data Pendaftaran</h2> <!-- Judul halaman edit. -->

            <?php if (!empty($success_message)): ?> <!-- Memeriksa apakah ada pesan sukses untuk ditampilkan. -->
                <div class="alert alert-success mt-3" role="alert">
                    <?= $success_message; ?> <!-- Menampilkan pesan sukses. -->
                </div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?> <!-- Memeriksa apakah ada pesan error untuk ditampilkan. -->
                <div class="alert alert-danger mt-3" role="alert">
                    <?= $error_message; ?> <!-- Menampilkan pesan error. -->
                </div>
            <?php endif; ?>

            <?php if ($pendaftaran_data): ?> <!-- Memeriksa apakah data pendaftaran berhasil dimuat. -->
            <div class="card mt-4">
                <div class="card-header">
                    Form Edit Pendaftaran ID: <?= htmlspecialchars($pendaftaran_data['jadwal_id']) ?> <!-- Header card yang menampilkan ID pendaftaran. -->
                </div>
                <div class="card-body">
                    <form action="edit_pendaftaran.php?id=<?= htmlspecialchars($pendaftaran_data['jadwal_id']) ?>" method="POST"> <!-- Formulir untuk mengedit data. Aksi formulir mengarah kembali ke halaman ini dengan ID yang sama. -->
                        <input type="hidden" name="update_pendaftaran" value="1"> <!-- Hidden input untuk menandai bahwa ini adalah permintaan update. -->
                        
                        <div class="mb-3">
                            <label for="nama_suami" class="form-label">Nama Calon Suami</label> <!-- Label untuk input nama calon suami. -->
                            <input type="text" class="form-control" id="nama_suami" name="nama_suami" value="<?= htmlspecialchars($pendaftaran_data['nama_suami']) ?>" required> <!-- Input field untuk nama calon suami, diisi dengan data yang ada. -->
                        </div>
                        <div class="mb-3">
                            <label for="nama_istri" class="form-label">Nama Calon Istri</label> <!-- Label untuk input nama calon istri. -->
                            <input type="text" class="form-control" id="nama_istri" name="nama_istri" value="<?= htmlspecialchars($pendaftaran_data['nama_istri']) ?>" required> <!-- Input field untuk nama calon istri. -->
                        </div>
                        <div class="mb-3">
                            <label for="email_pendaftar" class="form-label">Email Pendaftar</label> <!-- Label untuk input email pendaftar. -->
                            <input type="email" class="form-control" id="email_pendaftar" name="email_pendaftar" value="<?= htmlspecialchars($pendaftaran_data['email_pendaftar']) ?>" required> <!-- Input field untuk email pendaftar. -->
                        </div>
                        <div class="mb-3">
                            <label for="hp_suami" class="form-label">No HP Calon Suami</label> <!-- Label untuk input nomor HP calon suami. -->
                            <input type="text" class="form-control" id="hp_suami" name="hp_suami" value="<?= htmlspecialchars($pendaftaran_data['no_hp_suami']) ?>" required> <!-- Input field untuk nomor HP calon suami. -->
                        </div>
                        <div class="mb-3">
                            <label for="hp_istri" class="form-label">No HP Calon Istri</label> <!-- Label untuk input nomor HP calon istri. -->
                            <input type="text" class="form-control" id="hp_istri" name="hp_istri" value="<?= htmlspecialchars($pendaftaran_data['no_hp_istri']) ?>" required> <!-- Input field untuk nomor HP calon istri. -->
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_akad" class="form-label">Tanggal Akad</label> <!-- Label untuk input tanggal akad. -->
                            <input type="date" class="form-control" id="tanggal_akad" name="tanggal_akad" value="<?= htmlspecialchars($pendaftaran_data['tanggal_akad']) ?>" required> <!-- Input field untuk tanggal akad (tipe date). -->
                        </div>
                        <div class="mb-3">
                            <label for="jam_akad" class="form-label">Waktu Akad</label> <!-- Label untuk input waktu akad. -->
                            <input type="time" class="form-control" id="jam_akad" name="jam_akad" value="<?= htmlspecialchars($pendaftaran_data['jam_akad']) ?>" required> <!-- Input field untuk waktu akad (tipe time). -->
                        </div>
                        <div class="mb-3">
                            <label for="tempat_nikah" class="form-label">Lokasi Akad</label> <!-- Label untuk input lokasi akad. -->
                            <input type="text" class="form-control" id="tempat_nikah" name="tempat_nikah" value="<?= htmlspecialchars($pendaftaran_data['tempat_nikah']) ?>" required> <!-- Input field untuk lokasi akad. -->
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button> <!-- Tombol untuk menyimpan perubahan. -->
                        <a href="dashboard_admin.php" class="btn btn-secondary ms-2">Kembali ke Dashboard</a> <!-- Tombol untuk kembali ke dashboard admin. -->
                    </form>
                </div>
            </div>
            <?php endif; ?> <!-- Mengakhiri blok if ($pendaftaran_data). -->

        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script> <!-- Mengimpor library jQuery. -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Mengimpor Bootstrap JavaScript bundle (termasuk Popper.js). -->
<script>
    // Fungsi untuk mengganti tema (mode terang/gelap)
    function toggleTheme() {
        const html = document.documentElement; // Mengambil elemen root HTML.
        const currentTheme = html.getAttribute('data-bs-theme'); // Mendapatkan nilai atribut 'data-bs-theme' saat ini.
        const newTheme = currentTheme === 'light' ? 'dark' : 'light'; // Menentukan tema baru (jika light jadi dark, jika dark jadi light).
        html.setAttribute('data-bs-theme', newTheme); // Mengatur atribut 'data-bs-theme' pada elemen HTML dengan tema baru.
        const btn = document.querySelector('.theme-toggle'); // Mengambil elemen tombol pengalih tema.
        if (btn) { // Memeriksa apakah tombol ditemukan di DOM.
            btn.innerHTML = newTheme === 'light' // Mengubah teks dan ikon tombol berdasarkan tema baru.
                ? '<i class="fa fa-moon me-1"></i> Mode Gelap' // Jika tema light, tampilkan ikon bulan dan teks "Mode Gelap".
                : '<i class="fa fa-sun me-1"></i> Mode Terang'; // Jika tema dark, tampilkan ikon matahari dan teks "Mode Terang".
        }
        localStorage.setItem('theme', newTheme); // Menyimpan preferensi tema di localStorage browser.
    }

    $(document).ready(function () { // Menjalankan kode setelah dokumen HTML selesai dimuat.
        // Set tema saat halaman dimuat
        const storedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); // Mengambil tema yang disimpan di localStorage, jika tidak ada, gunakan preferensi tema sistem operasi.
        document.documentElement.setAttribute('data-bs-theme', storedTheme); // Mengatur tema pada elemen HTML berdasarkan tema yang ditemukan.
        const btn = document.querySelector('.theme-toggle'); // Mengambil tombol pengalih tema.
        if (btn) { // Memeriksa apakah tombol ditemukan.
            btn.innerHTML = storedTheme === 'light' // Mengubah teks dan ikon tombol sesuai tema yang disimpan.
                ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                : '<i class="fa fa-sun me-1"></i> Mode Terang';
        }
    });
</script>
</body>
</html>
