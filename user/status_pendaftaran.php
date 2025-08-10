<?php
session_start();
include('../inc/koneksi.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$email = '';
$role = '';

$stmt = $koneksi->prepare("SELECT email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($email, $role);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Status Pendaftaran</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
    .sidebar { width: 240px; height: 100vh; background: #14532d; color: #fff; position: fixed; padding: 20px 0; }
    .sidebar h6 { color: #d1fae5; }
    .sidebar a { display: block; padding: 12px 20px; color: #d1fae5; text-decoration: none; font-weight: 500; }
    .sidebar a:hover, .sidebar a.active { background-color: #1e3a2f; color: #fff; }
    .main-content { margin-left: 240px; padding: 30px; }
    .header { display: flex; justify-content: space-between; align-items: center;
              margin-bottom: 30px; background: #fff; padding: 15px 25px;
              border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
    table th, table td { vertical-align: middle; }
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
    <h4 class="mb-0">Status Pendaftaran Anda</h4>
    <div><i class="bi bi-person-circle fs-5 text-secondary"></i> <?= htmlspecialchars($email) ?></div>
  </div>

  <div class="card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead class="table-success">
            <tr class="text-center">
              <th>No</th>
              <th>Email</th>
              <th>Nama Pasangan</th>
              <th>Tanggal Akad</th>
              <th>Jam</th>
              <th>Tempat</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
<?php
$no = 1;
$stmt = $koneksi->prepare("
    SELECT u.email, cs.nama_suami, ci.nama_istri,
           IFNULL(j.tanggal_akad, '-') AS tanggal_akad,
           IFNULL(j.jam_akad, '-') AS jam_akad,
           IFNULL(j.tempat_nikah, '-') AS tempat_nikah,
           IFNULL(j.status, 'Proses') AS status
    FROM users u
    LEFT JOIN calon_suami cs ON cs.user_id = u.id
    LEFT JOIN calon_istri ci ON ci.user_id = u.id
    LEFT JOIN jadwal_nikah j ON j.user_id = u.id
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0):
  while ($data = $result->fetch_assoc()):
?>
            <tr class="text-center">
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($data['email']) ?></td>
              <td><?= htmlspecialchars($data['nama_suami'] . " & " . $data['nama_istri']) ?></td>
              <td><?= htmlspecialchars($data['tanggal_akad']) ?></td>
              <td><?= htmlspecialchars($data['jam_akad']) ?></td>
              <td><?= htmlspecialchars($data['tempat_nikah']) ?></td>
              <td><?= htmlspecialchars($data['status']) ?></td>
            </tr>
<?php
  endwhile;
else:
?>
            <tr><td colspan="7" class="text-center text-muted">Belum ada data pendaftaran.</td></tr>
<?php
endif;
$stmt->close();
?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
