<?php
session_start();
include('../inc/koneksi.php');

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$email = '';
$role = '';

// Ambil data user dari database
$stmt = $koneksi->prepare("SELECT email, role FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($email, $role);
    $stmt->fetch();
    $stmt->close();
} else {
    die("Query gagal: " . $koneksi->error);
}

// --- Start Notifikasi Logic ---
$notifications = [];
$unread_notifications_count = 0;

// 1. Ambil notifikasi permohonan disetujui
$stmt_approved = $koneksi->prepare("
    SELECT p.id, p.tanggal_akad, p.status_permohonan
    FROM permohonan_nikah p
    WHERE p.user_id = ? AND p.status_permohonan = 'Disetujui' AND p.notifikasi_dibaca = 0
");
if ($stmt_approved) {
    $stmt_approved->bind_param("i", $user_id);
    $stmt_approved->execute();
    $result_approved = $stmt_approved->get_result();
    while ($row = $result_approved->fetch_assoc()) {
        $notifications[] = [
            'id' => $row['id'],
            'type' => 'approved',
            'message' => 'Permohonan nikah Anda telah disetujui!',
            'link' => 'status_pendaftaran.php', // Link ke halaman status
            'is_read' => 0 // Ini akan selalu 0 karena kita hanya mengambil yang belum dibaca
        ];
        $unread_notifications_count++;
    }
    $stmt_approved->close();
}

// 2. Ambil notifikasi jadwal akad mendekat (misal 7 hari sebelum)
// Asumsi ada kolom 'tanggal_akad' di tabel permohonan_nikah
$stmt_akad = $koneksi->prepare("
    SELECT id, tanggal_akad
    FROM permohonan_nikah
    WHERE user_id = ? 
    AND status_permohonan = 'Disetujui' -- Hanya jika sudah disetujui
    AND tanggal_akad IS NOT NULL
    AND DATEDIFF(tanggal_akad, CURDATE()) BETWEEN 1 AND 7 -- 1 sampai 7 hari lagi
    AND notifikasi_akad_dibaca = 0 -- Kolom baru untuk notifikasi akad
");
if ($stmt_akad) {
    $stmt_akad->bind_param("i", $user_id);
    $stmt_akad->execute();
    $result_akad = $stmt_akad->get_result();
    while ($row = $result_akad->fetch_assoc()) {
        $notifications[] = [
            'id' => $row['id'],
            'type' => 'akad_soon',
            'message' => 'Akad nikah Anda akan dilaksanakan pada tanggal ' . date('d M Y', strtotime($row['tanggal_akad'])) . '!',
            'link' => 'status_pendaftaran.php',
            'is_read' => 0 // Ini akan selalu 0
        ];
        $unread_notifications_count++;
    }
    $stmt_akad->close();
}

// Tambahkan logika untuk menandai notifikasi dibaca di database
// Ini bisa dilakukan di file terpisah (misal mark_notification_read.php) yang dipanggil via AJAX
// Untuk demo ini, kita akan fokus pada tampilan dan pengambilan data.
// --- End Notifikasi Logic ---

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Nikah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f0f4f8;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar {
            width: 240px;
            height: 100vh;
            background: #14532d;
            color: #fff;
            position: fixed;
            padding: 20px 0;
        }
        .sidebar h6 {
            color: #d1fae5;
        }
        .sidebar a {
            display: block;
            padding: 12px 20px;
            color: #d1fae5;
            text-decoration: none;
            font-weight: 500;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #1e3a2f;
            color: #fff;
        }
        .main-content {
            margin-left: 240px;
            padding: 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background-color: #fff;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }
        /* Style untuk card utama (daftar nikah) */
        .info-card {
            background: rgba(12, 129, 37, 0.9);
            backdrop-filter: blur(10px);
            color: #fff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
            height: 100%; /* Penting untuk memastikan tinggi card seragam */
            display: flex;
            flex-direction: column;
            justify-content: space-between; /* Menjaga konten terdistribusi */
        }
        .btn-daftar {
            background: linear-gradient(45deg,rgb(73, 184, 82), rgb(90, 221, 129));
            border: none;
            padding: 12px 30px;
            font-weight: bold;
            color: #fff;
            border-radius: 50px;
            transition: 0.4s ease;
        }
        .btn-daftar:hover {
            background: linear-gradient(45deg,hsl(150, 87.60%, 25.30%),rgb(8, 170, 81));
        }
        .btn-download {
            background: linear-gradient(45deg, rgb(73, 184, 82), rgb(90, 221, 129)); /* Mengubah warna ini agar berbeda dari daftar nikah */
            border: none;
            padding: 12px 30px;
            font-weight: bold;
            color: #fff;
            border-radius: 50px;
            transition: 0.4s ease;
            /* margin-bottom: 10px; Dihapus karena tombol upload dihapus */
        }
        .btn-download:hover {
            background: linear-gradient(45deg, hsl(150, 87.60%, 25.30%),rgb(8, 170, 81)); /* Mengubah warna ini agar berbeda dari daftar nikah */
        }
        .form-info {
            font-size: 0.9em;
            color: #c0fddc;
        }
        .profile-card {
            background-color: #ffffff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.05);
            text-align: center;
            height: 100%; /* Pastikan tinggi sama */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .profile-avatar {
            font-size: 4rem;
            color: #198754;
        }
        /* Style untuk card unduh yang disamakan dengan profile-card */
        .download-card {
            background: rgba(12, 129, 37, 0.9); /* Tetap gunakan warna hijau tua */
            backdrop-filter: blur(10px);
            color: #fff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
            height: 100%; /* Penting: agar tingginya sama dengan profile-card atau info-card */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        /* Style untuk card panduan baru */
        .guide-card {
            background-color: #ffffff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.05);
            height: 100%; /* Pastikan tinggi sama */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .guide-card ul {
            padding-left: 20px;
            margin-bottom: 0;
            color: #333;
        }
        .guide-card ul li {
            margin-bottom: 8px;
            font-size: 0.95em;
        }
        .guide-card h5 {
            color: #14532d;
            margin-bottom: 20px;
        }

        /* NOTIFIKASI STYLES */
        .notification-container {
            position: relative;
            display: inline-block;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7em;
            line-height: 1;
            /* display: none; */ /* Akan diatur via JS */
        }
        .notification-dropdown {
            position: absolute;
            top: 40px; /* Jarak dari ikon lonceng */
            right: 0;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            width: 300px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none; /* Sembunyikan secara default */
            padding: 10px;
        }
        .notification-dropdown .notification-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 0.9em;
            color: #333;
            cursor: pointer;
        }
        .notification-dropdown .notification-item:last-child {
            border-bottom: none;
        }
        .notification-dropdown .notification-item:hover {
            background-color: #f5f5f5;
        }
        .notification-dropdown .notification-item.unread {
            font-weight: bold;
            background-color: #e6f7ff; /* Latar belakang untuk yang belum dibaca */
        }
        .notification-dropdown .no-notifications {
            padding: 10px;
            text-align: center;
            color: #888;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="text-center mb-4">
            <img src="../gambar/logokua.jpg" alt="Logo" class="img-fluid" style="width:80px;height:80px;object-fit:contain;">
            <h6 class="mt-2">Pelayanan Nikah</h6>
        </div>

        <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])=='dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-house-door me-2"></i> Dashboard
        </a>

        <a href="status_pendaftaran.php" class="<?= basename($_SERVER['PHP_SELF'])=='status_pendaftaran.php' ? 'active' : '' ?>">
            <i class="bi bi-card-list me-2"></i> Status Pendaftaran
        </a>

        <a href="penilaian.php" class="<?= basename($_SERVER['PHP_SELF'])=='penilaian.php' ? 'active' : '' ?>">
            <i class="bi bi-chat-left-text me-2"></i> Saran & Penilaian
        </a>

        <a href="logout.php">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </div>


    <div class="main-content">
        <div class="header">
            <div>
                <h4 class="mb-0">Selamat Datang</h4>
                <small class="text-muted">Sistem Informasi Pelayanan Nikah</small>
            </div>
            <div>
                <div class="notification-container">
                    <i class="bi bi-bell-fill fs-5 me-3 text-secondary" id="notificationBell"></i>
                    <?php if ($unread_notifications_count > 0): ?>
                        <span class="notification-badge" id="notificationBadge"><?= $unread_notifications_count ?></span>
                    <?php endif; ?>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <?php if (empty($notifications)): ?>
                            <div class="no-notifications">Tidak ada notifikasi baru.</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <a href="<?= htmlspecialchars($notif['link']) ?>" class="notification-item <?= $notif['is_read'] ? '' : 'unread' ?>" data-id="<?= $notif['id'] ?>" data-type="<?= $notif['type'] ?>">
                                    <?= htmlspecialchars($notif['message']) ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <i class="bi bi-person-circle fs-5 text-secondary"></i>
            </div>
        </div>

        <div class="row g-4 mb-4"> 
            <div class="col-md-8">
                <div class="info-card">
                    <div>
                        <h4>Daftar Nikah Online</h4>
                        <p class="mb-4">Klik tombol di bawah untuk memulai proses pendaftaran nikah secara online.</p>
                    </div>
                    <div class="mt-auto">
                        <a href="jadwal.php" class="btn btn-daftar w-100">DAFTAR NIKAH</a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="profile-card">
                    <div>
                        <div class="profile-avatar mb-3">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <p class="text-muted mb-1"><?= htmlspecialchars($email) ?></p>
                        <small class="text-secondary">Sebagai: <?= htmlspecialchars($role) ?></small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-8">
                <div class="guide-card">
                    <h5><i class="bi bi-info-circle-fill me-2"></i> Keterangan Terkait Pendaftaran Nikah</h5>
                    <ul>
                        <li>Unduh dan cetak file NA untuk calon suami dan calon istri setelah itu isi semua data yang ada pada formulir NA secara manual dan akan di upload pada form dokumen.</li>
                        <li>Upload surat dispensasi dari pengadilan jika calon pengantin masih di bawah umur (jadikan 1 file dengan formulir NA dan upload pada form dokumen).</li>
                        <li>Upload Surat izin dari pengadilan bagi suami yang hendak beristri lebih dari satu (jadikan 1 file dengan formulir NA dan upload pada form dokumen).</li>
                        <li>Upload Surat rekomendasi nikah jika calon berdomisili daerah lain (jadikan 1 file dengan formulir NA dan upload pada form dokumen).</li>
                        <li>Upload Surat taukil wali jika menggunakan wali hakim (jadikan 1 file dengan formulir NA dan upload pada form dokumen).</li>
                        <li>Silahkan klik button pendaftaran dan isi semua data yang ada di from pendaftaran sesudah mengunduh formulir NA untuk kedua calon.</li>
                        <li>Jika pasangan tidak dapat melangsungkan pernikahan pada tanggal yang telah ditentukan karena alasan pribadi, datang ke kantor camat setempat, bawa semua dokumen yang telah disiapkan, seperti fotokopi KTP, KK, dan surat pengantar dari Kepala Desa atau Lurah. Setelah disetujui, bawa surat dispensasi yang dikeluarkan oleh camat ke KUA untuk mengonfirmasi dan melanjutkan proses pernikahan.</li>
                    </ul>
                    <small class="text-muted mt-auto">
                        *Untuk mengunduh formulir NA ada disebelah kanan.
                    </small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="download-card">
                    <div>
                        <h4>Unduh Formulir</h4>
                        <p class="mb-3">
                            Unduh formulir NA, isi secara manual, lalu unggah kembali di from dokuemen setelah daftar nikah.
                        </p>
                        <p class="form-info">
                            <i class="bi bi-info-circle me-1"></i> Pastikan dokumen yang diunggah jelas dan semua data terbaca dengan baik.
                        </p>
                    </div>
                    <div class="mt-auto">
                        <a href="../dokumen/N1-N5.pdf" class="btn btn-download w-100" download>
                            <i class="bi bi-download me-2"></i> Unduh Formulir NA
                        </a>
                        <small class="form-info d-block mt-2" style="color: #c0fddc;">
                            *Pastikan Anda telah mengisi dan menandatangani formulir sebelum mengunggah.
                        </small>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notificationBell = document.getElementById('notificationBell');
            const notificationDropdown = document.getElementById('notificationDropdown');
            const notificationBadge = document.getElementById('notificationBadge');

            notificationBell.addEventListener('click', function() {
                // Toggle tampilan dropdown
                notificationDropdown.style.display = notificationDropdown.style.display === 'block' ? 'none' : 'block';

                // Jika dropdown dibuka dan ada notifikasi, tandai sebagai sudah dibaca di database
                if (notificationDropdown.style.display === 'block' && notificationBadge) {
                    if (parseInt(notificationBadge.textContent) > 0) {
                        markNotificationsAsRead();
                    }
                }
            });

            // Sembunyikan dropdown saat klik di luar area notifikasi
            document.addEventListener('click', function(event) {
                if (!notificationBell.contains(event.target) && !notificationDropdown.contains(event.target)) {
                    notificationDropdown.style.display = 'none';
                }
            });

            // Fungsi untuk menandai notifikasi sebagai sudah dibaca
            function markNotificationsAsRead() {
                fetch('mark_notifications_read.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=<?= $user_id ?>' // Kirim user_id ke script PHP
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Hilangkan badge notifikasi
                        if (notificationBadge) {
                            notificationBadge.style.display = 'none';
                        }
                        // Hapus class 'unread' dari semua item notifikasi di dropdown
                        document.querySelectorAll('.notification-item.unread').forEach(item => {
                            item.classList.remove('unread');
                        });
                        console.log('Notifikasi berhasil ditandai sebagai sudah dibaca.');
                    } else {
                        console.error('Gagal menandai notifikasi sebagai sudah dibaca:', data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
            }

            // Tambahkan event listener untuk setiap item notifikasi agar bisa diklik dan mark as read
            document.querySelectorAll('.notification-item').forEach(item => {
                item.addEventListener('click', function(event) {
                    // Cukup arahkan ke linknya, fungsi markNotificationsAsRead() akan dipanggil saat dropdown dibuka
                    // Namun jika ingin mark per item, bisa panggil fungsi AJAX di sini dengan id spesifik
                    // Misalnya: markSingleNotificationAsRead(item.dataset.id, item.dataset.type);
                });
            });
        });
    </script>
</body>
</html>