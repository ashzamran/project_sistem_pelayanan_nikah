<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$data = [];
$result = $koneksi->query("
    SELECT
        jn.id,
        cs.nama_suami,
        ci.nama_istri,
        u.email,
        jn.tanggal_akad,
        jn.jam_akad,
        jn.tempat_nikah,
        jn.alamat,
        jn.mas_kawin, -- Menambahkan kolom mas_kawin dari jadwal_nikah
        jn.status
    FROM jadwal_nikah jn
    LEFT JOIN users u ON jn.user_id = u.id
    LEFT JOIN calon_suami cs ON cs.user_id = u.id
    LEFT JOIN calon_istri ci ON ci.user_id = u.id
    WHERE jn.status = 'disetujui'
    ORDER BY jn.tanggal_akad DESC
");


while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Jadwal & Lokasi Nikah - Admin KUA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>
        body { margin: 0; padding: 0; overflow-x: hidden; }
        .fixed-sidebar {
            position: fixed; top: 0; left: 0; width: 250px; height: 100vh;
            background-color: #14532d; color: white; z-index: 1000; overflow-y: auto;
        }
        .fixed-sidebar .nav-link { color: white; text-decoration: none; }
        .fixed-sidebar .nav-link:hover, .fixed-sidebar .nav-link.active { background-color: #1e3a2f; }
        main { margin-left: 220px; padding: 3rem; }
        .theme-toggle { position: absolute; top: 14px; right: 20px; }
    </style>
</head>
<body>
    <nav class="fixed-sidebar d-flex flex-column justify-content-between">
        <div>
            <div class="text-center pt-4 mb-3">
                <img src="../gambar/logokua.jpg" alt="Logo" class="img-fluid" style="width:80px; height:80px; object-fit:contain;">
                <h5 class="mt-2">ADMIN KUA</h5>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link px-4 py-2" href="dashboard_admin.php"><i class="fa fa-dashboard me-2"></i> Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-4 py-2 dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" aria-expanded="true">
                        <i class="fa fa-folder-open me-2"></i> Pendaftaran
                    </a>
                    <div class="collapse show" id="pendaftaranMenu">
                        <ul class="nav flex-column ms-4">
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="data_pasangan.php"><i class="fa fa-users me-2"></i> Data Pasangan</a></li>
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="tua_wali_saksi.php"><i class="fa fa-users me-2"></i> Data Orang Tua & Wali & saksi</a></li>
                            <li class="nav-item"><a class="nav-link px-3 py-2 my-1" href="dokumen_nikah.php"><i class="fa fa-file-alt me-2"></i> Dokumen Pasangan</a></li>
                            <li class="nav-item"><a class="nav-link active rounded px-3 py-2 my-1" href="jadwal&lokasi.php"><i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi</a></li>
                        </ul>
                    </div>
                </li>
                <li class="nav-item"><a class="nav-link px-4 py-2" href="kalender.php"><i class="fa fa-calendar me-2"></i> Kalender</a></li>
                <li class="nav-item"><a class="nav-link px-4 py-2" href="laporan.php"><i class="fa fa-file me-2"></i> Laporan / Arsip</a></li>
            </ul>
        </div>
        <div class="px-4 mb-3">
            <a class="nav-link fw-bold fs-5" href="logout_admin.php"><i class="fa fa-sign-out-alt me-2"></i> Logout</a>
        </div>
    </nav>

    <main class="position-relative">
        <button class="btn btn-outline-secondary theme-toggle" onclick="toggleTheme()">
            <i class="fa fa-moon me-1"></i> Mode Gelap
        </button>
        <h3 class="mb-4">Jadwal & Lokasi Pernikahan</h3>

        <div class="card">
            <div class="card-body table-responsive">
                <table id="jadwalTable" class="table table-bordered table-striped w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Suami</th>
                            <th>Nama Istri</th>
                            <th>Email</th>
                            <th>Mas Kawin</th> <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Lokasi</th>
                            <th>Alamat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no=1; foreach($data as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nama_suami'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_istri'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['mas_kawin'] ?? '-') ?></td> <td><?= htmlspecialchars($row['tanggal_akad'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(substr($row['jam_akad'] ?? '00:00',0,5)) ?></td>
                            <td><?= htmlspecialchars($row['tempat_nikah'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['alamat'] ?? '-') ?></td>
                            <td>
                                <?php
                                $jadwal_timestamp = strtotime(($row['tanggal_akad'] ?? '1970-01-01').' '.(substr($row['jam_akad'] ?? '00:00',0,5)));
                                echo ($jadwal_timestamp < time())
                                    ? '<span class="badge bg-success"><i class="fa fa-check"></i> Sudah Akad</span>'
                                    : '<span class="badge bg-danger"><i class="fa fa-hourglass-half"></i> Belum Akad</span>';
                                ?>
                            </td>
                            <td>
                                <a href="edit_jadwal.php?id=<?= htmlspecialchars($row['id'] ?? '') ?>" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
                                <a href="hapus_jadwal.php?id=<?= htmlspecialchars($row['id'] ?? '') ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus?')"><i class="fa fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script>
        $(function() {
            $('#jadwalTable').DataTable({
                scrollX: true,
                responsive: true,
                dom: '<"d-flex justify-content-between align-items-center mb-3"Bf>rt<"d-flex justify-content-between mt-2"lip>',
                buttons: [
                    { extend: 'excel', className: 'btn btn-success me-2' },
                    { extend: 'pdf', className: 'btn btn-danger me-2' },
                    { extend: 'print', className: 'btn btn-secondary' }
                ],
                language: {
                    search: "Search:", lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Tidak ada data", zeroRecords: "Tidak ditemukan",
                    paginate: { first: "Pertama", last: "Terakhir", next: "›", previous: "‹" }
                }
            });
        });
        function toggleTheme() {
            const html = document.documentElement;
            const theme = html.getAttribute('data-bs-theme') === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', theme);
            document.querySelector('.theme-toggle').innerHTML =
                theme === 'light' ? '<i class="fa fa-moon me-1"></i> Mode Gelap' : '<i class="fa fa-sun me-1"></i> Mode Terang';
        }
    </script>
</body>
</html>