<?php
$koneksi = new mysqli("localhost", "root", "", "sistempernikahan");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$data = [];
$result = $koneksi->query("
    SELECT jn.tanggal_akad, jn.mas_kawin, jn.jam_akad, jn.tempat_nikah, jn.alamat,
            cs.nama_suami, ci.nama_istri
    FROM jadwal_nikah jn
    LEFT JOIN calon_suami cs ON cs.user_id = jn.user_id
    LEFT JOIN calon_istri ci ON ci.user_id = jn.user_id
    WHERE jn.status = 'disetujui'
");

// Tambahkan pengecekan ini untuk menghindari error "fetch_assoc() on bool"
if (!$result) {
    die("Error dalam query SQL: " . $koneksi->error);
}

$today = date('Y-m-d');
$now = strtotime(date('Y-m-d H:i:s'));

while ($row = $result->fetch_assoc()) {
    $jadwalDatetime = strtotime($row['tanggal_akad'].' '.$row['jam_akad']);
    $color = '#66bb6a'; // hijau muda default belum akad
    $status = 'Belum Akad';

    // Logika penentuan status dan warna
    if (date('Y-m-d', $jadwalDatetime) == $today) {
        $color = '#388e3c'; // hijau sedang hari akad
        $status = 'Hari Akad';
    } elseif ($jadwalDatetime < $now) {
        $color = '#1b5e20'; // hijau tua sudah akad
        $status = 'Sudah Akad';
    }

    // Penanganan NULL untuk memastikan semua properti memiliki nilai string
    $nama_suami_display = $row['nama_suami'] ?? 'N/A';
    $nama_istri_display = $row['nama_istri'] ?? 'N/A';
    $mas_kawin_display = $row['mas_kawin'] ?? 'Tidak Ada';
    $jam_akad_display = $row['jam_akad'] ?? 'N/A';
    $tempat_display = $row['tempat_nikah'] ?? 'N/A';
    $alamat_display = $row['alamat'] ?? 'N/A';

    $data[] = [
        'title' => $status,
        'start' => $row['tanggal_akad'],
        'color' => $color,
        'textColor' => '#fff',
        'extendedProps' => [
            'nama_suami' => $nama_suami_display,
            'nama_istri' => $nama_istri_display,
            'mas_kawin' => $mas_kawin_display,
            'jam_akad' => $jam_akad_display,
            'tempat' => $tempat_display,
            'alamat' => $alamat_display
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kalender Pernikahan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css">
    <style>
        /* Light Theme Styles (Keep as is for default) */
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background: #e9f7ef;
            font-family: 'Segoe UI', sans-serif;
            color: #212529; /* Default text color */
        }
        .fixed-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background-color: #14532d;
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: background-color 0.3s ease, color 0.3s ease; /* Add transition */
        }
        .fixed-sidebar .nav-link {
            color: white;
            text-decoration: none;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .fixed-sidebar .nav-link:hover,
        .fixed-sidebar .nav-link.active {
            background-color: #1e3a2f;
        }
        main {
            margin-left: 220px;
            padding: 3rem;
            position: relative;
            transition: margin-left 0.3s ease, background-color 0.3s ease; /* Add transition */
        }
        .theme-toggle {
            position: absolute;
            top: 14px;
            right: 40px;
            z-index: 10;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease; /* Add transition */
        }

        .calendar-card {
            background: linear-gradient(180deg, #e0f7ea, #f8fffa);
            border: 2px solid #81c784;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(148, 236, 217, 0.1);
            padding: 20px;
            margin-top: 30px;
            transition: background 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease; /* Add transition */
        }
        .calendar-header {
            background: linear-gradient(90deg, #2e7d32, #1b5e20);
            color: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.65);
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            margin-top: 20px;
            transition: background 0.3s ease, box-shadow 0.3s ease; /* Add transition */
        }
        .calendar-header i {
            font-size: 2rem;
        }
        .fc-toolbar-title {
            font-size: 1.4rem;
            color: #2e7d32;
            transition: color 0.3s ease; /* Add transition */
        }
        .fc-button-primary {
            background-color: #2e7d32;
            border: none;
            border-radius: 10px;
            color: #fff;
            box-shadow: 0 4px 10px rgba(7, 185, 66, 0.1);
            transition: all 0.3s ease;
        }
        .fc-button-primary:hover {
            background-color: #1b5e20;
        }
        .fc .fc-daygrid-day,
        .fc .fc-col-header-cell {
            background: #f1f8e9;
            border: 1px solid #c8e6c9;
            transition: background 0.3s ease, border-color 0.3s ease, color 0.3s ease; /* Add transition */
        }
        .fc .fc-col-header-cell-cushion {
            color: #1b5e20;
            font-weight: 600;
            transition: color 0.3s ease; /* Add transition */
        }
        .fc .fc-daygrid-day:hover {
            background: #dcedc8;
            cursor: pointer;
        }
        .fc-event {
            border-radius: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .fc-event:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        .fc-list-event-title {
            font-size: 1rem;
            font-weight: 600;
            color: #2e7d32;
            transition: color 0.3s ease; /* Add transition */
        }
        .fc-list-event-time {
            font-size: 0.85rem;
            color: #6c757d; /* Muted color for time */
            transition: color 0.3s ease; /* Add transition */
        }

        /* --- START DARK THEME STYLES --- */
        html[data-bs-theme="dark"] body {
            background: #212529; /* Dark background */
            color: #e2e6ea; /* Light text color */
        }
        html[data-bs-theme="dark"] .fixed-sidebar {
            background-color: #0b0c0f; /* Even darker sidebar */
            border-right: 1px solid #343a40;
            color: #e2e6ea;
        }
        html[data-bs-theme="dark"] .fixed-sidebar .nav-link {
            color: #e2e6ea;
        }
        html[data-bs-theme="dark"] .fixed-sidebar .nav-link:hover,
        html[data-bs-theme="dark"] .fixed-sidebar .nav-link.active {
            background-color: #1a1e22; /* Darker hover/active */
        }
        html[data-bs-theme="dark"] main {
            background: #212529;
        }
        html[data-bs-theme="dark"] .theme-toggle {
            background-color: #343a40;
            color: #e2e6ea;
            border-color: #495057;
        }
        html[data-bs-theme="dark"] .theme-toggle:hover {
            background-color: #495057;
        }

        html[data-bs-theme="dark"] .calendar-card {
            background: #2c3034; /* Darker background for calendar card */
            border: 2px solid #495057; /* Darker border */
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }
        html[data-bs-theme="dark"] .calendar-header {
            background: linear-gradient(90deg, #343a40, #212529); /* Dark gradient for header */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            color: #e2e6ea;
        }
        html[data-bs-theme="dark"] .calendar-header small {
            color: #adb5bd; /* Lighter color for small text */
        }
        html[data-bs-theme="dark"] .fc-toolbar-title {
            color: #e2e6ea; /* Lighter color for title */
        }
        html[data-bs-theme="dark"] .fc-button-primary {
            background-color: #343a40;
            border-color: #495057;
            color: #e2e6ea;
            box-shadow: none;
        }
        html[data-bs-theme="dark"] .fc-button-primary:hover {
            background-color: #495057;
        }
        html[data-bs-theme="dark"] .fc .fc-daygrid-day,
        html[data-bs-theme="dark"] .fc .fc-col-header-cell {
            background: #343a40; /* Darker background for days and headers */
            border: 1px solid #495057; /* Darker border */
            color: #e2e6ea; /* Light text for days */
        }
        html[data-bs-theme="dark"] .fc .fc-col-header-cell-cushion {
            color: #e2e6ea; /* Light text for header text */
        }
        html[data-bs-theme="dark"] .fc .fc-daygrid-day:hover {
            background: #495057; /* Darker hover state */
        }
        html[data-bs-theme="dark"] .fc-event {
            border-color: transparent !important; /* Remove border for better appearance */
            background-color: var(--fc-event-bg-color, #388e3c); /* Use a CSS variable for event background */
        }
        html[data-bs-theme="dark"] .fc-list-event-title {
            color: #81c784; /* Green for event title in dark mode */
        }
        html[data-bs-theme="dark"] .fc-list-event-time {
            color: #adb5bd; /* Lighter muted color for time in dark mode */
        }
        html[data-bs-theme="dark"] .text-muted {
            color: #adb5bd !important; /* Ensure muted text is visible in dark mode */
        }
        html[data-bs-theme="dark"] .fc-popover { /* For event popups if they appear */
            background-color: #343a40;
            border-color: #495057;
            color: #e2e6ea;
        }
        html[data-bs-theme="dark"] .fc-popover .fc-popover-header {
            background-color: #495057;
            color: #e2e6ea;
            border-bottom-color: #5c636a;
        }
        html[data-bs-theme="dark"] .fc-theme-standard td,
        html[data-bs-theme="dark"] .fc-theme-standard th {
            border-color: #495057;
        }
        /* --- END DARK THEME STYLES --- */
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
                    <a class="nav-link px-4 py-2" href="dashboard_admin.php">
                        <i class="fa fa-dashboard me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-4 py-2 dropdown-toggle" data-bs-toggle="collapse" href="#pendaftaranMenu" role="button" aria-expanded="true">
                        <i class="fa fa-folder-open me-2"></i> Pendaftaran
                    </a>
                    <div class="collapse show" id="pendaftaranMenu">
                        <ul class="nav flex-column ms-4">
                            <li class="nav-item">
                                <a class="nav-link px-3 py-2 my-1" href="data_pasangan.php">
                                    <i class="fa fa-users me-2"></i> Data Pasangan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link px-3 py-2 my-1" href="tua_wali_saksi.php">
                                    <i class="fa fa-users me-2"></i> Data Orang Tua & Wali & saksi
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link px-3 py-2 my-1" href="dokumen_nikah.php">
                                    <i class="fa fa-file-alt me-2"></i> Dokumen Pasangan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link px-3 py-2 my-1" href="jadwal&lokasi.php">
                                    <i class="fa fa-calendar-alt me-2"></i> Jadwal & Lokasi
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-4 py-2 active" href="kalender.php">
                        <i class="fa fa-calendar me-2"></i> Kalender
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-4 py-2" href="laporan.php">
                        <i class="fa fa-file me-2"></i> Laporan / Arsip
                    </a>
                </li>
            </ul>
        </div>
        <div class="px-4 mb-3">
            <a class="nav-link fw-bold fs-5" href="logout_admin.php">
                <i class="fa fa-sign-out-alt me-2"></i> Logout
            </a>
        </div>
    </nav>

    <main class="position-relative">
        <button class="btn btn-outline-secondary theme-toggle" onclick="toggleTheme()">
            <i class="fa fa-moon me-1"></i> Mode Gelap
        </button>

        <div class="calendar-header mb-4">
            <i class="fa fa-calendar-alt"></i>
            <div>
                <h2 class="mb-0">Kalender Pernikahan</h2>
                <small>Jadwal akad nikah lengkap dengan pasangan & lokasi</small>
            </div>
        </div>

        <div class="calendar-card">
            <div id="calendar"></div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales-all.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'id',
                height: 'auto',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,listWeek'
                },
                events: <?= json_encode($data); ?>,
                eventDidMount: function(info) {
                    if (info.view.type.includes('list')) {
                        const {nama_suami, nama_istri, mas_kawin, jam_akad, tempat, alamat} = info.event.extendedProps;
                        info.el.querySelector('.fc-list-event-title').innerHTML = `
                            <div>${info.event.title}</div>
                            <div class="text-muted small">
                                👰🤵 ${nama_suami} & ${nama_istri} | 💍 Mas Kawin: ${mas_kawin} | 🕑 ${jam_akad} | 📍 ${tempat} | ${alamat}
                            </div>
                        `;
                    }
                },
                eventClick: function(info) {
                    const {nama_suami, nama_istri, mas_kawin, jam_akad, tempat, alamat} = info.event.extendedProps;
                    alert(
                        "📅 Status: " + info.event.title
                        + "\n👰🤵 Pasangan: " + nama_suami + " & " + nama_istri
                        + "\n💍 Mas Kawin: " + mas_kawin
                        + "\n🕑 Jam: " + jam_akad
                        + "\n📍 Tempat: " + tempat
                        + "\n Alamat: " + alamat
                    );
                },
                // Aktifkan sistem tema Bootstrap untuk FullCalendar
                themeSystem: 'bootstrap5'
            });

            calendar.render();

            // --- START DARK MODE JS ADDITIONS ---
            // Fungsi untuk menerapkan tema FullCalendar berdasarkan tema HTML
            function applyFullCalendarTheme() {
                const currentTheme = document.documentElement.getAttribute('data-bs-theme');
                if (currentTheme === 'dark') {
                    calendarEl.classList.add('fc-theme-dark');
                    calendarEl.classList.remove('fc-theme-light');
                } else {
                    calendarEl.classList.add('fc-theme-light');
                    calendarEl.classList.remove('fc-theme-dark');
                }
                // FullCalendar biasanya otomatis menyesuaikan jika themeSystem diatur.
                // Re-render bisa dilakukan jika ada masalah visual tertentu setelah perubahan tema.
                // calendar.render();
            }

            // Muat tema yang tersimpan dari localStorage saat halaman dimuat
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                document.documentElement.setAttribute('data-bs-theme', savedTheme);
                // Perbarui teks tombol sesuai tema yang dimuat
                document.querySelector('.theme-toggle').innerHTML =
                    savedTheme === 'light'
                        ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                        : '<i class="fa fa-sun me-1"></i> Mode Terang';
                applyFullCalendarTheme(); // Terapkan tema FullCalendar yang sesuai
            } else {
                // Jika belum ada tema tersimpan, atur default ke 'light' dan simpan
                localStorage.setItem('theme', 'light');
                applyFullCalendarTheme(); // Terapkan tema light untuk FullCalendar
            }
            // --- END DARK MODE JS ADDITIONS ---
        });

        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme); // Simpan tema ke localStorage

            // Perbarui teks dan ikon tombol
            document.querySelector('.theme-toggle').innerHTML =
                newTheme === 'light'
                    ? '<i class="fa fa-moon me-1"></i> Mode Gelap'
                    : '<i class="fa fa-sun me-1"></i> Mode Terang';

            // --- START DARK MODE JS ADDITIONS FOR TOGGLE ---
            // Re-apply FullCalendar theme styles
            const calendarEl = document.getElementById('calendar');
            if (calendarEl) { // Pastikan elemen kalender ada
                if (newTheme === 'dark') {
                    calendarEl.classList.add('fc-theme-dark');
                    calendarEl.classList.remove('fc-theme-light');
                } else {
                    calendarEl.classList.add('fc-theme-light');
                    calendarEl.classList.remove('fc-theme-dark');
                }
                // Memanggil render() setelah mengganti kelas mungkin tidak selalu diperlukan
                // jika Bootstrap 5 themeSystem sudah efektif, tapi bisa membantu.
                // const calendar = FullCalendar.getCalendars()[0];
                // if (calendar) calendar.render();
            }
            // --- END DARK MODE JS ADDITIONS FOR TOGGLE ---
        }
    </script>
</body>
</html>