<?php
session_start(); // Memulai sesi PHP. Ini harus selalu ada di awal setiap halaman yang menggunakan atau membutuhkan sesi. Digunakan untuk menyimpan data pengguna (misalnya, status login) antar halaman.
include('../inc/koneksi.php'); // Menginclude (menyertakan) file koneksi database. File ini diasumsikan berisi kode untuk menghubungkan ke database MySQL.

$error = ''; // Mendeklarasikan variabel $error dan menginisialisasinya dengan string kosong. Variabel ini akan digunakan untuk menyimpan pesan kesalahan jika ada masalah dalam proses pendaftaran.

// Ambil semua penilaian dari database
$penilaian_list = []; // Menginisialisasi array kosong bernama $penilaian_list. Array ini akan menampung data penilaian yang diambil dari database.
$ambil_penilaian = $koneksi->query("SELECT email, isi_penilaian, created_at FROM penilaian ORDER BY created_at DESC"); // Menjalankan query SQL untuk mengambil data dari tabel 'penilaian'. Data yang diambil adalah 'email', 'isi_penilaian', dan 'created_at'. Hasil diurutkan dari yang terbaru (DESC).
while ($row = $ambil_penilaian->fetch_assoc()) { // Melakukan looping (perulangan) selama masih ada baris data dari hasil query. fetch_assoc() mengambil satu baris sebagai array asosiatif.
    $penilaian_list[] = $row; // Menambahkan setiap baris data ($row) yang diambil ke dalam array $penilaian_list.
}

// Proses daftar user saat tombol 'daftar' ditekan
if (isset($_POST['daftar'])) { // Memeriksa apakah form HTML telah disubmit (dikirim) dengan menekan tombol yang memiliki atribut 'name="daftar"'.
    $email = $_POST['email']; // Mengambil nilai dari input form dengan 'name="email"' dan menyimpannya ke variabel $email.
    $password = $_POST['password']; // Mengambil nilai dari input form dengan 'name="password"' dan menyimpannya ke variabel $password.

    // Cek apakah email sudah terdaftar di database
    $check = $koneksi->prepare("SELECT id FROM users WHERE email = ?"); // Menyiapkan (prepare) statement SQL untuk memeriksa apakah email yang diinput sudah ada di tabel 'users'. Penggunaan prepare dan bind_param mencegah SQL Injection.
    $check->bind_param("s", $email); // Mengikat parameter '?' dalam statement SQL dengan nilai dari variabel $email. "s" menunjukkan tipe data string.
    $check->execute(); // Menjalankan statement SQL yang sudah disiapkan.
    $check->store_result(); // Menyimpan hasil dari query SELECT agar bisa dihitung jumlah barisnya.

    if ($check->num_rows > 0) { // Memeriksa apakah ada baris yang dikembalikan oleh query. Jika > 0, berarti email sudah terdaftar.
        $error = "Email sudah terdaftar."; // Mengatur pesan kesalahan yang akan ditampilkan kepada pengguna.
    } else { // Jika email belum terdaftar
        $hashed_password = password_hash($password, PASSWORD_DEFAULT); // Mengenkripsi (hash) password yang diinput. `PASSWORD_DEFAULT` menggunakan algoritma hashing yang kuat dan terbaru (saat ini bcrypt). Hashing penting untuk keamanan, jangan menyimpan password dalam bentuk plain text.
        $stmt = $koneksi->prepare("INSERT INTO users (email, password) VALUES (?, ?)"); // Menyiapkan statement SQL untuk memasukkan email dan password yang sudah di-hash ke tabel 'users'.
        $stmt->bind_param("ss", $email, $hashed_password); // Mengikat parameter '?' dengan nilai $email dan $hashed_password. "ss" menunjukkan keduanya string.
        if ($stmt->execute()) { // Menjalankan statement INSERT. Jika berhasil:
            // PENTING: Ambil ID user yang baru didaftarkan
            $new_user_id = $koneksi->insert_id; // Mengambil ID terakhir yang di-generate secara otomatis oleh database (misalnya, AUTO_INCREMENT ID). Ini adalah ID user yang baru terdaftar.

            // PENTING: Set variabel sesi untuk menandai user sudah login
            $_SESSION['user_id'] = $new_user_id; // Menyimpan ID user yang baru terdaftar ke dalam variabel sesi bernama 'user_id'. Ini digunakan untuk melacak status login pengguna.
            $_SESSION['user_email'] = $email; // Opsional: Menyimpan email user ke sesi juga, berguna jika Anda ingin menampilkan email user di dashboard.

            header("Location: dashboard.php"); // Mengirimkan HTTP header untuk mengarahkan (redirect) browser pengguna ke halaman 'dashboard.php'.
            exit; // Menghentikan eksekusi skrip PHP saat ini setelah redirect dilakukan. Ini penting untuk mencegah kode lain dijalankan atau output yang tidak diinginkan dikirim.
        } else { // Jika eksekusi statement INSERT gagal:
            $error = "Pendaftaran gagal: " . $stmt->error; // Mengatur pesan kesalahan, termasuk detail error dari database untuk debugging.
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"> <meta name="viewport" content="width=device-width, initial-scale=1.0"> <title>Daftar - Sistem Pelayanan Pernikahan</title> <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" /> <link rel="preconnect" href="https://fonts.googleapis.com"> <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin> <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Roboto:wght@400;500&display=swap" rel="stylesheet"> <style>
        /* Variabel CSS untuk warna utama */
        :root { /* Mendefinisikan variabel CSS global yang bisa digunakan di seluruh stylesheet. */
            --primary-color: rgb(19, 110, 35); /* Warna hijau utama. */
            --secondary-color: #f8f9fa; /* Warna sekunder (abu-abu muda). */
            --light-text: #6c757d; /* Warna teks ringan. */
        }

        /* Gaya untuk body halaman */
        body { /* Styling untuk elemen body. */
            background: url('../gambar/KUA.jpg') no-repeat center top 50px fixed; /* Mengatur gambar latar belakang, tidak berulang, di tengah atas dengan offset 50px, dan tetap saat scroll. */
            background-size: cover; /* Memastikan gambar latar belakang menutupi seluruh area. */
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; /* Mengatur font family. */
            margin: 0; /* Menghilangkan margin default body. */
            padding: 0; /* Menghilangkan padding default body. */
            color: #333; /* Mengatur warna teks default. */
        }

        /* Gaya untuk navigasi bar */
        .navbar { /* Styling untuk navbar. */
            background-color: var(--primary-color); /* Menggunakan variabel warna utama untuk background. */
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); /* Menambahkan bayangan di bawah navbar. */
        }
        .navbar .nav-link { /* Styling untuk link navigasi di dalam navbar. */
            color: #fff !important; /* Warna teks putih (penting untuk menimpa gaya lain). */
            font-weight: 600; /* Ketebalan font. */
            padding: 1.0rem 1.8rem; /* Padding link. */
            font-size: 1.4rem; /* Ukuran font. */
            transition: all 0.3s ease; /* Transisi halus untuk efek hover. */
        }
        .navbar .nav-link:hover { /* Styling saat link navigasi di-hover. */
            background-color: rgba(255,255,255,0.1); /* Warna background transparan saat hover. */
            border-radius: 5px; /* Sudut membulat. */
        }

        /* Gaya untuk halaman pendaftaran */
        .register-page { /* Styling untuk kontainer halaman pendaftaran. */
            min-height: calc(100vh - 72px); /* Tinggi minimum yang dihitung (tinggi viewport - tinggi navbar). */
            display: flex; /* Menggunakan Flexbox untuk tata letak. */
            align-items: flex-start; /* Menjajarkan item ke awal cross-axis (atas). */
            justify-content: center; /* Memusatkan item di sepanjang main-axis (horizontal). */
            padding: 3rem 0; /* Padding vertikal. */
            padding-top: 10rem; /* Padding atas tambahan untuk menurunkan konten. */
        }

        /* Gaya untuk kartu pendaftaran (form) */
        .register-card { /* Styling untuk kotak form pendaftaran. */
            background: rgba(255, 255, 255, 0.9); /* Background semi-transparan. */
            border-radius: 1rem; /* Sudut membulat. */
            box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1); /* Bayangan kartu. */
            padding: 2.5rem 2rem; /* Padding internal. */
            width: 100%; /* Lebar penuh dalam batas max-width. */
            max-width: 450px; /* Lebar maksimum kartu. */
            animation: fadeIn 0.8s ease-out; /* Menerapkan animasi fadeIn. */
            margin-top: 90px; /* Margin atas untuk penempatan. */
        }

        /* Gaya untuk judul pendaftaran */
        .register-title { /* Styling untuk judul "Daftar Akun Baru". */
            font-size: 2rem; /* Ukuran font. */
            font-weight: 700; /* Ketebalan font. */
            margin-bottom: 1.5rem; /* Margin bawah. */
            color: var(--primary-color); /* Warna dari variabel. */
            text-align: center; /* Teks rata tengah. */
        }

        /* Gaya untuk input form kontrol */
        .form-control { /* Styling untuk input teks dan password. */
            border-radius: 0.5rem; /* Sudut membulat. */
            font-size: 1rem; /* Ukuran font. */
            padding: 0.75rem 1rem; /* Padding internal. */
            border: 1px solid #ced4da; /* Border. */
        }
        .form-control:focus { /* Styling saat input dalam keadaan fokus. */
            border-color: var(--primary-color); /* Warna border berubah. */
            box-shadow: 0 0 0 0.25rem rgba(19, 110, 35, 0.25); /* Menambahkan bayangan fokus. */
        }

        /* Gaya untuk teks bantuan form */
        .form-text { /* Styling untuk teks kecil di bawah input. */
            font-size: 0.875rem; /* Ukuran font. */
            color: var(--light-text); /* Warna dari variabel. */
        }

        /* Gaya untuk tombol sukses */
        .btn-success { /* Styling untuk tombol "Daftar". */
            background-color: var(--primary-color); /* Warna background dari variabel. */
            border-color: var(--primary-color); /* Warna border dari variabel. */
            padding: 0.75rem 1.5rem; /* Padding. */
            font-size: 1.1rem; /* Ukuran font. */
            border-radius: 0.5rem; /* Sudut membulat. */
            transition: all 0.3s ease; /* Transisi halus untuk efek hover. */
        }
        .btn-success:hover { /* Styling saat tombol di-hover. */
            background-color: #127221; /* Warna background sedikit lebih gelap. */
            border-color: #127221; /* Warna border sedikit lebih gelap. */
        }

        /* --- CSS for the animated text without a box --- */
        .text-promo { /* Kontainer untuk teks animasi di samping form. */
            text-align: center; /* Teks rata tengah. */
            max-width: 650px; /* Lebar maksimum. */
            color: #212529; /* Warna teks gelap. */
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.7); /* Bayangan teks untuk keterbacaan. */
            padding: 2rem; /* Padding. */
            margin-top: 250px; /* Margin atas untuk penempatan. */
        }

        /* Gaya untuk teks animasi utama */
        .animated-text-stay { /* Styling untuk judul besar teks animasi. */
            font-size: 1.90rem; /* Ukuran font. */
            font-weight: 700; /* Ketebalan font. */
            font-family: 'Poppins', sans-serif; /* Font family. */
            margin-bottom: 0.7rem; /* Margin bawah. */
            line-height: 1.2; /* Tinggi baris. */
            animation: fadeInOut 5s infinite alternate; /* Menerapkan animasi fadeInOut, berulang tak terbatas, bergantian arah. */
        }

        /* Gaya untuk subteks animasi */
        .animated-subtext-stay { /* Styling untuk subteks di bawah judul animasi. */
            font-size: 1rem; /* Ukuran font. */
            font-weight: 550; /* Ketebalan font. */
            font-family: 'Roboto', sans-serif; /* Font family. */
            animation: fadeInOut 5s infinite alternate 0.5s; /* Menerapkan animasi fadeInOut dengan delay 0.5 detik. */
        }

        /* Keyframe untuk animasi fade in/out dan skala halus */
        @keyframes fadeInOut { /* Mendefinisikan keyframe untuk animasi fadeInOut. */
            0% { opacity: 0.3; transform: scale(0.98); } /* Pada awal animasi, elemen sedikit transparan dan sedikit mengecil. */
            50% { opacity: 1; transform: scale(1); } /* Di tengah animasi, elemen sepenuhnya buram dan ukuran normal. */
            100% { opacity: 0.3; transform: scale(0.98); } /* Di akhir animasi, elemen kembali sedikit transparan dan sedikit mengecil. */
        }
        /* --- End CSS for animated text --- */


        /* Keyframes untuk kartu form (animasi fadeIn asli) */
        @keyframes fadeIn { /* Mendefinisikan keyframe untuk animasi fadeIn kartu. */
            from { opacity: 0; transform: translateY(20px); } /* Mulai dari transparan dan bergeser ke bawah 20px. */
            to { opacity: 1; transform: translateY(0); } /* Berakhir sepenuhnya buram dan kembali ke posisi asli. */
        }

        /* Gaya Modal */
        .modal-header { /* Styling untuk header modal. */
            background-color: var(--primary-color); /* Warna background dari variabel. */
            color: #fff; /* Warna teks putih. */
            border-top-left-radius: calc(1rem - 1px); /* Sudut membulat kiri atas. */
            border-top-right-radius: calc(1rem - 1px); /* Sudut membulat kanan atas. */
        }
        .modal-content { /* Styling untuk konten modal. */
            border-radius: 1rem; /* Sudut membulat. */
        }
        .modal-body ol li { /* Styling untuk item list bernomor di body modal. */
            margin-bottom: 0.5rem; /* Margin bawah. */
        }
        .modal-body ul li { /* Styling untuk item list tak bernomor di body modal. */
            margin-bottom: 0.3rem; /* Margin bawah. */
        }
        .modal-body b { /* Styling untuk teks tebal di body modal. */
            color: var(--primary-color); /* Warna dari variabel. */
        }
        .modal-dialog-centered { /* Styling untuk memusatkan modal secara vertikal. */
            display: flex; /* Menggunakan Flexbox. */
            align-items: center; /* Memusatkan item di sepanjang cross-axis (vertikal). */
            min-height: calc(100% - 1rem); /* Tinggi minimum yang dihitung. */
        }
        .btn-close-white { /* Styling untuk tombol close modal agar berwarna putih. */
            filter: invert(1) grayscale(100%) brightness(200%); /* Mengubah warna tombol menjadi putih. */
        }

        /* Penyesuaian responsif untuk layar kecil (tablet) */
        @media (max-width: 991.98px) { /* Media query untuk lebar layar maksimal 991.98px (ukuran tablet). */
            .register-page { /* Penyesuaian tata letak untuk halaman pendaftaran. */
                flex-direction: column; /* Mengubah tata letak flex menjadi kolom. */
                padding: 2rem 0; /* Padding vertikal disesuaikan. */
                justify-content: flex-start; /* Mengatur item ke awal. */
                padding-top: 5rem; /* Padding atas disesuaikan. */
            }
            .text-promo { /* Penyesuaian teks promo. */
                margin-bottom: 2rem; /* Margin bawah saat bertumpuk. */
                margin-top: 0; /* Mengatur ulang margin atas. */
            }
            .animated-text-stay { /* Penyesuaian ukuran font untuk teks animasi. */
                font-size: 1.6rem; /* Ukuran font lebih kecil. */
                font-weight: 700; /* Ketebalan font. */
            }
            .animated-subtext-stay { /* Penyesuaian ukuran font untuk subteks animasi. */
                font-size: 1.2rem; /* Ukuran font diperbesar sedikit. */
                font-weight: 500; /* Ketebalan font. */
            }
            .register-card { /* Penyesuaian kartu pendaftaran. */
                margin: 0 1rem; /* Margin horizontal. */
                padding: 2rem 1.5rem; /* Padding internal. */
                margin-top: 30px; /* Margin atas disesuaikan. */
            }
            .navbar-nav { /* Penyesuaian item navigasi. */
                flex-direction: column; /* Tata letak kolom. */
                align-items: flex-start; /* Item ke kiri. */
                width: auto; /* Lebar otomatis. */
            }
            .nav-item { /* Penyesuaian item navigasi individual. */
                margin: 0.7rem 0; /* Margin vertikal. */
            }
            .navbar .nav-link { /* Penyesuaian link navigasi. */
                padding: 0.8rem 1rem; /* Padding disesuaikan. */
                font-size: 1rem; /* Ukuran font disesuaikan. */
            }
        }

        /* Penyesuaian responsif untuk layar sangat kecil (mobile) */
        @media (max-width: 575.98px) { /* Media query untuk lebar layar maksimal 575.98px (ukuran mobile). */
            .animated-text-stay { /* Penyesuaian ukuran font untuk teks animasi. */
                font-size: 1.3rem; /* Ukuran font terkecil. */
                margin-bottom: 0.5rem; /* Margin bawah. */
            }
            .animated-subtext-stay { /* Penyesuaian ukuran font untuk subteks animasi. */
                font-size: 0.9rem; /* Ukuran font diperbesar. */
            }
            /* Memastikan padding kartu pendaftaran tetap baik di layar terkecil */
            .register-card { /* Penyesuaian padding kartu pendaftaran. */
                padding: 1.5rem; /* Padding lebih kecil. */
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top"> <div class="container"> <a class="navbar-brand d-lg-none" href="#">Layanan Pernikahan</a> <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation"> <span class="navbar-toggler-icon"></span> </button>
            <div class="collapse navbar-collapse" id="navbarNav"> <ul class="navbar-nav mx-auto"> <li class="nav-item"> <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#alurModal">Alur Pendaftaran Online</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#persyaratanModal">Persyaratan Wajib</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#chatbot">Chatbot</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#penilaianModal">Penilaian</a> </li>
                    <li class="nav-item"> <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#kontakAdminModal">Kontak Admin</a> </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid register-page"> <div class="row w-100 justify-content-center align-items-center flex-lg-row-reverse"> <div class="col-lg-6 d-flex justify-content-center"> <div class="register-card"> <div class="register-title">Daftar Akun Baru</div> <?php if ($error): ?> <div class="alert alert-danger alert-dismissible fade show" role="alert"> <?= htmlspecialchars($error) ?> <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button> </div>
                    <?php endif; ?>
                    <form method="POST" action=""> <div class="mb-3"> <label for="email" class="form-label fw-bold">Email</label> <input type="email" class="form-control" id="email" name="email" required placeholder="@email.com"> <div class="form-text">Masukkan email aktif Anda.</div> </div>
                        <div class="mb-4"> <label for="password" class="form-label fw-bold">Kata Sandi</label> <input type="password" class="form-control" id="password" name="password" required placeholder="Minimal 8 karakter" minlength="8"> <div class="form-text">Kata sandi minimal 8 karakter.</div> </div>
                        <div class="d-grid gap-2"> <button type="submit" name="daftar" class="btn btn-success">Daftar</button> </div>
                        <div class="text-center mt-3"> <small class="text-muted">Sudah punya akun? <a href="login.php" class="text-decoration-none fw-bold" style="color: var(--primary-color);">Login di sini</a></small> </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6 d-flex justify-content-center align-items-center mb-4 mb-lg-0"> <div class="text-promo"> <h1 class="animated-text-stay">Mulailah perjalanan indah Anda dengan mendaftar pernikahan di sini</h1> <p class="animated-subtext-stay">Kami memudahkan setiap langkah menuju hari bahagia Anda.</p> </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="alurModal" tabindex="-1" aria-labelledby="alurModalLabel" aria-hidden="true"> <div class="modal-dialog modal-lg modal-dialog-centered"> <div class="modal-content"> <div class="modal-header"> <h5 class="modal-title" id="alurModalLabel"><i class="fas fa-route me-2"></i>Alur Pendaftaran Online</h5> <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button> </div>
                <div class="modal-body"> <ol class="list-group list-group-numbered"> <li class="list-group-item d-flex align-items-start"> <div class="ms-2 me-auto">
                                <div class="fw-bold">Langkah Pertama: Pendaftaran Akun</div> <ul class="list-unstyled mb-0"> <li><i class="fas fa-check-circle text-success me-1"></i>Kunjungi Website Sistem Pelayanan Nikah.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Pilih Menu *Daftar*.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Daftar akun Anda menggunakan email aktif.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Setelah login, Anda akan diarahkan ke dashboard.</li>
                                </ul>
                            </div>
                        </li>
                        <li class="list-group-item d-flex align-items-start">
                            <div class="ms-2 me-auto">
                                <div class="fw-bold">Langkah Kedua: Pengisian Formulir & Persyaratan</div>
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Pilih menu *Daftar Nikah* pada dashboard.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Siapkan dokumen-dokumen yang diperlukan.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Isi dan lengkapi semua formulir yang disediakan.</li>
                                    <li>
                                        <i class="fas fa-info-circle text-info me-1"></i><b>Biaya layanan:</b>
                                        <ul class="list-unstyled ps-4">
                                            <li><i class="fas fa-money-bill-wave text-primary me-1"></i>Di kantor KUA: *GRATIS*</li>
                                            <li><i class="fas fa-money-bill-wave text-primary me-1"></i>Di luar kantor KUA: Hubungi Admin untuk informasi biaya.</li>
                                        </ul>
                                    </li>
                                </ul>
                            </div>
                        </li>
                        <li class="list-group-item d-flex align-items-start">
                            <div class="ms-2 me-auto">
                                <div class="fw-bold">Langkah Ketiga: Verifikasi & Pelaksanaan Akad</div>
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Pemeriksaan data nikah calon pengantin dan wali nikah di KUA oleh petugas.</li>
                                    <li><i class="fas fa-check-circle text-success me-1"></i>Pelaksanaan akad nikah dan penyerahan buku nikah di lokasi sesuai pilihan:</li>
                                    <ul class="list-unstyled ps-4">
                                        <li><i class="fas fa-map-marker-alt text-secondary me-1"></i>Jika di luar kantor KUA: akad & penyerahan buku nikah di lokasi nikah.</li>
                                        <li><i class="fas fa-building text-secondary me-1"></i>Jika di kantor KUA: akad & penyerahan buku nikah di kantor KUA.</li>
                                    </ul>
                                </ul>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="persyaratanModal" tabindex="-1" aria-labelledby="persyaratanModalLabel" aria-hidden="true"> <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="persyaratanModalLabel"><i class="fas fa-clipboard-list me-2"></i>Persyaratan Pernikahan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <ul class="list-group list-group-flush"> <li class="list-group-item"><i class="fas fa-file-alt text-info me-2"></i>Formulir NA yang sudah ditandatangani oleh desa/lurah.</li>
                        <li class="list-group-item"><i class="fas fa-id-card text-info me-2"></i>Fotokopi KTP, KK dari calon suami dan calon istri.</li>
                        <li class="list-group-item"><i class="fas fa-graduation-cap text-info me-2"></i>Fotokopi Ijazah Terakhir dan Akta kelahiran dari calon suami dan calon istri.</li>
                        <li class="list-group-item"><i class="fas fa-users text-info me-2"></i>Fotokopi KTP dan KK dari orang tua calon suami dan calon istri.</li>
                        <li class="list-group-item"><i class="fas fa-user-friends text-info me-2"></i>Fotokopi KTP saksi dari calon suami 1 orang dan calon istri 1 orang.</li>
                        <li class="list-group-item"><i class="fas fa-scroll text-info me-2"></i>Akta cerai asli atau akta kematian asli dari calon suami/istri yang pernah menikah (jika berlaku).</li>
                        <li class="list-group-item"><i class="fas fa-gavel text-info me-2"></i>Surat izin asli dari atasan untuk TNI dan Polri (jika berlaku).</li>
                        <li class="list-group-item"><i class="fas fa-camera-retro text-info me-2"></i>Pas foto berwarna latar belakang biru untuk calon suami (foto pakai kopiah) dan calon istri (foto pakai jilbab) ukuran 2x3 sebanyak 4 lembar dan 4x6 sebanyak 1 lembar.</li>
                        <li class="list-group-item"><i class="fas fa-folder-open text-info me-2"></i>Isi berkas di map batik 1 buah dari calon suami dan 1 buah dari calon istri.</li>
                        <li class="list-group-item"><i class="fas fa-quran text-info me-2"></i>Infaq: 1 buah Al-Qur'an besar atau 5 Iqro untuk TPQ dari calon suami dan calon istri.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="chatbot" tabindex="-1" aria-labelledby="chatbotLabel" aria-hidden="true"> <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chatbotLabel"><i class="fas fa-robot me-2"></i>Bantuan Chatbot</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-0" style="height:80vh;"> <iframe
                        src="https://www.chatbase.co/chatbot-iframe/2MYShPi7OA4PSO5gPCyZY"
                        frameborder="0"
                        style="width:100%; height:100%; border:0;"
                        allow="clipboard-write"
                    ></iframe> </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="penilaianModal" tabindex="-1" aria-labelledby="penilaianModalLabel" aria-hidden="true"> <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="penilaianModalLabel"><i class="fas fa-star me-2"></i>Penilaian Pengguna</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($penilaian_list)): ?> <?php foreach ($penilaian_list as $penilaian): ?> <div class="card mb-3 shadow-sm"> <div class="card-body">
                                    <h6 class="card-title mb-1 text-primary"><?= htmlspecialchars($penilaian['email']) ?></h6> <p class="card-subtitle text-muted small mb-2"><?= date("d M Y, H:i", strtotime($penilaian['created_at'])) ?></p> <p class="card-text"><?= nl2br(htmlspecialchars($penilaian['isi_penilaian'])) ?></p> </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?> <div class="alert alert-info text-center" role="alert"> <i class="fas fa-info-circle me-2"></i>Belum ada penilaian. Jadilah yang pertama memberikan penilaian!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="kontakAdminModal" tabindex="-1" aria-labelledby="kontakAdminModalLabel" aria-hidden="true"> <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="kontakAdminModalLabel"><i class="fas fa-headset me-2"></i>Kontak Admin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center"> <p class="lead mb-3">Untuk bantuan lebih lanjut, silakan hubungi admin kami:</p> <a href="https://wa.me/6282187114281" target="_blank" class="btn btn-success btn-lg mb-4 shadow-sm"> <i class="fab fa-whatsapp me-2"></i> Hubungi via WhatsApp
                    </a>
                    <p class="text-muted mb-1">Atau melalui nomor telepon:</p>
                    <p class="fs-3 fw-bold text-primary">082187114281</p> <p class="text-muted small">Klik tombol di atas untuk langsung terhubung ke WhatsApp.</p> </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script> </body>
</html>