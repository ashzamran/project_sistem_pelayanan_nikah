<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
$koneksi->set_charset("utf8mb4");

$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';
if (!$type || !$id) die("Parameter tidak lengkap.");

// Ambil data sesuai type
if ($type == 'ortu') {
    // ✅ PERBAIKAN KRUSIAL DI SINI: Alias kolom-kolom orang tua istri
    $sql = "
        SELECT
            cs.*,
            ci.ayah_meninggal AS ayah_meninggal_istri,
            ci.nama_ayah AS nama_ayah_istri,
            ci.nik_ayah AS nik_ayah_istri,
            ci.tempat_lahir_ayah AS tempat_lahir_ayah_istri,
            ci.tgl_lahir_ayah AS tgl_lahir_ayah_istri,
            ci.warga_ayah AS warga_ayah_istri,
            ci.negara_ayah AS negara_ayah_istri,
            ci.paspor_ayah AS paspor_ayah_istri,
            ci.agama_ayah AS agama_ayah_istri,
            ci.pekerjaan_ayah AS pekerjaan_ayah_istri,
            ci.alamat_ayah AS alamat_ayah_istri,
            ci.ibu_meninggal AS ibu_meninggal_istri,
            ci.nama_ibu AS nama_ibu_istri,
            ci.nik_ibu AS nik_ibu_istri,
            ci.tempat_lahir_ibu AS tempat_lahir_ibu_istri,
            ci.tgl_lahir_ibu AS tgl_lahir_ibu_istri,
            ci.warga_ibu AS warga_ibu_istri,
            ci.negara_ibu AS negara_ibu_istri,
            ci.paspor_ibu AS paspor_ibu_istri,
            ci.agama_ibu AS agama_ibu_istri,
            ci.pekerjaan_ibu AS pekerjaan_ibu_istri,
            ci.alamat_ibu AS alamat_ibu_istri
        FROM calon_suami cs
        JOIN calon_istri ci ON cs.user_id = ci.user_id
        WHERE cs.user_id='$id'
    ";
    $data = $koneksi->query($sql)->fetch_assoc();
    if (!$data) {
        die("Data orang tua tidak ditemukan.");
    }
} elseif ($type == 'wali' || $type == 'saksi') {
    // Untuk wali dan saksi, query sudah benar jika nama kolomnya memang unik di tabel wali_saksi
    $sql = "SELECT * FROM wali_saksi WHERE id='$id'";
    $data = $koneksi->query($sql)->fetch_assoc();
    if (!$data) {
        die("Data wali/saksi tidak ditemukan.");
    }
} else {
    die("Type tidak valid.");
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($type == 'ortu') {
        // Menggunakan prepared statement untuk keamanan yang lebih baik
        // Mengumpulkan field yang akan diupdate untuk suami dan istri
        $updateFieldsSuami = [];
        $paramsSuami = [];
        $typesSuami = "";

        $updateFieldsIstri = [];
        $paramsIstri = [];
        $typesIstri = "";

        // Contoh: Ambil semua field yang berhubungan dengan orang tua dari POST
        // dan tentukan apakah itu untuk suami atau istri.
        // Asumsi nama input: nama_ayah_suami, nama_ayah_istri, dll.
        foreach ($_POST as $key => $value) {
            $value = $koneksi->real_escape_string($value); // Escape input

            if (strpos($key, '_suami') !== false) {
                $field = str_replace('_suami', '', $key); // nama_ayah_suami -> nama_ayah
                $updateFieldsSuami[] = "`$field` = ?";
                $paramsSuami[] = ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') ? ($value == 'Ya' ? 1 : 0) : $value;
                $typesSuami .= ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') ? "i" : "s";
            } elseif (strpos($key, '_istri') !== false) {
                $field = str_replace('_istri', '', $key); // nama_ayah_istri -> nama_ayah
                $updateFieldsIstri[] = "`$field` = ?";
                $paramsIstri[] = ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') ? ($value == 'Ya' ? 1 : 0) : $value;
                $typesIstri .= ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') ? "i" : "s";
            }
        }

        if (!empty($updateFieldsSuami)) {
            $querySuami = "UPDATE calon_suami SET " . implode(", ", $updateFieldsSuami) . " WHERE user_id = ?";
            $stmtSuami = $koneksi->prepare($querySuami);
            if ($stmtSuami === false) {
                error_log("Error preparing suami update: " . $koneksi->error);
                echo "<script>alert('Terjadi kesalahan saat menyiapkan update data suami.');</script>";
            } else {
                $paramsSuami[] = $id; // user_id dari GET, bukan $data['user_id']
                $typesSuami .= "i";
                // Menggunakan call_user_func_array untuk bind_param
                call_user_func_array([$stmtSuami, 'bind_param'], array_merge([$typesSuami], refValues($paramsSuami)));
                if (!$stmtSuami->execute()) {
                    error_log("Error executing suami update: " . $stmtSuami->error);
                    echo "<script>alert('Terjadi kesalahan saat memperbarui data suami: " . addslashes($stmtSuami->error) . "');</script>";
                }
                $stmtSuami->close();
            }
        }

        if (!empty($updateFieldsIstri)) {
            $queryIstri = "UPDATE calon_istri SET " . implode(", ", $updateFieldsIstri) . " WHERE user_id = ?";
            $stmtIstri = $koneksi->prepare($queryIstri);
            if ($stmtIstri === false) {
                error_log("Error preparing istri update: " . $koneksi->error);
                echo "<script>alert('Terjadi kesalahan saat menyiapkan update data istri.');</script>";
            } else {
                $paramsIstri[] = $id; // user_id dari GET, bukan $data['user_id']
                $typesIstri .= "i";
                // Menggunakan call_user_func_array untuk bind_param
                call_user_func_array([$stmtIstri, 'bind_param'], array_merge([$typesIstri], refValues($paramsIstri)));
                if (!$stmtIstri->execute()) {
                    error_log("Error executing istri update: " . $stmtIstri->error);
                    echo "<script>alert('Terjadi kesalahan saat memperbarui data istri: " . addslashes($stmtIstri->error) . "');</script>";
                }
                $stmtIstri->close();
            }
        }
        echo "<script>alert('Data orang tua berhasil diperbarui!');location.href='tua_wali_saksi.php';</script>";

    } elseif ($type == 'wali' || $type == 'saksi') {
        $updateFields = [];
        $params = [];
        $types = "";
        
        $allowedFields = [];
        if ($type == 'wali') {
            $allowedFields = ['nama_wali','ayah_wali','nik_wali','umur_wali','tempat_wali','tanggal_wali','warga_wali','negara_wali','paspor_wali','hp_wali','agama_wali','pekerjaan_wali','hubungan_wali','status_wali','alasan_wali','alamat_wali'];
        } elseif ($type == 'saksi') {
            $allowedFields = [
                'nama_saksi_suami','nik_saksi_suami','tempat_saksi_suami','tanggal_saksi_suami','agama_saksi_suami','pekerjaan_saksi_suami','kewarganegaraan_saksi_suami','alamat_saksi_suami',
                'nama_saksi_istri','nik_saksi_istri','tempat_saksi_istri','tanggal_saksi_istri','agama_saksi_istri','pekerjaan_saksi_istri','kewarganegaraan_saksi_istri','alamat_saksi_istri'
            ];
        }

        foreach ($_POST as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $updateFields[] = "`$key` = ?";
                $params[] = $value;
                $types .= "s"; // Asumsi semua string, sesuaikan jika ada tipe lain
            }
        }
        
        $update = "UPDATE wali_saksi SET " . implode(", ", $updateFields) . " WHERE id = ?";
        $stmt = $koneksi->prepare($update);
        if ($stmt === false) {
            error_log("Error preparing " . $type . " update: " . $koneksi->error);
            echo "<script>alert('Terjadi kesalahan saat menyiapkan update data " . $type . ".');</script>";
        } else {
            $params[] = $id;
            $types .= "i";
            call_user_func_array([$stmt, 'bind_param'], array_merge([$types], refValues($params)));
            if (!$stmt->execute()) {
                error_log("Error executing " . $type . " update: " . $stmt->error);
                echo "<script>alert('Terjadi kesalahan saat memperbarui data " . $type . ": " . addslashes($stmt->error) . "');</script>";
            }
            $stmt->close();
        }
        echo "<script>alert('Data " . $type . " berhasil diperbarui!');location.href='tua_wali_saksi.php';</script>";
    }
}

// Fungsi helper untuk bind_param dengan referensi
function refValues($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) //PHP 5.3+
    {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Data Lengkap</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --main-green: #14532d; /* Hijau tua */
            --light-green: #1e3a2f; /* Hijau agak muda, untuk hover/active */
            --very-light-green: #e9f5e9; /* Hijau sangat muda, hampir putih */
            --text-color-light: #f8f9fa; /* Warna teks terang */
            --text-color-dark: #333; /* Warna teks gelap */
            --border-color: #ced4da; /* Warna border default */
            --section-bg: #ffffff; /* Latar belakang section */
            --gradient-start: #28a745; /* Green for gradient */
            --gradient-end: #218838; /* Darker green for gradient */
        }

        /* Mode gelap */
        [data-bs-theme="dark"] {
            --main-green: #0a2d1d;
            --light-green: #10422c;
            --very-light-green: #2c3e2e;
            --text-color-light: #e9ecef;
            --text-color-dark: #dee2e6;
            --border-color: #495057;
            background-color: #343a40 !important;
            color: var(--text-color-dark) !important;
            --section-bg: #495057;
            --gradient-start: #1e7e34;
            --gradient-end: #17692a;
        }

        body {
            background: var(--very-light-green); /* Latar belakang hijau sangat muda */
            min-height: 100vh;
            padding-top: 50px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .form-card {
            background: var(--section-bg);
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            padding: 40px;
            max-width: 1200px;
            margin: auto;
            animation: fadeIn 0.8s ease-in-out;
            border: 1px solid var(--border-color);
        }
        h2 {
            background: linear-gradient(45deg, var(--gradient-start), var(--gradient-end));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--main-green);
        }
        h3.section-title { /* Added for Saksi sections */
            color: var(--text-color-dark);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--main-green);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
        }
        h3.section-title i {
            margin-right: 10px;
            color: var(--main-green);
        }
        label {
            font-weight: 600;
            color: var(--text-color-dark);
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }
        label i {
            margin-right: 8px;
            color: var(--main-green);
        }
        .form-control {
            border-radius: 10px;
            transition: all 0.3s;
            background-color: var(--bs-body-bg);
            color: var(--text-color-dark);
            border: 1px solid var(--border-color);
        }
        .form-control:focus {
            box-shadow: 0 0 8px rgba(9, 138, 67, 0.4);
            border-color: var(--main-green); /* Adjust focus border to green */
        }
        .btn-success { /* Changed from .btn-success to target specifically */
            background-color: var(--main-green);
            color: var(--text-color-light);
            border: none;
            border-radius: 25px;
            padding: 8px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-success:hover {
            background-color: var(--light-green);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-secondary {
            background-color: #6c757d;
            color: #fff;
            border: none;
            border-radius: 25px;
            padding: 8px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box_shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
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
            z-index: 1000; /* Ensure it's above other content */
        }
        .theme-toggle:hover {
            background-color: var(--main-green);
            color: var(--text-color-light);
            border-color: var(--main-green);
        }
    </style>
</head>
<body>

<div class="form-card">
    <button class="btn theme-toggle" onclick="toggleTheme()">
        <i class="fa fa-moon me-1"></i> Mode Gelap
    </button>
    <h2>Edit Data Lengkap (<?= htmlspecialchars(ucfirst($type)) ?>)</h2>

    <?php if ($type == 'ortu'): ?>
    <form method="post" class="row g-4">
        <p class="text-muted text-center mb-4">Edit data orang tua untuk suami dan istri.</p>
        <div class="col-md-6 border-end pe-md-4">
            <h3 class="section-title"><i class="fas fa-male"></i> Data Orang Tua Suami</h3>
            <?php
            $ortu_suami_fields = [
                'ayah_meninggal', 'nama_ayah', 'nik_ayah', 'tempat_lahir_ayah', 'tgl_lahir_ayah',
                'warga_ayah', 'negara_ayah', 'paspor_ayah', 'agama_ayah', 'pekerjaan_ayah', 'alamat_ayah',
                'ibu_meninggal', 'nama_ibu', 'nik_ibu', 'tempat_lahir_ibu', 'tgl_lahir_ibu',
                'warga_ibu', 'negara_ibu', 'paspor_ibu', 'agama_ibu', 'pekerjaan_ibu', 'alamat_ibu'
            ];
            foreach ($ortu_suami_fields as $field) {
                $label = ucwords(str_replace('_',' ',$field));
                $icon = '';
                if (strpos($field, 'nama') !== false) $icon = 'fas fa-user';
                else if (strpos($field, 'nik') !== false) $icon = 'fas fa-id-card';
                else if (strpos($field, 'tempat_lahir') !== false) $icon = 'fas fa-map-marker-alt';
                else if (strpos($field, 'tgl_lahir') !== false) $icon = 'fas fa-calendar-alt';
                else if (strpos($field, 'warga') !== false) $icon = 'fas fa-globe';
                else if (strpos($field, 'negara') !== false) $icon = 'fas fa-flag';
                else if (strpos($field, 'paspor') !== false) $icon = 'fas fa-passport';
                else if (strpos($field, 'agama') !== false) $icon = 'fas fa-mosque';
                else if (strpos($field, 'pekerjaan') !== false) $icon = 'fas fa-briefcase';
                else if (strpos($field, 'alamat') !== false) $icon = 'fas fa-address-book';
                else if (strpos($field, 'meninggal') !== false) $icon = 'fas fa-skull-crossbones';

                if ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') {
                    // Cek nilai boolean (0 atau 1) dari database
                    $selectedValue = ($data[$field] == 1) ? 'Ya' : 'Tidak';
                    echo "<div class='mb-3'><label for='{$field}_suami'><i class='{$icon}'></i> {$label}:</label>";
                    echo "<select name='{$field}_suami' id='{$field}_suami' class='form-select'>";
                    echo "<option value='Tidak' " . ($selectedValue == 'Tidak' ? 'selected' : '') . ">Tidak</option>";
                    echo "<option value='Ya' " . ($selectedValue == 'Ya' ? 'selected' : '') . ">Ya</option>";
                    echo "</select></div>";
                } else if (strpos($field, 'tgl_lahir') !== false) {
                    echo "<div class='mb-3'><label for='{$field}_suami'><i class='{$icon}'></i> {$label}:</label><input type='date' name='{$field}_suami' id='{$field}_suami' class='form-control' value='".htmlspecialchars($data[$field])."'></div>";
                } else if (strpos($field, 'alamat') !== false) {
                    echo "<div class='mb-3'><label for='{$field}_suami'><i class='{$icon}'></i> {$label}:</label><textarea name='{$field}_suami' id='{$field}_suami' class='form-control'>".htmlspecialchars($data[$field])."</textarea></div>";
                } else {
                    echo "<div class='mb-3'><label for='{$field}_suami'><i class='{$icon}'></i> {$label}:</label><input type='text' name='{$field}_suami' id='{$field}_suami' class='form-control' value='".htmlspecialchars($data[$field])."'></div>";
                }
            }
            ?>
        </div>
        <div class="col-md-6 ps-md-4">
            <h3 class="section-title"><i class="fas fa-female"></i> Data Orang Tua Istri</h3>
            <?php
            // ✅ Mengakses field dengan alias _istri yang sudah dibuat di query SELECT
            $ortu_istri_fields = [
                'ayah_meninggal', 'nama_ayah', 'nik_ayah', 'tempat_lahir_ayah', 'tgl_lahir_ayah',
                'warga_ayah', 'negara_ayah', 'paspor_ayah', 'agama_ayah', 'pekerjaan_ayah', 'alamat_ayah',
                'ibu_meninggal', 'nama_ibu', 'nik_ibu', 'tempat_lahir_ibu', 'tgl_lahir_ibu',
                'warga_ibu', 'negara_ibu', 'paspor_ibu', 'agama_ibu', 'pekerjaan_ibu', 'alamat_ibu'
            ];
            foreach ($ortu_istri_fields as $field) {
                $label = ucwords(str_replace('_',' ',$field));
                $icon = '';
                if (strpos($field, 'nama') !== false) $icon = 'fas fa-user';
                else if (strpos($field, 'nik') !== false) $icon = 'fas fa-id-card';
                else if (strpos($field, 'tempat_lahir') !== false) $icon = 'fas fa-map-marker-alt';
                else if (strpos($field, 'tgl_lahir') !== false) $icon = 'fas fa-calendar-alt';
                else if (strpos($field, 'warga') !== false) $icon = 'fas fa-globe';
                else if (strpos($field, 'negara') !== false) $icon = 'fas fa-flag';
                else if (strpos($field, 'paspor') !== false) $icon = 'fas fa-passport';
                else if (strpos($field, 'agama') !== false) $icon = 'fas fa-mosque';
                else if (strpos($field, 'pekerjaan') !== false) $icon = 'fas fa-briefcase';
                else if (strpos($field, 'alamat') !== false) $icon = 'fas fa-address-book';
                else if (strpos($field, 'meninggal') !== false) $icon = 'fas fa-skull-crossbones';

                // Gunakan alias yang benar dari query SELECT
                $aliased_field = $field . '_istri';
                $current_value = $data[$aliased_field] ?? '';

                if ($field === 'ayah_meninggal' || $field === 'ibu_meninggal') {
                     // Cek nilai boolean (0 atau 1) dari database
                    $selectedValue = ($current_value == 1) ? 'Ya' : 'Tidak';
                    echo "<div class='mb-3'><label for='{$aliased_field}'><i class='{$icon}'></i> {$label}:</label>";
                    echo "<select name='{$aliased_field}' id='{$aliased_field}' class='form-select'>";
                    echo "<option value='Tidak' " . ($selectedValue == 'Tidak' ? 'selected' : '') . ">Tidak</option>";
                    echo "<option value='Ya' " . ($selectedValue == 'Ya' ? 'selected' : '') . ">Ya</option>";
                    echo "</select></div>";
                } else if (strpos($field, 'tgl_lahir') !== false) {
                    echo "<div class='mb-3'><label for='{$aliased_field}'><i class='{$icon}'></i> {$label}:</label><input type='date' name='{$aliased_field}' id='{$aliased_field}' class='form-control' value='".htmlspecialchars($current_value)."'></div>";
                } else if (strpos($field, 'alamat') !== false) {
                    echo "<div class='mb-3'><label for='{$aliased_field}'><i class='{$icon}'></i> {$label}:</label><textarea name='{$aliased_field}' id='{$aliased_field}' class='form-control'>".htmlspecialchars($current_value)."</textarea></div>";
                } else {
                    echo "<div class='mb-3'><label for='{$aliased_field}'><i class='{$icon}'></i> {$label}:</label><input type='text' name='{$aliased_field}' id='{$aliased_field}' class='form-control' value='".htmlspecialchars($current_value)."'></div>";
                }
            }
            ?>
        </div>
        <div class="col-12 text-center mt-4">
            <button type="submit" class="btn btn-success">💾 Simpan Perubahan</button>
        </div>
    </form>

    <?php elseif ($type == 'wali'): ?>
    <form method="post" class="row g-4">
        <p class="text-muted text-center mb-4">Edit data wali.</p>
        <?php
        $fields = [
            'nama_wali' => 'fas fa-user',
            'ayah_wali' => 'fas fa-male',
            'nik_wali' => 'fas fa-id-card',
            'umur_wali' => 'fas fa-birthday-cake',
            'tempat_wali' => 'fas fa-map-marker-alt',
            'tanggal_wali' => 'fas fa-calendar-alt',
            'warga_wali' => 'fas fa-globe',
            'negara_wali' => 'fas fa-flag',
            'paspor_wali' => 'fas fa-passport',
            'hp_wali' => 'fas fa-phone',
            'agama_wali' => 'fas fa-mosque',
            'pekerjaan_wali' => 'fas fa-briefcase',
            'hubungan_wali' => 'fas fa-handshake',
            'status_wali' => 'fas fa-info-circle',
            'alasan_wali' => 'fas fa-question-circle',
            'alamat_wali' => 'fas fa-address-book'
        ];
        foreach ($fields as $field => $icon) {
            $label = ucwords(str_replace('_',' ',$field));
            $type_input = 'text';
            if (strpos($field, 'tanggal') !== false) $type_input = 'date';
            else if (strpos($field, 'umur') !== false) $type_input = 'number';
            else if (strpos($field, 'alamat') !== false || strpos($field, 'alasan') !== false) {
                echo "<div class='col-md-6 mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><textarea name='$field' id='$field' class='form-control'>".htmlspecialchars($data[$field] ?? '')."</textarea></div>";
            } else {
                echo "<div class='col-md-6 mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><input type='$type_input' name='$field' id='$field' class='form-control' value='".htmlspecialchars($data[$field] ?? '')."'></div>";
            }
        }
        ?>
        <div class="col-12 text-center mt-4">
            <button type="submit" class="btn btn-success">✅ Simpan Perubahan</button>
        </div>
    </form>

    <?php elseif ($type == 'saksi'): ?>
    <form method="post" class="row g-4">
        <p class="text-muted text-center mb-4">Edit data saksi untuk suami dan istri.</p>
        <div class="col-md-6 border-end pe-md-4">
            <h3 class="section-title"><i class="fas fa-male"></i> Saksi Suami</h3>
            <?php
            $saksi_suami_fields = [
                'nama_saksi_suami', 'nik_saksi_suami', 'tempat_saksi_suami', 'tanggal_saksi_suami',
                'agama_saksi_suami', 'pekerjaan_saksi_suami', 'kewarganegaraan_saksi_suami', 'alamat_saksi_suami'
            ];
            foreach ($saksi_suami_fields as $field) {
                $label = ucwords(str_replace(['saksi_suami', '_'], ['', ' '], $field));
                $icon = '';
                if (strpos($field, 'nama') !== false) $icon = 'fas fa-user';
                else if (strpos($field, 'nik') !== false) $icon = 'fas fa-id-card';
                else if (strpos($field, 'tempat') !== false) $icon = 'fas fa-map-marker-alt';
                else if (strpos($field, 'tanggal') !== false) $icon = 'fas fa-calendar-alt';
                else if (strpos($field, 'agama') !== false) $icon = 'fas fa-mosque';
                else if (strpos($field, 'pekerjaan') !== false) $icon = 'fas fa-briefcase';
                else if (strpos($field, 'kewarganegaraan') !== false) $icon = 'fas fa-globe';
                else if (strpos($field, 'alamat') !== false) $icon = 'fas fa-address-book';

                $type_input = 'text';
                if (strpos($field, 'tanggal') !== false) $type_input = 'date';
                else if (strpos($field, 'alamat') !== false) {
                    echo "<div class='mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><textarea name='$field' id='$field' class='form-control'>".htmlspecialchars($data[$field] ?? '')."</textarea></div>";
                } else {
                    echo "<div class='mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><input type='$type_input' name='$field' id='$field' class='form-control' value='".htmlspecialchars($data[$field] ?? '')."'></div>";
                }
            }
            ?>
        </div>
        <div class="col-md-6 ps-md-4">
            <h3 class="section-title"><i class="fas fa-female"></i> Saksi Istri</h3>
            <?php
            $saksi_istri_fields = [
                'nama_saksi_istri', 'nik_saksi_istri', 'tempat_saksi_istri', 'tanggal_saksi_istri',
                'agama_saksi_istri', 'pekerjaan_saksi_istri', 'kewarganegaraan_saksi_istri', 'alamat_saksi_istri'
            ];
            foreach ($saksi_istri_fields as $field) {
                $label = ucwords(str_replace(['saksi_istri', '_'], ['', ' '], $field));
                $icon = '';
                if (strpos($field, 'nama') !== false) $icon = 'fas fa-user';
                else if (strpos($field, 'nik') !== false) $icon = 'fas fa-id-card';
                else if (strpos($field, 'tempat') !== false) $icon = 'fas fa-map-marker-alt';
                else if (strpos($field, 'tanggal') !== false) $icon = 'fas fa-calendar-alt';
                else if (strpos($field, 'agama') !== false) $icon = 'fas fa-mosque';
                else if (strpos($field, 'pekerjaan') !== false) $icon = 'fas fa-briefcase';
                else if (strpos($field, 'kewarganegaraan') !== false) $icon = 'fas fa-globe';
                else if (strpos($field, 'alamat') !== false) $icon = 'fas fa-address-book';

                $type_input = 'text';
                if (strpos($field, 'tanggal') !== false) $type_input = 'date';
                else if (strpos($field, 'alamat') !== false) {
                    echo "<div class='mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><textarea name='$field' id='$field' class='form-control'>".htmlspecialchars($data[$field] ?? '')."</textarea></div>";
                } else {
                    echo "<div class='mb-3'><label for='$field'><i class='$icon'></i> {$label}:</label><input type='$type_input' name='$field' id='$field' class='form-control' value='".htmlspecialchars($data[$field] ?? '')."'></div>";
                }
            }
            ?>
        </div>
        <div class="col-12 text-center mt-4">
            <button type="submit" class="btn btn-success">✍️ Simpan Perubahan</button>
        </div>
    </form>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="tua_wali_saksi.php" class="btn btn-secondary">⬅ Kembali</a>
    </div>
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