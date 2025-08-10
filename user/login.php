<?php
// Baris ini memulai sesi PHP. Ini harus selalu ada di awal file
// yang menggunakan variabel sesi seperti $_SESSION.
session_start();
// Baris ini menyertakan file koneksi.php untuk menghubungkan ke database.
include('../inc/koneksi.php');

// Variabel untuk menyimpan pesan error jika login gagal.
$error_message = '';

// Blok ini mengecek apakah ada data yang dikirim melalui metode POST dari form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil input email dari form, lalu amankan dari serangan SQL Injection.
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    // Ambil input password dari form.
    $password_input = $_POST['password'];

    // Query untuk mencari data pengguna berdasarkan email.
    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = $koneksi->query($query);

    // Memeriksa apakah ada hasil dari query dan jumlah baris lebih dari 0.
    if ($result && $result->num_rows > 0) {
        // Mengambil baris data pengguna sebagai array asosiatif.
        $user = $result->fetch_assoc();

        // Memverifikasi password yang diinput dengan password yang telah di-hash di database.
        if (password_verify($password_input, $user['password'])) {
            // Periksa peran (role) pengguna.
            if ($user['role'] === 'admin') {
                // Jika perannya admin, buat variabel sesi khusus untuk admin.
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_nama'] = $user['nama'];
                $_SESSION['is_logged_in'] = true;
                
                // Arahkan admin ke halaman dashboard admin dan keluar dari skrip.
                header("Location: ../admin/dashboard_admin.php");
                exit;

            } else if ($user['role'] === 'user') {
                // Jika perannya user, buat variabel sesi khusus untuk user.
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nama'] = $user['nama'];
                $_SESSION['is_logged_in'] = true;
                
                // Arahkan user ke halaman dashboard dan keluar dari skrip.
                header("Location: dashboard.php");
                exit;

            } else {
                // Jika peran tidak dikenali, tampilkan pesan error.
                $error_message = "Peran pengguna tidak valid.";
            }
        } else {
            // Jika password salah, tampilkan pesan error.
            $error_message = "Email atau password salah.";
        }
    } else {
        // Jika email tidak ditemukan, tampilkan pesan error.
        $error_message = "Email atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Pelayanan Nikah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        /* Gaya untuk elemen body. Mengatur background dengan gradient hijau, font, dan posisi konten. */
        body {
            background: linear-gradient(to bottom right, #4CAF50, #8BC34A);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        /* Gaya untuk container utama login. Mengatur lebar, padding, background, dan shadow. */
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        /* Gaya untuk bagian logo. */
        .logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        /* Gaya untuk gambar logo. */
        .logo img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
        }
        /* Gaya untuk judul logo. */
        .logo h3 {
            font-weight: 700;
            color: #333;
            margin-top: 1rem;
        }
        /* Gaya untuk input form saat dalam keadaan fokus (diklik). */
        .form-control:focus {
            border-color: #14532d;
            box-shadow: 0 0 0 0.25rem rgba(20, 83, 45, 0.25);
        }
        /* Gaya untuk tombol login. */
        .btn-login {
            background-color: #14532d;
            border-color: #14532d;
            color: #fff;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 5px;
        }
        /* Gaya untuk tombol login saat di-hover (dilewati kursor). */
        .btn-login:hover {
            background-color: #1e3a2f;
            border-color: #1e3a2f;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <img src="../gambar/logokua.jpg" alt="Logo KUA">
            <h3>Sistem Pelayanan Nikah</h3>
        </div>
        <h4 class="text-center mb-4">Login Admin dan User</h4>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-login">Login</button>
            </div>
        </form>
        
        <div class="text-center mt-3">
            <p>Jika belum punya akun, <a href="halaman_daftar.php">silahkan daftarkan dulu</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>