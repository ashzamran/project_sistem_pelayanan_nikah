<?php
// Memulai atau melanjutkan sesi PHP.
session_start(); // Memulai atau melanjutkan sesi PHP. Penting untuk menggunakan variabel sesi seperti $_SESSION.

// Menyertakan file koneksi database.
include('../inc/koneksi.php'); // Menyertakan file koneksi database untuk terhubung ke MySQL.

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) { // Memeriksa apakah sesi 'user_id' belum diatur (berarti pengguna belum login).
    header("Location: ../login.php"); // Mengarahkan pengguna ke halaman login jika mereka belum login.
    exit; // Menghentikan eksekusi skrip setelah pengalihan.
}

$user_id = $_SESSION['user_id']; // Mengambil ID pengguna dari sesi.
$upload_dir = 'uploads/'; // Direktori untuk menyimpan file upload. Pastikan ini relatif terhadap lokasi dokumen.php atau gunakan path absolut.
// Contoh: Jika dokumen.php ada di 'public/user/dokumen.php' dan uploads di 'public/uploads/', maka '../uploads/'
// Jika uploads di 'public/user/uploads/', maka 'uploads/' sudah benar.
if (!is_dir($upload_dir)) { // Memeriksa apakah direktori upload ada.
    mkdir($upload_dir, 0777, true); // Membuat direktori jika belum ada dengan izin penuh (0777).
}

$success_message = ''; // Menginisialisasi variabel untuk menyimpan pesan sukses.
$error = ''; // Menginisialisasi variabel untuk menyimpan pesan error.
// Mengganti ?? dengan operator ternary untuk kompatibilitas PHP lama
$active_tab = isset($_POST['active_tab']) ? $_POST['active_tab'] : 'dokumen_suami'; // Menentukan tab aktif berdasarkan POST request atau default ke 'dokumen_suami'.

// Variabel untuk mengontrol apakah form bisa diedit atau tidak
$is_form_editable = true; // Menginisialisasi form agar bisa diedit secara default.

// --- 1. Ambil status_pendaftaran dari tabel users ---
// Ini adalah penentu utama apakah form ini bisa diedit atau hanya dilihat
$stmt_user_status = $koneksi->prepare("SELECT status_pendaftaran FROM users WHERE id = ? LIMIT 1"); // Mempersiapkan query untuk mengambil status pendaftaran pengguna.
if ($stmt_user_status) { // Memeriksa apakah prepared statement berhasil dibuat.
    $stmt_user_status->bind_param("i", $user_id); // Mengikat ID pengguna ke placeholder.
    $stmt_user_status->execute(); // Mengeksekusi query.
    $result_user_status = $stmt_user_status->get_result(); // Mendapatkan hasil query.
    if ($row_user_status = $result_user_status->fetch_assoc()) { // Mengambil baris hasil sebagai array asosiatif.
        // Jika status_pendaftaran adalah 'finalized', maka form tidak bisa diedit
        if ($row_user_status['status_pendaftaran'] === 'finalized') { // Memeriksa apakah status pendaftaran adalah 'finalized'.
            $is_form_editable = false; // Jika 'finalized', form tidak bisa diedit.
        }
    }
    $stmt_user_status->close(); // Menutup statement.
} else {
    $error = "Gagal mengambil status pendaftaran user: " . $koneksi->error; // Menyetel pesan error jika query gagal.
}


/**
 * Fungsi untuk mengunggah single file.
 * Mengembalikan path file yang diunggah jika berhasil, atau null jika gagal/tidak ada file.
 */
function uploadFile($name) {
    global $upload_dir; // Menggunakan variabel global $upload_dir.
    // Periksa apakah input file ada dan tidak kosong, serta tidak ada error upload
    if (isset($_FILES[$name]) && $_FILES[$name]['error'] === UPLOAD_ERR_OK && !empty($_FILES[$name]['tmp_name'])) { // Memeriksa apakah file diunggah tanpa error.
        // Pastikan 'name' key ada sebelum mengaksesnya
        if (isset($_FILES[$name]['name'])) { // Memeriksa apakah nama file ada.
            $filename = uniqid() . '_' . basename($_FILES[$name]['name']); // Membuat nama file unik untuk menghindari konflik.
            $target = $upload_dir . $filename; // Menentukan path lengkap file tujuan.
            if (move_uploaded_file($_FILES[$name]['tmp_name'], $target)) { // Memindahkan file yang diunggah ke direktori tujuan.
                return $target; // Mengembalikan path file yang diunggah.
            }
        }
    }
    return null; // Mengembalikan null jika file tidak diunggah atau ada error.
}

/**
 * Fungsi untuk mengunggah multiple files.
 * Mengembalikan array berisi path file yang diunggah jika berhasil, atau array kosong jika tidak ada file.
 */
function uploadMultipleFiles($name) {
    global $upload_dir; // Menggunakan variabel global $upload_dir.
    $uploaded_paths = []; // Menginisialisasi array untuk menyimpan path file yang diunggah.

    // Periksa apakah ada file yang diunggah dan berbentuk array (untuk multiple)
    if (isset($_FILES[$name]) && is_array($_FILES[$name]['name'])) { // Memeriksa apakah input file adalah multiple.
        foreach ($_FILES[$name]['name'] as $key => $filename) { // Melakukan iterasi untuk setiap file yang diunggah.
            // Periksa setiap file dalam array: nama tidak kosong, tidak ada error, dan ada file sementara
            if (!empty($filename) && isset($_FILES[$name]['tmp_name'][$key]) && $_FILES[$name]['error'][$key] === UPLOAD_ERR_OK) { // Memeriksa setiap file.
                $new_filename = uniqid() . '_' . basename($filename); // Membuat nama file unik.
                $target = $upload_dir . $new_filename; // Menentukan path file tujuan.
                if (move_uploaded_file($_FILES[$name]['tmp_name'][$key], $target)) { // Memindahkan file.
                    $uploaded_paths[] = $target; // Menambahkan path file ke array.
                }
            }
        }
    }
    return $uploaded_paths; // Mengembalikan array path file yang diunggah.
}

// Helper function for N1/N5 validation
function validateN1N5Files($file_paths) {
    $has_n1 = false;
    $has_n5 = false;
    if (is_array($file_paths)) {
        foreach ($file_paths as $path) {
            $filename = strtolower(basename($path));
            if (str_contains($filename, 'n1') || str_contains($filename, 'pengantar_nikah')) {
                $has_n1 = true;
            }
            if (str_contains($filename, 'n5') || str_contains($filename, 'izin_orang_tua')) {
                $has_n5 = true;
            }
        }
    }
    return ['has_n1' => $has_n1, 'has_n5' => $has_n5];
}


// Definisi field-field dokumen untuk suami dan istri
$fields_suami_umum = [ // Daftar field dokumen umum untuk suami.
    'kk_suami', 'ktp_suami', 'foto_suami', 'ktp_ayah_suami', 'ktp_ibu_suami', 'ktp_saksi_suami',
    'ijazah_suami', 'akta_suami'
];
$fields_istri_umum = [ // Daftar field dokumen umum untuk istri.
    'kk_istri', 'ktp_istri', 'foto_istri', 'ktp_ayah_istri', 'ktp_ibu_istri', 'ktp_saksi_istri',
    'ijazah_istri', 'akta_istri'
];

// Dokumen kondisional
$fields_suami_kondisional = ['akta_cerai_suami', 'akta_kematian_suami']; // Daftar field dokumen kondisional untuk suami.
$fields_istri_kondisional = ['akta_cerai_istri', 'akta_kematian_istri']; // Daftar field dokumen kondisional untuk istri.


$data_suami = []; // Data dokumen suami yang akan ditampilkan di form.
$data_istri = []; // Data dokumen istri yang akan ditampilkan di form.
$errors_list = []; // Menggunakan array untuk menyimpan semua pesan error validasi.

// Ambil data dokumen yang sudah ada dari tabel dokumen_nikah
$query_check_existing = $koneksi->prepare("SELECT * FROM dokumen_nikah WHERE user_id=? LIMIT 1"); // Mempersiapkan query untuk mengambil dokumen yang sudah ada.
if (!$query_check_existing) { // Tambahkan error checking untuk prepare
    die("Error preparing dokumen_nikah SELECT query: " . $koneksi->error); // Menghentikan eksekusi jika query gagal dipersiapkan.
}
$query_check_existing->bind_param("i", $user_id); // Mengikat ID pengguna.
$query_check_existing->execute(); // Mengeksekusi query.
$result_existing = $query_check_existing->get_result(); // Mendapatkan hasil query.
$existing_data = $result_existing->fetch_assoc(); // Mengambil data yang sudah ada.
$query_check_existing->close(); // Tutup statement setelah digunakan

// Inisialisasi $data_suami dan $data_istri dari $existing_data untuk ditampilkan di form
if ($existing_data) { // Jika ada data dokumen yang sudah ada di database.
    foreach (array_merge($fields_suami_umum, $fields_suami_kondisional) as $field) { // Menggabungkan field umum dan kondisional.
        $data_suami[$field] = isset($existing_data[$field]) ? $existing_data[$field] : ''; // Mengisi data suami dari database.
    }
    // Decode JSON string for n1_n5_suami if it exists
    $data_suami['n1_n5_suami'] = isset($existing_data['n1_n5_suami']) ? json_decode($existing_data['n1_n5_suami'], true) : []; // Mendekode data N1/N5 suami (jika ada).

    foreach (array_merge($fields_istri_umum, $fields_istri_kondisional) as $field) { // Menggabungkan field umum dan kondisional untuk istri.
        $data_istri[$field] = isset($existing_data[$field]) ? $existing_data[$field] : ''; // Mengisi data istri dari database.
    }
    // ktp_wali_istri is now optional, so it's not in fields_istri_umum. Ensure it's still loaded if it exists.
    $data_istri['ktp_wali_istri'] = isset($existing_data['ktp_wali_istri']) ? $existing_data['ktp_wali_istri'] : '';

    $data_istri['n1_n5_istri'] = isset($existing_data['n1_n5_istri']) ? json_decode($existing_data['n1_n5_istri'], true) : [];

} else {
    // Jika belum ada data dokumen, inisialisasi dengan array kosong
    $data_suami['n1_n5_suami'] = []; // Menginisialisasi N1/N5 suami dengan array kosong.
    $data_istri['n1_n5_istri'] = []; // Menginisialisasi N1/N5 istri dengan array kosong.
    $data_istri['ktp_wali_istri'] = ''; // Initialize if no existing data
}

// Ambil data NIK, Nama, dan STATUS PERKAWINAN dari tabel lain (calon_suami, calon_istri, wali_saksi)
$nik_calon_suami = ''; $nama_calon_suami = ''; $status_suami = ''; // Inisialisasi variabel data suami.
$nik_calon_istri = ''; $nama_calon_istri = ''; $status_istri = ''; // Inisialisasi variabel data istri.
$nik_ayah_suami = ''; $nik_ibu_suami = ''; // Inisialisasi NIK ayah/ibu suami.
$nik_ayah_istri = ''; $nik_ibu_istri = ''; // Inisialisasi NIK ayah/ibu istri.
$nik_wali_istri = ''; $nik_saksi_suami = ''; $nik_saksi_istri = ''; // Inisialisasi NIK wali/saksi.

// 1. Ambil data dari tabel calon_suami (termasuk status_suami)
$query_suami_data = $koneksi->prepare("SELECT nik_suami, nik_ayah, nik_ibu, nama_suami, status_suami FROM calon_suami WHERE user_id=? LIMIT 1"); // Query untuk mengambil data calon suami.
if (!$query_suami_data) { // Memeriksa apakah prepared statement berhasil dibuat.
    die("Error preparing calon_suami query: " . $koneksi->error); // Menghentikan eksekusi jika query gagal.
}
$query_suami_data->bind_param("i", $user_id); // Mengikat ID pengguna.
$query_suami_data->execute(); // Mengeksekusi query.
$calon_suami_data = $query_suami_data->get_result()->fetch_assoc(); // Mengambil data calon suami.
if ($calon_suami_data) { // Jika data ditemukan.
    $nik_calon_suami = isset($calon_suami_data['nik_suami']) ? $calon_suami_data['nik_suami'] : ''; // Mengisi NIK calon suami.
    $nik_ayah_suami = isset($calon_suami_data['nik_ayah']) ? $calon_suami_data['nik_ayah'] : ''; // Mengisi NIK ayah suami.
    $nik_ibu_suami = isset($calon_suami_data['nik_ibu']) ? $calon_suami_data['nik_ibu'] : ''; // Mengisi NIK ibu suami.
    $nama_calon_suami = isset($calon_suami_data['nama_suami']) ? $calon_suami_data['nama_suami'] : ''; // Mengisi nama calon suami.
    $status_suami = isset($calon_suami_data['status_suami']) ? $calon_suami_data['status_suami'] : ''; // Mengambil status_suami dari tabel calon_suami.
}
$query_suami_data->close(); // Menutup statement.

// 2. Ambil data dari tabel calon_istri (termasuk status_istri)
$query_istri_data = $koneksi->prepare("SELECT nik_istri, nik_ayah, nik_ibu, nama_istri, status_istri FROM calon_istri WHERE user_id=? LIMIT 1"); // Query untuk mengambil data calon istri.
if (!$query_istri_data) { // Memeriksa apakah prepared statement berhasil dibuat.
    die("Error preparing calon_istri query: " . $koneksi->error); // Menghentikan eksekusi jika query gagal.
}
$query_istri_data->bind_param("i", $user_id); // Mengikat ID pengguna.
$query_istri_data->execute(); // Mengeksekusi query.
$calon_istri_data = $query_istri_data->get_result()->fetch_assoc(); // Mengambil data calon istri.
if ($calon_istri_data) { // Jika data ditemukan.
    $nik_calon_istri = isset($calon_istri_data['nik_istri']) ? $calon_istri_data['nik_istri'] : ''; // Mengisi NIK calon istri.
    $nik_ayah_istri = isset($calon_istri_data['nik_ayah']) ? $calon_istri_data['nik_ayah'] : ''; // Mengisi NIK ayah istri.
    $nik_ibu_istri = isset($calon_istri_data['nik_ibu']) ? $calon_istri_data['nik_ibu'] : ''; // Mengisi NIK ibu istri.
    $nama_calon_istri = isset($calon_istri_data['nama_istri']) ? $calon_istri_data['nama_istri'] : ''; // Mengisi nama calon istri.
    $status_istri = isset($calon_istri_data['status_istri']) ? $calon_istri_data['status_istri'] : ''; // Mengambil status_istri dari tabel calon_istri.
}
$query_istri_data->close(); // Menutup statement.

// 3. Ambil data dari tabel wali_saksi
$query_wali_saksi_data = $koneksi->prepare("SELECT nik_wali, nik_saksi_suami, nik_saksi_istri FROM wali_saksi WHERE user_id=? LIMIT 1"); // Query untuk mengambil data wali dan saksi.
if (!$query_wali_saksi_data) { // Memeriksa apakah prepared statement berhasil dibuat.
    die("Error preparing wali_saksi query: " . $koneksi->error); // Menghentikan eksekusi jika query gagal.
}
$query_wali_saksi_data->bind_param("i", $user_id); // Mengikat ID pengguna.
$query_wali_saksi_data->execute(); // Mengeksekusi query.
$wali_saksi_data = $query_wali_saksi_data->get_result()->fetch_assoc(); // Mengambil data wali dan saksi.
if ($wali_saksi_data) { // Jika data ditemukan.
    $nik_wali_istri = isset($wali_saksi_data['nik_wali']) ? $wali_saksi_data['nik_wali'] : ''; // Mengisi NIK wali istri.
    $nik_saksi_suami = isset($wali_saksi_data['nik_saksi_suami']) ? $wali_saksi_data['nik_saksi_suami'] : ''; // Mengisi NIK saksi suami.
    $nik_saksi_istri = isset($wali_saksi_data['nik_saksi_istri']) ? $wali_saksi_data['nik_saksi_istri'] : ''; // Mengisi NIK saksi istri.
}
$query_wali_saksi_data->close(); // Menutup statement.


// =======================================================================
// LOGIC UNTUK MEMPROSES POST REQUEST DAN VALIDASI
// =======================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Memeriksa apakah permintaan adalah POST.
    // --- PROTEKSI SERVER-SIDE: Tolak jika form sudah dikunci ---
    if (!$is_form_editable) { // Memeriksa apakah form tidak bisa diedit.
        $error = "Data Anda sudah difinalisasi dan tidak dapat diubah lagi. Anda hanya bisa melihatnya."; // Menyetel pesan error.
        // Hentikan eksekusi lebih lanjut untuk POST request ini
        // header("Location: ../dashboard.php"); // Opsional: redirect user
        // exit;
    } else {
        // Inisialisasi save_data_suami dan save_data_istri dengan data yang sudah ada di database (jika ada)
        // Ini PENTING agar dokumen yang sudah diupload sebelumnya tidak dianggap kosong jika tidak di-upload ulang
        $save_data_suami = []; // Inisialisasi array untuk data suami yang akan disimpan.
        $save_data_istri = []; // Inisialisasi array untuk data istri yang akan disimpan.

        if ($existing_data) { // Jika ada data dokumen di database.
            foreach (array_merge($fields_suami_umum, $fields_suami_kondisional) as $field) { // Menggabungkan field umum dan kondisional.
                $save_data_suami[$field] = isset($existing_data[$field]) ? $existing_data[$field] : null; // Mengisi data suami dari database.
            }
            $save_data_suami['n1_n5_suami'] = isset($existing_data['n1_n5_suami']) ? $existing_data['n1_n5_suami'] : null;
            
            // Ensure ktp_wali_istri is loaded from existing_data even if not in fields_istri_umum
            foreach (array_merge($fields_istri_umum, $fields_istri_kondisional) as $field) {
                $save_data_istri[$field] = isset($existing_data[$field]) ? $existing_data[$field] : null;
            }
            $save_data_istri['ktp_wali_istri'] = isset($existing_data['ktp_wali_istri']) ? $existing_data['ktp_wali_istri'] : null;

            $data_n1_n5_istri_from_db = isset($existing_data['n1_n5_istri']) ? json_decode($existing_data['n1_n5_istri'], true) : [];
            $save_data_istri['n1_n5_istri'] = $data_n1_n5_istri_from_db; // Simpan sebagai array PHP
        } else {
            // If no existing data, ensure n1_n5 fields are initialized as empty JSON strings for saving later
            $save_data_suami['n1_n5_suami'] = []; // Initialize as empty array
            $save_data_istri['n1_n5_istri'] = []; // Initialize as empty array
            $save_data_istri['ktp_wali_istri'] = null; // Initialize as null if no existing data
        }


        // Proses upload file baru dan timpa nilai jika ada upload baru
        foreach (array_merge($fields_suami_umum, $fields_suami_kondisional) as $field) { // Melakukan iterasi untuk setiap field dokumen suami.
            $uploaded_path = uploadFile($field); // Mengunggah file.
            if ($uploaded_path !== null) { // Hanya update path jika ada file baru diupload.
                $save_data_suami[$field] = $uploaded_path; // Menimpa path dengan yang baru diunggah.
            }
        }
        $uploaded_n1_n5_suami = uploadMultipleFiles('n1_n5_suami'); // Mengunggah multiple file N1/N5 suami.
        if (!empty($uploaded_n1_n5_suami)) { // Jika ada file baru untuk N1/N5, timpa.
            $save_data_suami['n1_n5_suami'] = $uploaded_n1_n5_suami; // Simpan sebagai array PHP
        } else {
            // If no new files, ensure it retains the old array or empty array
            if (!isset($save_data_suami['n1_n5_suami']) || $save_data_suami['n1_n5_suami'] === null) {
                $save_data_suami['n1_n5_suami'] = [];
            }
        }


        foreach (array_merge($fields_istri_umum, $fields_istri_kondisional) as $field) { // Melakukan iterasi untuk setiap field dokumen istri.
            $uploaded_path = uploadFile($field); // Mengunggah file.
            if ($uploaded_path !== null) { // Hanya update path jika ada file baru diupload.
                $save_data_istri[$field] = $uploaded_path; // Menimpa path dengan yang baru diunggah.
            }
        }
        // Handle upload for ktp_wali_istri separately as it's optional
        $uploaded_ktp_wali_istri = uploadFile('ktp_wali_istri');
        if ($uploaded_ktp_wali_istri !== null) {
            $save_data_istri['ktp_wali_istri'] = $uploaded_ktp_wali_istri;
        } else {
            // If no new upload and no existing data, ensure it's null
            if (!isset($save_data_istri['ktp_wali_istri']) || $save_data_istri['ktp_wali_istri'] === null) {
                $save_data_istri['ktp_wali_istri'] = null;
            }
        }

        $uploaded_n1_n5_istri = uploadMultipleFiles('n1_n5_istri'); // Mengunggah multiple file N1/N5 istri.
        if (!empty($uploaded_n1_n5_istri)) { // Jika ada file baru untuk N1/N5, timpa.
            $save_data_istri['n1_n5_istri'] = $uploaded_n1_n5_istri; // Simpan sebagai array PHP
        } else {
            // If no new files, ensure it retains the old array or empty array
            if (!isset($save_data_istri['n1_n5_istri']) || $save_data_istri['n1_n5_istri'] === null) {
                $save_data_istri['n1_n5_istri'] = [];
            }
        }


        // ===================================================================
        // VALIDASI DOKUMEN WAJIB DAN KONDISIONAL (TANPA OCR)
        // ===================================================================

        // Dokumen Wajib Umum Calon Suami
        foreach ($fields_suami_umum as $field) { // Melakukan iterasi untuk setiap field dokumen umum suami.
            $label = ''; // Default label.
            switch ($field) { // Menentukan label yang sesuai untuk setiap field.
                case 'kk_suami': $label = 'Kartu Keluarga Suami'; break;
                case 'ktp_suami': $label = 'KTP Calon Suami'; break;
                case 'foto_suami': $label = 'Pas Foto Suami'; break;
                case 'ktp_ayah_suami': $label = 'KTP Ayah Suami'; break;
                case 'ktp_ibu_suami': $label = 'KTP Ibu Suami'; break;
                case 'ktp_saksi_suami': $label = 'KTP Saksi Suami'; break;
                case 'ijazah_suami': $label = 'Ijazah Terakhir Suami'; break;
                case 'akta_suami': $label = 'Akta Kelahiran Suami'; break;
            }
            if (empty($save_data_suami[$field])) { // Cek apakah path dokumen ini kosong (artinya belum diunggah).
                $errors_list[] = "❌ {$label} wajib diunggah."; // Tambahkan pesan error jika dokumen wajib belum diunggah.
            }
        }

        // Validasi Formulir NA Suami (N1 & N5) - Cek keberadaan file N1 dan N5 berdasarkan nama
        $n1_n5_suami_status = validateN1N5Files($save_data_suami['n1_n5_suami']); // Langsung gunakan array PHP
        if (!$n1_n5_suami_status['has_n1'] || !$n1_n5_suami_status['has_n5']) {
            $errors_list[] = "❌ Formulir NA Suami (N1 & N5) wajib diunggah kedua-duanya.";
        }


        // Dokumen Wajib Umum Calon Istri (KTP Wali Istri tidak lagi di sini)
        foreach ($fields_istri_umum as $field) { // Melakukan iterasi untuk setiap field dokumen umum istri.
            $label = ''; // Default label.
            switch ($field) { // Menentukan label yang sesuai untuk setiap field.
                case 'kk_istri': $label = 'Kartu Keluarga Istri'; break;
                case 'ktp_istri': $label = 'KTP Calon Istri'; break;
                case 'foto_istri': $label = 'Pas Foto Istri'; break;
                case 'ktp_ayah_istri': $label = 'KTP Ayah Istri'; break;
                case 'ktp_ibu_istri': $label = 'KTP Ibu Istri'; break;
                case 'ktp_saksi_istri': $label = 'KTP Saksi Istri'; break;
                // case 'ktp_wali_istri': $label = 'KTP Wali Istri'; break; // BARIS INI DIHAPUS
                case 'ijazah_istri': $label = 'Ijazah Terakhir Istri'; break;
                case 'akta_istri': $label = 'Akta Kelahiran Istri'; break;
            }
            if (empty($save_data_istri[$field])) { // Cek apakah path dokumen ini kosong.
                $errors_list[] = "❌ {$label} wajib diunggah."; // Tambahkan pesan error.
            }
        }
        // KTP Wali Istri tidak wajib, jadi tidak perlu divalidasi di sini
        // if (empty($save_data_istri['ktp_wali_istri'])) {
        //     $errors_list[] = "❌ KTP Wali Istri wajib diunggah.";
        // }


        // Validasi Formulir NA Istri (N1 & N5) - Cek keberadaan file N1 dan N5 berdasarkan nama
        $n1_n5_istri_status = validateN1N5Files($save_data_istri['n1_n5_istri']); // Langsung gunakan array PHP
        if (!$n1_n5_istri_status['has_n1'] || !$n1_n5_istri_status['has_n5']) {
            $errors_list[] = "❌ Formulir NA Istri (N1 & N5) wajib diunggah kedua-duanya.";
        }

        // Validasi Kondisional Akta Suami berdasarkan status_suami
        if ((isset($status_suami) ? $status_suami : '') === 'Cerai Mati') { // Jika status suami adalah 'Cerai Mati'.
            if (empty(isset($save_data_suami['akta_kematian_suami']) ? $save_data_suami['akta_kematian_suami'] : '')) { // Cek apakah akta kematian suami kosong.
                $errors_list[] = "❌ Akta Kematian Suami wajib diunggah karena status perkawinan 'Cerai Mati'."; // Tambahkan pesan error.
            }
        } elseif ((isset($status_suami) ? $status_suami : '') === 'Cerai Hidup') { // Jika status suami adalah 'Cerai Hidup'.
            if (empty(isset($save_data_suami['akta_cerai_suami']) ? $save_data_suami['akta_cerai_suami'] : '')) { // Cek apakah akta cerai suami kosong.
                $errors_list[] = "❌ Akta Cerai Suami wajib diunggah karena status perkawinan 'Cerai Hidup'."; // Tambahkan pesan error.
            }
        }

        // Validasi Kondisional Akta Istri berdasarkan status_istri
        if ((isset($status_istri) ? $status_istri : '') === 'Cerai Mati') { // Jika status istri adalah 'Cerai Mati'.
            if (empty(isset($save_data_istri['akta_kematian_istri']) ? $save_data_istri['akta_kematian_istri'] : '')) { // Cek apakah akta kematian istri kosong.
                $errors_list[] = "❌ Akta Kematian Istri wajib diunggah karena status perkawinan 'Cerai Mati'."; // Tambahkan pesan error.
            }
        } elseif ((isset($status_istri) ? $status_istri : '') === 'Cerai Hidup') { // Jika status istri adalah 'Cerai Hidup'.
            if (empty(isset($save_data_istri['akta_cerai_istri']) ? $save_data_istri['akta_cerai_istri'] : '')) { // Cek apakah akta cerai istri kosong.
                $errors_list[] = "❌ Akta Cerai Istri wajib diunggah karena status perkawinan 'Cerai Hidup'."; // Tambahkan pesan error.
            }
        }
        // ===================================================================
        // END VALIDASI
        // ===================================================================

        if (empty($errors_list)) { // Hanya proses penyimpanan jika tidak ada error validasi.
            // Gabungkan semua data dokumen suami dan istri ke dalam satu array untuk penyimpanan
            // Convert N1/N5 arrays to JSON strings for database storage
            $save_data_suami['n1_n5_suami'] = json_encode($save_data_suami['n1_n5_suami']);
            $save_data_istri['n1_n5_istri'] = json_encode($save_data_istri['n1_n5_istri']);

            $data_to_save = array_merge($save_data_suami, $save_data_istri); // Menggabungkan semua data dokumen.

            // Filter kolom yang akan di-update/insert
            $all_columns_to_save = array_keys($data_to_save); // Mengambil semua nama kolom.
            $all_values_to_save = array_values($data_to_save); // Mengambil semua nilai kolom.

            $all_types_str = str_repeat('s', count($all_columns_to_save)); // Semua path adalah string, jadi tipe 's'.

            if ($existing_data) { // Jika data sudah ada di database (melakukan UPDATE).
                // Update existing data
                $update_fields_sql = implode('=?, ', $all_columns_to_save) . '=?'; // Membuat bagian SET dari query UPDATE.
                $stmt = $koneksi->prepare("UPDATE dokumen_nikah SET " . $update_fields_sql . " WHERE user_id = ?"); // Mempersiapkan query UPDATE.
                if (!$stmt) { // Memeriksa apakah prepared statement berhasil dibuat.
                    $errors_list[] = "❌ Gagal menyiapkan update query: " . $koneksi->error; // Menambahkan pesan error.
                } else {
                    $bind_params_for_update = array_merge($all_values_to_save, [$user_id]); // Menggabungkan nilai dan user_id untuk binding.
                    $bind_types_for_update = $all_types_str . 'i'; // Menggabungkan tipe data string dan integer.
                    
                    if (count($bind_params_for_update) !== (count($all_columns_to_save) + 1)) { // Memeriksa kecocokan jumlah parameter.
                           $errors_list[] = "Jumlah parameter update tidak cocok."; // Menambahkan pesan error.
                    } else {
                           // Menggunakan referensi untuk bind_param
                           $refs = [];
                           foreach ($bind_params_for_update as $key => $value) {
                               $refs[$key] = &$bind_params_for_update[$key];
                           }
                           call_user_func_array([$stmt, 'bind_param'], array_merge([$bind_types_for_update], $refs));
                           // $stmt->bind_param($bind_types_for_update, ...$bind_params_for_update); // BARIS INI DIUBAH: Menggunakan call_user_func_array untuk PHP < 5.6
                           if ($stmt->execute()) { // Mengeksekusi query UPDATE.
                                $success_message = "Dokumen berhasil diperbarui!"; // Menyetel pesan sukses.
                                header("Location: cek_dokumen.php"); // Mengarahkan ke halaman cek_dokumen.php.
                                exit; // Menghentikan eksekusi.
                           } else {
                                $errors_list[] = "❌ Gagal memperbarui data dokumen: " . $stmt->error; // Menambahkan pesan error.
                           }
                    }
                    $stmt->close(); // Menutup statement.
                }
            } else { // Jika data belum ada di database (melakukan INSERT).
                // Insert new data
                $insert_columns_sql = implode(', ', array_merge(['user_id'], $all_columns_to_save)); // Membuat daftar kolom untuk INSERT.
                $insert_placeholders_sql = '?' . str_repeat(', ?', count($all_columns_to_save)); // Membuat placeholder untuk nilai INSERT.
                $stmt = $koneksi->prepare("INSERT INTO dokumen_nikah (" . $insert_columns_sql . ") VALUES (" . $insert_placeholders_sql . ")"); // Mempersiapkan query INSERT.
                if (!$stmt) { // Memeriksa apakah prepared statement berhasil dibuat.
                    $errors_list[] = "❌ Gagal menyiapkan insert query: " . $koneksi->error; // Menambahkan pesan error.
                } else {
                    $bind_params_for_insert = array_merge([$user_id], $all_values_to_save); // Menggabungkan user_id dan nilai untuk binding.
                    $bind_types_for_insert = 'i' . $all_types_str; // Menggabungkan tipe data integer dan string.
                    
                    if (count($bind_params_for_insert) !== (count($all_columns_to_save) + 1)) { // Memeriksa kecocokan jumlah parameter.
                           $errors_list[] = "Jumlah parameter insert tidak cocok."; // Menambahkan pesan error.
                    } else {
                           // Menggunakan referensi untuk bind_param
                           $refs = [];
                           foreach ($bind_params_for_insert as $key => $value) {
                               $refs[$key] = &$bind_params_for_insert[$key];
                           }
                           call_user_func_array([$stmt, 'bind_param'], array_merge([$bind_types_for_insert], $refs));
                           // $stmt->bind_param($bind_types_for_insert, ...$bind_params_for_insert); // BARIS INI DIUBAH: Menggunakan call_user_func_array untuk PHP < 5.6
                           if ($stmt->execute()) { // Mengeksekusi query INSERT.
                                $success_message = "Dokumen berhasil disimpan!"; // Menyetel pesan sukses.
                                header("Location: cek_dokumen.php"); // Mengarahkan ke halaman cek_dokumen.php.
                                exit; // Menghentikan eksekusi.
                           } else {
                                $errors_list[] = "❌ Gagal menyimpan data dokumen baru: " . $stmt->error; // Menambahkan pesan error.
                           }
                    }
                    $stmt->close(); // Menutup statement.
                }
            }
        }
    } // End of else (!is_form_editable)
}

// --- START: Update $data_suami and $data_istri with $save_data_suami and $save_data_istri for current render ---
// This ensures that even on validation failure, newly uploaded files are displayed.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // For single files, copy directly
    foreach (array_merge($fields_suami_umum, $fields_suami_kondisional) as $field) {
        if (isset($save_data_suami[$field])) {
            $data_suami[$field] = $save_data_suami[$field];
        }
    }
    // For n1_n5_suami, ensure it's an array for display
    if (isset($save_data_suami['n1_n5_suami'])) {
        $data_suami['n1_n5_suami'] = $save_data_suami['n1_n5_suami']; // It's already an array from validation
    }

    foreach (array_merge($fields_istri_umum, $fields_istri_kondisional) as $field) {
        if (isset($save_data_istri[$field])) {
            $data_istri[$field] = $save_data_istri[$field];
        }
    }
    // Ensure ktp_wali_istri is also updated for display
    if (isset($save_data_istri['ktp_wali_istri'])) {
        $data_istri['ktp_wali_istri'] = $save_data_istri['ktp_wali_istri'];
    }
    // For n1_n5_istri, ensure it's an array for display
    if (isset($save_data_istri['n1_n5_istri'])) {
        $data_istri['n1_n5_istri'] = $save_data_istri['n1_n5_istri']; // It's already an array from validation
    }
}
// --- END: Update $data_suami and $data_istri for current render ---


// Menampilkan error jika ada setelah POST request. Jika ada error, gabungkan menjadi satu string.
if (!empty($errors_list)) { // Jika ada error dalam daftar error.
    $error = implode('<br>', $errors_list); // Menggabungkan semua pesan error menjadi satu string dengan <br> sebagai pemisah.
}

// Pastikan koneksi database ditutup di akhir skrip
$koneksi->close(); // Menutup koneksi database.
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"> <!-- Menentukan encoding karakter untuk dokumen. -->
<title>Upload Dokumen Persyaratan</title> <!-- Judul halaman yang akan muncul di tab browser. -->
<meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Mengatur viewport untuk responsivitas di berbagai perangkat. -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Mengimpor Bootstrap CSS untuk styling. -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Mengimpor Bootstrap Icons untuk ikon. -->
<style>
/* Gaya CSS untuk tampilan halaman */
body { background: linear-gradient(to bottom right, #f0fdfa, #d1fae5); font-family: 'Segoe UI', sans-serif; } /* Gaya latar belakang dan font body. */
.step-nav .nav-link { border-radius: 25px; font-weight: 500; padding: 10px 20px; color: #065f46; border: 2px solid #16a34a; } /* Gaya untuk tautan navigasi langkah. */
.step-nav .nav-link.active { background-color: #16a34a; color: #fff; } /* Gaya untuk tautan navigasi langkah yang aktif. */
.step-nav .nav-link.bg-success {
    background-color: #28a745 !important;
    color: #fff !important;
    pointer-events: auto; /* Enable if step is completed/active */
}
.form-container {
    background-color: #fff;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    position: relative; /* Penting untuk overlay */
}
.form-label { font-weight: 600; color: #065f46; } /* Gaya untuk label form. */
.btn-next { background-color: #16a34a; color: white; font-weight: 600; border-radius: 25px; } /* Gaya untuk tombol "Next". */
.btn-next:hover { background-color: #15803d; } /* Gaya hover untuk tombol "Next". */
.nav-tabs .nav-link.active { background-color: #16a34a; color: #fff !important; } /* Gaya untuk tab navigasi yang aktif. */
.nav-tabs .nav-link { color: #065f46; font-weight: 500; } /* Gaya untuk tab navigasi. */
.preview { max-width: 100%; height: auto; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); margin-top: 10px; } /* Gaya untuk pratinjau gambar. */
.file-info { font-size: 0.9em; color: #065f46; margin-top: 4px; } /* Gaya untuk informasi file. */
.preview-container { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-around; } /* Gaya untuk container pratinjau multiple file. */
.preview-item { flex: 0 0 calc(50% - 5px); /* Gaya untuk setiap item pratinjau. */
    box-sizing: border-box;
    text-align: center;
}
.preview-item .preview { width: 100%; height: auto; } /* Gaya pratinjau di dalam item. */
/* Style untuk field yang disabled/readonly */
.form-control:disabled, .form-select:disabled, textarea:disabled {
    background-color: #e9ecef;
    opacity: 1;
    cursor: not-allowed;
}
</style>
</head>
<body>

<div class="container my-5">
    <div class="text-center mb-4">
        <h3 class="form-title">Form Daftar Nikah Online</h3> <!-- Judul form. -->
        <p class="text-muted">Silakan upload dokumen persyaratan</p> <!-- Deskripsi form. -->
    </div>

    <ul class="nav justify-content-center mb-4 step-nav">
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Jadwal & Lokasi</a></li> <!-- Tautan navigasi langkah. -->
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Suami</a></li> <!-- Tautan navigasi langkah. -->
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Calon Istri</a></li> <!-- Tautan navigasi langkah. -->
        <li class="nav-item"><a class="nav-link bg-success text-white" href="#">Wali & Saksi</a></li> <!-- Tautan navigasi langkah. -->
        <li class="nav-item"><a class="nav-link active bg-success text-white" href="dokumen.php">Upload Dokumen</a></li> <!-- Tautan navigasi langkah aktif. -->
        <li class="nav-item"><a class="nav-link text-success border border-success" href="#">Cek Dokumen</a></li> <!-- Tautan navigasi langkah. -->
    </ul>

    <?php if (!empty($success_message)): ?> <!-- Menampilkan pesan sukses jika ada. -->
        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?> <!-- Menampilkan pesan error jika ada. -->
        <div class="alert alert-danger">
            <ul>
                <li><?= htmlspecialchars($error) ?></li>
            </ul>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <?php if (!$is_form_editable): // Tampilkan pesan read-only di atas form jika tidak ada overlay ?>
            <div class="alert alert-info text-center" role="alert">
                Dokumen Pendaftaran Telah Difinalisasi dan Tidak Dapat Diubah. Anda Hanya Dapat Melihatnya. <!-- Pesan jika form tidak bisa diedit. -->
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data"> <!-- Formulir utama dengan metode POST dan dukungan upload file. -->
            <ul class="nav nav-tabs mb-4" id="tabForm" role="tablist">
                <li class="nav-item">
                    <button class="nav-link <?= $active_tab == 'dokumen_suami' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#dokumen_suami" type="button">Dokumen Calon Suami</button> <!-- Tombol tab untuk dokumen suami. -->
                </li>
                <li class="nav-item">
                    <button class="nav-link <?= $active_tab == 'dokumen_istri' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#dokumen_istri" type="button">Dokumen Calon Istri</button> <!-- Tombol tab untuk dokumen istri. -->
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade <?= $active_tab == 'dokumen_suami' ? 'show active' : '' ?>" id="dokumen_suami"> <!-- Konten tab dokumen suami. -->
                    <div class="row g-3">
                        <?php foreach($fields_suami_umum as $name): // Melakukan iterasi untuk setiap field dokumen umum suami. ?>
                            <div class="col-md-6">
                                <label class="form-label">
                                    <?php
                                        // Dynamic label based on field name
                                        $display_label = '';
                                        switch ($name) {
                                            case 'kk_suami': $display_label = 'Kartu Keluarga'; break;
                                            case 'ktp_suami': $display_label = 'KTP Calon'; break;
                                            case 'foto_suami': $display_label = 'Pas Foto'; break;
                                            case 'ktp_ayah_suami': $display_label = 'KTP Ayah'; break;
                                            case 'ktp_ibu_suami': $display_label = 'KTP Ibu'; break;
                                            case 'ktp_saksi_suami': $display_label = 'KTP Saksi'; break;
                                            case 'ijazah_suami': $display_label = 'Ijazah Terakhir'; break;
                                            case 'akta_suami': $display_label = 'Akta Kelahiran'; break;
                                        }
                                        echo $display_label;
                                    ?>
                                    <span class="text-danger">*</span> <!-- Indikator wajib. -->
                                </label>
                                <?php if (!empty(isset($data_suami[$name]) ? $data_suami[$name] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                    <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_suami[$name]) ? $data_suami[$name] : '')) ?></div> <!-- Menampilkan nama file yang sudah diunggah. -->
                                    <?php if (pathinfo(isset($data_suami[$name]) ? $data_suami[$name] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                        <div class="mt-2">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                            <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_suami[$name]) ? $data_suami[$name] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol untuk melihat PDF. -->
                                        </div>
                                    <?php else: ?> <!-- Jika file adalah gambar. -->
                                        <img src="<?= htmlspecialchars(isset($data_suami[$name]) ? $data_suami[$name] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                    <?php endif; ?>
                                    <input type="file" name="<?= $name ?>" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file untuk upload. onchange diubah. -->
                                <?php else: ?> <!-- Jika file belum diunggah. -->
                                    <input type="file" name="<?= $name ?>" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file untuk upload. onchange diubah. -->
                                <?php endif; ?>
                                <div id="preview_<?= $name ?>" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                                <div id="alert_<?= $name ?>" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                            </div>
                        <?php endforeach; ?>

                        <!-- Conditional fields for Suami -->
                        <div class="col-md-6" id="akta_cerai_suami_container" style="display: <?= (isset($status_suami) ? $status_suami : '') === 'Cerai Hidup' ? 'block' : 'none' ?>;"> <!-- Container untuk akta cerai suami (kondisional). -->
                            <label class="form-label">Akta Cerai <span class="text-danger">*</span></label> <!-- Label untuk akta cerai. -->
                            <?php if (!empty(isset($data_suami['akta_cerai_suami']) ? $data_suami['akta_cerai_suami'] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_suami['akta_cerai_suami']) ? $data_suami['akta_cerai_suami'] : '')) ?></div> <!-- Menampilkan nama file. -->
                                <?php if (pathinfo(isset($data_suami['akta_cerai_suami']) ? $data_suami['akta_cerai_suami'] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                    <div class="mt-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                        <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_suami['akta_cerai_suami']) ? $data_suami['akta_cerai_suami'] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                    </div>
                                <?php else: ?> <!-- Jika file adalah gambar. -->
                                    <img src="<?= htmlspecialchars(isset($data_suami['akta_cerai_suami']) ? $data_suami['akta_cerai_suami'] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                <?php endif; ?>
                                <input type="file" name="akta_cerai_suami" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php else: ?> <!-- Jika file belum diunggah. -->
                                <input type="file" name="akta_cerai_suami" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php endif; ?>
                            <div id="preview_akta_cerai_suami" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_akta_cerai_suami" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>

                        <div class="col-md-6" id="akta_kematian_suami_container" style="display: <?= (isset($status_suami) ? $status_suami : '') === 'Cerai Mati' ? 'block' : 'none' ?>;"> <!-- Container untuk akta kematian suami (kondisional). -->
                            <label class="form-label">Akta Kematian <span class="text-danger">*</span></label> <!-- Label untuk akta kematian. -->
                            <?php if (!empty(isset($data_suami['akta_kematian_suami']) ? $data_suami['akta_kematian_suami'] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_suami['akta_kematian_suami']) ? $data_suami['akta_kematian_suami'] : '')) ?></div> <!-- Menampilkan nama file. -->
                                <?php if (pathinfo(isset($data_suami['akta_kematian_suami']) ? $data_suami['akta_kematian_suami'] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                    <div class="mt-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                        <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_suami['akta_kematian_suami']) ? $data_suami['akta_kematian_suami'] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                    </div>
                                <?php else: ?> <!-- Jika file adalah gambar. -->
                                    <img src="<?= htmlspecialchars(isset($data_suami['akta_kematian_suami']) ? $data_suami['akta_kematian_suami'] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                <?php endif; ?>
                                <input type="file" name="akta_kematian_suami" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php else: ?> <!-- Jika file belum diunggah. -->
                                <input type="file" name="akta_kematian_suami" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php endif; ?>
                            <div id="preview_akta_kematian_suami" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_akta_kematian_suami" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>
                        <!-- End Conditional fields for Suami -->

                        <div class="col-md-6">
                            <label class="form-label">Formulir NA dan Dokumen Persyaratan Lainnya<span class="text-danger">*</span></label> <!-- Label untuk formulir NA dan dokumen lainnya. -->
                            <?php if (!empty(isset($data_suami['n1_n5_suami']) ? $data_suami['n1_n5_suami'] : []) && is_array(isset($data_suami['n1_n5_suami']) ? $data_suami['n1_n5_suami'] : [])): // Cek jika ada array path ?>
                                <div class="file-info">📁 Sudah diupload:
                                    <div class="preview-container">
                                    <?php foreach ((isset($data_suami['n1_n5_suami']) ? $data_suami['n1_n5_suami'] : []) as $path): ?> <!-- Melakukan iterasi untuk setiap file N1/N5. -->
                                        <div class="preview-item">
                                            <small><?= htmlspecialchars(basename($path)) ?></small><br> <!-- Menampilkan nama file. -->
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                                <div class="mt-2">
                                                    <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                                    <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars($path) ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                                </div>
                                            <?php else: ?> <!-- Jika file adalah gambar. -->
                                                <img src="<?= htmlspecialchars($path) ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="n1_n5_suami[]" class="form-control mt-2" multiple onchange="handleMultipleFilesPreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file multiple. onchange diubah. -->
                            <div id="preview_n1_n5_suami" class="mt-2 preview-container"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_n1_n5_suami" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade <?= $active_tab == 'dokumen_istri' ? 'show active' : '' ?>" id="dokumen_istri"> <!-- Konten tab dokumen istri. -->
                    <div class="row g-3">
                        <?php
                        // Filter ktp_wali_istri dari loop umum untuk istri
                        $fields_istri_display = array_filter($fields_istri_umum, function($field) {
                            return $field !== 'ktp_wali_istri';
                        });
                        foreach($fields_istri_display as $name): // Melakukan iterasi untuk setiap field dokumen umum istri (kecuali KTP Wali).
                        ?>
                            <div class="col-md-6">
                                <label class="form-label">
                                    <?php
                                        // Dynamic label based on field name
                                        $display_label = '';
                                        switch ($name) {
                                            case 'kk_istri': $display_label = 'Kartu Keluarga'; break;
                                            case 'ktp_istri': $display_label = 'KTP Calon'; break;
                                            case 'foto_istri': $display_label = 'Pas Foto'; break;
                                            case 'ktp_ayah_istri': $display_label = 'KTP Ayah'; break;
                                            case 'ktp_ibu_istri': $display_label = 'KTP Ibu'; break;
                                            case 'ktp_saksi_istri': $display_label = 'KTP Saksi'; break;
                                            // case 'ktp_wali_istri': $display_label = 'KTP Wali'; break; // BARIS INI DIHAPUS
                                            case 'ijazah_istri': $display_label = 'Ijazah Terakhir'; break;
                                            case 'akta_istri': $display_label = 'Akta Kelahiran'; break;
                                        }
                                        echo $display_label;
                                    ?>
                                    <span class="text-danger">*</span> <!-- Indikator wajib. -->
                                </label>
                                <?php if (!empty(isset($data_istri[$name]) ? $data_istri[$name] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                    <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_istri[$name]) ? $data_istri[$name] : '')) ?></div> <!-- Menampilkan nama file. -->
                                    <?php if (pathinfo(isset($data_istri[$name]) ? $data_istri[$name] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                        <div class="mt-2">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                            <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_istri[$name]) ? $data_istri[$name] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                    </div>
                                    <?php else: ?> <!-- Jika file adalah gambar. -->
                                        <img src="<?= htmlspecialchars(isset($data_istri[$name]) ? $data_istri[$name] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                    <?php endif; ?>
                                    <input type="file" name="<?= $name ?>" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                                <?php else: ?> <!-- Jika file belum diunggah. -->
                                    <input type="file" name="<?= $name ?>" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                                <?php endif; ?>
                                <div id="preview_<?= $name ?>" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                                <div id="alert_<?= $name ?>" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                            </div>
                        <?php endforeach; ?>

                        <!-- BARIS INI DITAMBAHKAN: Field KTP Wali Istri (tidak wajib) -->
                        <div class="col-md-6">
                            <label class="form-label">KTP Wali Istri</label> <!-- Label tanpa tanda wajib. -->
                            <?php if (!empty(isset($data_istri['ktp_wali_istri']) ? $data_istri['ktp_wali_istri'] : '')): ?>
                                <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_istri['ktp_wali_istri']) ? $data_istri['ktp_wali_istri'] : '')) ?></div>
                                <?php if (pathinfo(isset($data_istri['ktp_wali_istri']) ? $data_istri['ktp_wali_istri'] : '', PATHINFO_EXTENSION) === 'pdf'): ?>
                                    <div class="mt-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                        <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_istri['ktp_wali_istri']) ? $data_istri['ktp_wali_istri'] : '') ?>" target="_blank">Lihat PDF</a>
                                    </div>
                                <?php else: ?>
                                    <img src="<?= htmlspecialchars(isset($data_istri['ktp_wali_istri']) ? $data_istri['ktp_wali_istri'] : '') ?>" class="preview" alt="Preview">
                                <?php endif; ?>
                                <input type="file" name="ktp_wali_istri" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>>
                            <?php else: ?>
                                <input type="file" name="ktp_wali_istri" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>>
                            <?php endif; ?>
                            <div id="preview_ktp_wali_istri" class="mt-2"></div>
                            <div id="alert_ktp_wali_istri" class="mt-2"></div>
                        </div>
                        <!-- END Field KTP Wali Istri -->


                        <!-- Conditional fields for Istri -->
                        <div class="col-md-6" id="akta_cerai_istri_container" style="display: <?= (isset($status_istri) ? $status_istri : '') === 'Cerai Hidup' ? 'block' : 'none' ?>;"> <!-- Container akta cerai istri (kondisional). -->
                            <label class="form-label">Akta Cerai <span class="text-danger">*</span></label> <!-- Label akta cerai. -->
                            <?php if (!empty(isset($data_istri['akta_cerai_istri']) ? $data_istri['akta_cerai_istri'] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_istri['akta_cerai_istri']) ? $data_istri['akta_cerai_istri'] : '')) ?></div> <!-- Menampilkan nama file. -->
                                <?php if (pathinfo(isset($data_istri['akta_cerai_istri']) ? $data_istri['akta_cerai_istri'] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                    <div class="mt-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                        <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_istri['akta_cerai_istri']) ? $data_istri['akta_cerai_istri'] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                    </div>
                                <?php else: ?> <!-- Jika file adalah gambar. -->
                                    <img src="<?= htmlspecialchars(isset($data_istri['akta_cerai_istri']) ? $data_istri['akta_cerai_istri'] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                <?php endif; ?>
                                <input type="file" name="akta_cerai_istri" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php else: ?> <!-- Jika file belum diunggah. -->
                                <input type="file" name="akta_cerai_istri" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php endif; ?>
                            <div id="preview_akta_cerai_istri" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_akta_cerai_istri" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>

                        <div class="col-md-6" id="akta_kematian_istri_container" style="display: <?= (isset($status_istri) ? $status_istri : '') === 'Cerai Mati' ? 'block' : 'none' ?>;"> <!-- Container akta kematian istri (kondisional). -->
                            <label class="form-label">Akta Kematian <span class="text-danger">*</span></label> <!-- Label akta kematian. -->
                            <?php if (!empty(isset($data_istri['akta_kematian_istri']) ? $data_istri['akta_kematian_istri'] : '')): ?> <!-- Memeriksa apakah file sudah diunggah. -->
                                <div class="file-info">📁 Sudah diupload: <?= htmlspecialchars(basename(isset($data_istri['akta_kematian_istri']) ? $data_istri['akta_kematian_istri'] : '')) ?></div> <!-- Menampilkan nama file. -->
                                <?php if (pathinfo(isset($data_istri['akta_kematian_istri']) ? $data_istri['akta_kematian_istri'] : '', PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                    <div class="mt-2">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                        <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars(isset($data_istri['akta_kematian_istri']) ? $data_istri['akta_kematian_istri'] : '') ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                    </div>
                                <?php else: ?> <!-- Jika file adalah gambar. -->
                                    <img src="<?= htmlspecialchars(isset($data_istri['akta_kematian_istri']) ? $data_istri['akta_kematian_istri'] : '') ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                <?php endif; ?>
                                <input type="file" name="akta_kematian_istri" class="form-control mt-2" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php else: ?> <!-- Jika file belum diunggah. -->
                                <input type="file" name="akta_kematian_istri" class="form-control" onchange="handleFilePreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file. onchange diubah. -->
                            <?php endif; ?>
                            <div id="preview_akta_kematian_istri" class="mt-2"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_akta_kematian_istri" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>
                        <!-- End Conditional fields for Istri -->

                        <div class="col-md-6">
                            <label class="form-label">Formulir NA dan Dokumen Persyaratan Lainnya<span class="text-danger">*</span></label> <!-- Label untuk formulir NA dan dokumen lainnya. -->
                            <?php if (!empty(isset($data_istri['n1_n5_istri']) ? $data_istri['n1_n5_istri'] : []) && is_array(isset($data_istri['n1_n5_istri']) ? $data_istri['n1_n5_istri'] : [])): // Cek jika ada array path ?>
                                <div class="file-info">📁 Sudah diupload:
                                    <div class="preview-container">
                                    <?php foreach ((isset($data_istri['n1_n5_istri']) ? $data_istri['n1_n5_istri'] : []) as $path): ?> <!-- Melakukan iterasi untuk setiap file N1/N5. -->
                                        <div class="preview-item">
                                            <small><?= htmlspecialchars(basename($path)) ?></small><br> <!-- Menampilkan nama file. -->
                                            <?php if (pathinfo($path, PATHINFO_EXTENSION) === 'pdf'): ?> <!-- Jika file adalah PDF. -->
                                                <div class="mt-2">
                                                    <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF terdeteksi.<br>
                                                    <a class="btn btn-sm btn-outline-primary mt-1" href="<?= htmlspecialchars($path) ?>" target="_blank">Lihat PDF</a> <!-- Tombol melihat PDF. -->
                                                </div>
                                            <?php else: ?> <!-- Jika file adalah gambar. -->
                                                <img src="<?= htmlspecialchars($path) ?>" class="preview" alt="Preview"> <!-- Pratinjau gambar. -->
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="n1_n5_istri[]" class="form-control mt-2" multiple onchange="handleMultipleFilesPreview(this)" <?= $is_form_editable ? '' : 'disabled' ?>> <!-- Input file multiple. onchange diubah. -->
                            <div id="preview_n1_n5_istri" class="mt-2 preview-container"></div> <!-- Placeholder untuk pratinjau file baru. -->
                            <div id="alert_n1_n5_istri" class="mt-2"></div> <!-- Placeholder untuk pesan peringatan. -->
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="wali_saksi.php" class="btn btn-next px-4">
                    <i class="bi bi-arrow-left-circle-fill me-2"></i> Sebelumnya <!-- Tombol navigasi "Sebelumnya". -->
                </a>
                <?php if ($is_form_editable): // Tampilkan tombol simpan/update HANYA jika form TIDAK terkunci ?>
                    <button type="submit" class="btn btn-next px-4">
                        <?php if (empty($existing_data)): ?> <!-- Jika belum ada data dokumen. -->
                            Selanjutnya <i class="bi bi-arrow-right-circle-fill ms-2"></i> <!-- Teks "Selanjutnya". -->
                        <?php else: ?> <!-- Jika sudah ada data dokumen. -->
                            Update Dokumen <i class="bi bi-arrow-right-circle-fill ms-2"></i> <!-- Teks "Update Dokumen". -->
                        <?php endif; ?>
                    </button>
                <?php else: // Jika form terkunci, tampilkan tombol untuk lanjut saja (tanpa simpan/update) ?>
                    <a href="cek_dokumen.php" class="btn btn-next px-4">
                        Lanjut ke Cek Dokumen <i class="bi bi-arrow-right-circle-fill ms-2"></i> <!-- Tombol untuk lanjut ke halaman cek dokumen. -->
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> <!-- Mengimpor Bootstrap JavaScript bundle. -->
<script>
// Fungsi untuk menampilkan pratinjau file tunggal (gambar atau PDF)
function handleFilePreview(input) {
    // Jika input dinonaktifkan oleh PHP (karena form terkunci), jangan jalankan
    if (input.disabled) {
        return;
    }

    let file = input.files[0];
    let previewElement = document.getElementById('preview_' + input.name);
    let alertBox = document.getElementById('alert_' + input.name);

    previewElement.innerHTML = "";
    alertBox.innerHTML = "";

    if (!file) {
        return;
    }

    if (file.type.startsWith("image/")) {
        const img = document.createElement("img");
        img.classList.add("preview");
        img.src = URL.createObjectURL(file);
        previewElement.appendChild(img);
    } else if (file.type === "application/pdf") {
        previewElement.innerHTML = `<div class="mt-2 text-center"><i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i><br>PDF terdeteksi.<br>
            <a class="btn btn-sm btn-outline-primary mt-1" href="${URL.createObjectURL(file)}" target="_blank">Lihat PDF</a></div>`;
    } else {
        alertBox.innerHTML = `<div class="alert alert-danger" role="alert">❌ Format file tidak didukung. Unggah gambar (JPG/PNG) atau PDF.</div>`;
    }
}

// Fungsi untuk menampilkan pratinjau multiple file (untuk N1/N5)
function handleMultipleFilesPreview(input) {
    // Jika input dinonaktifkan oleh PHP (karena form terkunci), jangan jalankan
    if (input.disabled) {
        return;
    }

    let previewContainer = document.getElementById('preview_' + input.name.replace('[]', ''));
    let alertBox = document.getElementById('alert_' + input.name.replace('[]', ''));

    previewContainer.innerHTML = "";
    alertBox.innerHTML = "";

    const files = input.files;
    if (files.length === 0) {
        return;
    }

    if (files.length > 2) {
        alertBox.innerHTML = `<div class="alert alert-danger" role="alert">❌ Hanya bisa mengunggah maksimal 2 file untuk Formulir N1 & N5.</div>`;
        input.value = '';
        return;
    }

    Array.from(files).forEach((file) => {
        const previewItem = document.createElement("div");
        previewItem.classList.add("preview-item");
        previewContainer.appendChild(previewItem);

        previewItem.innerHTML += `<small>${file.name}</small>`;

        if (file.type.startsWith("image/")) {
            const img = document.createElement("img");
            img.classList.add("preview");
            img.src = URL.createObjectURL(file);
            previewItem.prepend(img);
        } else if (file.type === "application/pdf") {
            previewItem.innerHTML += `<div class="mt-2"><i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i><br>PDF terdeteksi.<br>
            <a class="btn btn-sm btn-outline-primary mt-1" href="${URL.createObjectURL(file)}" target="_blank">Lihat PDF</a></div>`;
        } else {
            alertBox.innerHTML = `<div class="alert alert-danger" role="alert">❌ Format file ${file.name} tidak didukung.</div>`;
        }
    });
}


document.addEventListener("DOMContentLoaded", () => {
    // Ambil nilai dari PHP untuk menentukan apakah form bisa diedit
    const isFormEditable = <?= json_encode($is_form_editable) ?>;
    const activeTab = "<?= $active_tab ?>";

    // Fungsi untuk menonaktifkan semua input file dan elemen lain yang bisa diubah
    const setFormElementsDisabled = (disable) => {
        const form = document.querySelector('.form-container form');
        if (!form) return;

        form.querySelectorAll('input[type="file"], button[type="submit"]').forEach(el => {
            el.disabled = disable;
        });
    };

    // --- Main Logic on DOMContentLoaded ---

    // Terapkan status editability form secara global
    setFormElementsDisabled(!isFormEditable);

    // Menjaga tab aktif setelah POST (jika ada error)
    const triggerTab = document.querySelector(`#tabForm button[data-bs-target="#${activeTab}"]`);
    if (triggerTab) {
        new bootstrap.Tab(triggerTab).show();
    }

    // Dynamic visibility for conditional fields based on marital status
    const statusSuami = '<?= addslashes($status_suami) ?>';
    const statusIstri = '<?= addslashes($status_istri) ?>';

    const aktaCeraiSuamiContainer = document.getElementById('akta_cerai_suami_container');
    const aktaKematianSuamiContainer = document.getElementById('akta_kematian_suami_container');
    const aktaCeraiIstriContainer = document.getElementById('akta_cerai_istri_container');
    const aktaKematianIstriContainer = document.getElementById('akta_kematian_istri_container');

    const toggleConditionalField = (container, show) => {
        if (container) {
            container.style.display = show ? 'block' : 'none';
            const input = container.querySelector('input[type="file"]');
            if (input) {
                // Manage 'required' attribute based on visibility
                if (show) {
                    input.setAttribute('required', 'required');
                } else {
                    input.removeAttribute('required');
                }
                // The 'disabled' attribute is managed by setFormElementsDisabled based on isFormEditable
                // So no need to explicitly enable/disable here based on 'show'
            }
        }
    };

    // Apply initial visibility based on fetched marital status
    toggleConditionalField(aktaCeraiSuamiContainer, statusSuami === 'Cerai Hidup');
    toggleConditionalField(aktaKematianSuamiContainer, statusSuami === 'Cerai Mati');
    toggleConditionalField(aktaCeraiIstriContainer, statusIstri === 'Cerai Hidup');
    toggleConditionalField(aktaKematianIstriContainer, statusIstri === 'Cerai Mati');
});
</script>

</body>
</html>
