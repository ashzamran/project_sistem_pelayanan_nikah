<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


include('../inc/koneksi.php'); // Sesuaikan path koneksi database Anda

if (isset($_GET['id'])) {
    $document_id = $_GET['id'];

    // Path ke direktori uploads relatif dari file hapus_dokumen.php
    $uploads_dir = '../uploads/';

    // 1. Ambil nama file dari database sebelum dihapus
    $stmt_select = $koneksi->prepare("SELECT * FROM dokumen_nikah WHERE id = ?");
    if ($stmt_select) {
        $stmt_select->bind_param("i", $document_id);
        $stmt_select->execute();
        $result_select = $stmt_select->get_result();
        $doc_to_delete = $result_select->fetch_assoc();
        $stmt_select->close();

        if ($doc_to_delete) {
            // Mulai transaksi
            $koneksi->begin_transaction();

            try {
                // 2. Hapus entri dari database
                $stmt_delete = $koneksi->prepare("DELETE FROM dokumen_nikah WHERE id = ?");
                if ($stmt_delete) {
                    $stmt_delete->bind_param("i", $document_id);
                    if ($stmt_delete->execute()) {
                        // 3. Hapus file fisik dari server
                        // Loop melalui semua field dokumen untuk menghapus file terkait
                        // Daftar semua field dokumen (harus sama dengan yang di dokumen_nikah.php)
                        $fields_to_delete = [
                            'kk_suami', 'ktp_suami', 'foto_suami',
                            'ktp_ayah_suami', 'ktp_ibu_suami',
                            'ktp_saksi_suami', 'ijazah_suami',
                            'akta_suami', 'akta_cerai_suami',
                            'akta_kematian_suami',
                            'kk_istri', 'ktp_istri', 'foto_istri',
                            'ktp_ayah_istri', 'ktp_ibu_istri',
                            'ktp_saksi_istri', 'ktp_wali_istri',
                            'ijazah_istri', 'akta_istri',
                            'akta_cerai_istri', 'akta_kematian_istri'
                        ];

                        foreach ($fields_to_delete as $field) {
                            if (!empty($doc_to_delete[$field])) {
                                $file_path = $uploads_dir . basename($doc_to_delete[$field]);
                                if (file_exists($file_path)) {
                                    if (!unlink($file_path)) {
                                        throw new Exception("Gagal menghapus file fisik: " . $file_path);
                                    }
                                }
                            }
                        }

                        // Commit transaksi jika semua berhasil
                        $koneksi->commit();
                        $_SESSION['success_message'] = "Dokumen dan file terkait berhasil dihapus.";
                    } else {
                        throw new Exception("Gagal menghapus data dokumen dari database: " . $stmt_delete->error);
                    }
                    $stmt_delete->close();
                } else {
                    throw new Exception("Error mempersiapkan statement delete: " . $koneksi->error);
                }
            } catch (Exception $e) {
                // Rollback transaksi jika ada error
                $koneksi->rollback();
                $_SESSION['error_message'] = "Gagal menghapus dokumen: " . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = "Dokumen tidak ditemukan.";
        }
    } else {
        $_SESSION['error_message'] = "Error mempersiapkan statement select: " . $koneksi->error;
    }
} else {
    $_SESSION['error_message'] = "ID Dokumen tidak diberikan.";
}

$koneksi->close();

// Redirect kembali ke halaman dokumen_nikah.php
header("Location: dokumen_nikah.php");
exit;
?>