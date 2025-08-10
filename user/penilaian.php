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
$toast_message = '';
$toast_type = 'success';

// Ambil data user
$stmt = $koneksi->prepare("SELECT email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($email, $role);
$stmt->fetch();
$stmt->close();

// Jika user submit penilaian
if (isset($_POST['beri_penilaian'])) {
    $emoji = $_POST['emoji_rating'] ?? '';
    $isi_penilaian = trim($_POST['isi_penilaian']);

    $final_text = $emoji . ' ' . $isi_penilaian;

    if (!empty($isi_penilaian) || !empty($emoji)) {
        $stmt = $koneksi->prepare("INSERT INTO penilaian (user_id, email, isi_penilaian) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("iss", $user_id, $email, $final_text);
            $stmt->execute();
            $stmt->close();
            $toast_message = "Terima kasih atas saran & penilaian Anda!";
        } else {
            $toast_message = "Gagal menyimpan penilaian: " . $koneksi->error;
            $toast_type = "error";
        }
    } else {
        $toast_message = "Form penilaian kosong, tidak disimpan.";
        $toast_type = "error";
    }
}

// Ambil riwayat penilaian user sendiri
$riwayat_penilaian = [];
$stmt = $koneksi->prepare("SELECT isi_penilaian, created_at FROM penilaian WHERE user_id = ? ORDER BY created_at DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $riwayat_penilaian[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Penilaian & Saran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
        .sidebar {
            width: 240px; height: 100vh; background: #14532d; color: #fff; position: fixed; padding: 20px 0;
        }
        .sidebar h6 { color: #d1fae5; }
        .sidebar a {
            display: block; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-weight: 500;
        }
        .sidebar a:hover, .sidebar a.active { background-color: #1e3a2f; color: #fff; }
        .main-content { margin-left: 240px; padding: 30px; }
        .header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; background: #fff; padding: 15px 25px;
            border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }
        .fade-in { animation: fadeIn 1s ease-in-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px);}
            to { opacity: 1; transform: translateY(0);}
        }
        .emoji-option { font-size: 2rem; cursor: pointer; margin-right: 8px; transition: transform 0.2s; }
        .emoji-option:hover { transform: scale(1.2); }
        .emoji-option.selected { transform: scale(1.4); }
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
        <h4 class="mb-0">Saran & Penilaian</h4>
        <div><i class="bi bi-person-circle fs-5 text-secondary"></i> <?= htmlspecialchars($email) ?></div>
    </div>

    <div class="card mb-4 fade-in">
        <div class="card-body">
            <form method="POST" id="penilaianForm">
                <div class="mb-3">
                    <label class="form-label">Bagaimana perasaan Anda dengan layanan kami?</label><br>
                    <div id="emojiContainer">
                        <span class="emoji-option" data-emoji="😍">😍</span>
                        <span class="emoji-option" data-emoji="👍">👍</span>
                        <span class="emoji-option" data-emoji="🙂">🙂</span>
                        <span class="emoji-option" data-emoji="😐">😐</span>
                        <span class="emoji-option" data-emoji="😞">😞</span>
                    </div>
                    <input type="hidden" name="emoji_rating" id="emoji_rating">
                </div>
                <div class="mb-3">
                    <label for="isi_penilaian" class="form-label">Tulis saran atau penilaian Anda (opsional)</label>
                    <textarea name="isi_penilaian" id="isi_penilaian" rows="3" class="form-control" placeholder="Contoh: Layanan online ini sangat membantu..."></textarea>
                </div>
                <button type="submit" name="beri_penilaian" class="btn btn-success">Kirim Penilaian</button>
            </form>
        </div>
    </div>

    <div class="card fade-in">
        <div class="card-header bg-success text-white">
            Riwayat Saran & Penilaian Anda
        </div>
        <div class="card-body">
            <?php if (!empty($riwayat_penilaian)): ?>
                <?php foreach ($riwayat_penilaian as $r): ?>
                    <div class="mb-3 p-3 border rounded shadow-sm" style="background:#ffffff;">
                        <div class="text-muted small"><?= date("d M Y H:i", strtotime($r['created_at'])) ?></div>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($r['isi_penilaian'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted mb-0">Anda belum pernah memberikan penilaian.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Emoji selector
    document.querySelectorAll('.emoji-option').forEach(el => {
        el.addEventListener('click', () => {
            document.querySelectorAll('.emoji-option').forEach(e => e.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById('emoji_rating').value = el.getAttribute('data-emoji');
        });
    });

    // SweetAlert2 toast
    <?php if (!empty($toast_message)): ?>
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: '<?= $toast_type ?>',
        title: '<?= $toast_message ?>',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true
    });
    <?php endif; ?>
</script>
</body>
</html>
