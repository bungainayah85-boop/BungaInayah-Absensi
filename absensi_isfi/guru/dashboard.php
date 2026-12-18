<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}

date_default_timezone_set('Asia/Makassar');
$tanggal_hari_ini = date('Y-m-d');

$query_siswa = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM siswa"
);

$data_siswa = mysqli_fetch_assoc($query_siswa);
$total_siswa = (int) $data_siswa['total'];

$stmt_hadir = $koneksi->prepare("
    SELECT COUNT(*)
    FROM absensi
    WHERE tanggal = ? AND status = 'Hadir'
");

$stmt_hadir->bind_param("s", $tanggal_hari_ini);
$stmt_hadir->execute();
$stmt_hadir->bind_result($total_hadir);
$stmt_hadir->fetch();
$stmt_hadir->close();

$stmt_tidak_hadir = $koneksi->prepare("
    SELECT COUNT(*)
    FROM absensi
    WHERE tanggal = ?
    AND status IN ('Izin', 'Sakit', 'Alpa')
");

$stmt_tidak_hadir->bind_param("s", $tanggal_hari_ini);
$stmt_tidak_hadir->execute();
$stmt_tidak_hadir->bind_result($total_tidak_hadir);
$stmt_tidak_hadir->fetch();
$stmt_tidak_hadir->close();

$daftar_tingkat = ['X', 'XI', 'XII'];

$daftar_jurusan = [
    'TKKR',
    'RPL',
    'DKV',
    'Keperawatan',
    'Farmasi A',
    'Farmasi B',
    'Farmasi C'
];

$tingkat = $_GET['tingkat'] ?? '';
$jurusan = $_GET['jurusan'] ?? '';

if (!in_array($tingkat, ['', 'X', 'XI', 'XII'], true)) {
    $tingkat = '';
}

if (!in_array($jurusan, array_merge([''], $daftar_jurusan), true)) {
    $jurusan = '';
}

$tanggal_awal = new DateTime('first day of this month');
$tanggal_awal->modify('-5 months');

$tanggal_akhir = new DateTime('first day of next month');

$awal = $tanggal_awal->format('Y-m-d');
$akhir = $tanggal_akhir->format('Y-m-d');

$nama_bulan = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

$label_bulan = [];
$data_tren = [];

$periode = clone $tanggal_awal;

for ($i = 0; $i < 6; $i++) {
    $key = $periode->format('Y-m');

    $label_bulan[] = $nama_bulan[(int) $periode->format('n')]
        . ' ' . $periode->format('Y');

    $data_tren[$key] = [
        'Hadir' => 0,
        'Izin' => 0,
        'Sakit' => 0,
        'Alpa' => 0,
        'Belum Dikonfirmasi' => 0
    ];

    $periode->modify('+1 month');
}

$sql_tren = "
    SELECT
        DATE_FORMAT(a.tanggal, '%Y-%m') AS bulan,
        a.status,
        COUNT(*) AS jumlah
    FROM absensi a
    INNER JOIN siswa s ON a.siswa_id = s.id
    WHERE a.tanggal >= ?
      AND a.tanggal < ?
      AND (? = '' OR s.tingkat = ?)
      AND (? = '' OR s.jurusan = ?)
    GROUP BY DATE_FORMAT(a.tanggal, '%Y-%m'), a.status
";

$stmt_tren = $koneksi->prepare($sql_tren);

$stmt_tren->bind_param(
    "ssssss",
    $awal,
    $akhir,
    $tingkat,
    $tingkat,
    $jurusan,
    $jurusan
);

$stmt_tren->execute();

$stmt_tren->bind_result(
    $bulan,
    $status,
    $jumlah
);

while ($stmt_tren->fetch()) {
    if (isset($data_tren[$bulan][$status])) {
        $data_tren[$bulan][$status] = (int) $jumlah;
    }
}

$stmt_tren->close();

$hadir = [];
$izin = [];
$sakit = [];
$alpa = [];
$belum = [];

foreach ($data_tren as $data) {
    $hadir[] = $data['Hadir'];
    $izin[] = $data['Izin'];
    $sakit[] = $data['Sakit'];
    $alpa[] = $data['Alpa'];
    $belum[] = $data['Belum Dikonfirmasi'];
}

$nama_guru = htmlspecialchars($_SESSION['nama'] ?? 'Guru');
$inisial_guru = strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Guru | ABSENKU</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=guru-dashboard-1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .filter-tren {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
            margin: 20px 0 24px;
        }

        .filter-tren label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            color: #475569;
        }

        .filter-tren select {
            padding: 11px 13px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            min-width: 160px;
            background: white;
            font-size: 13px;
            color: #43536a;
            outline: none;
        }

        .filter-tren select:focus {
            border-color: #2875ca;
            box-shadow: 0 0 0 3px rgba(40, 117, 202, .10);
        }

        .filter-tren button,
        .filter-reset {
            padding: 11px 17px;
            border: none;
            border-radius: 8px;
            background: #1554a5;
            color: white;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            transition: .2s;
        }

        .filter-tren button:hover {
            background: #104583;
        }

        .filter-reset {
            background: #e9edf4;
            color: #40516a;
        }

        .filter-reset:hover {
            background: #dce3ed;
        }

        .card-hadir .card-icon {
            background: #e5f7f4;
            color: #0d9488;
        }

        .card-tidak-hadir .card-icon {
            background: #fff0f0;
            color: #dc5555;
        }

        .card-siswa .card-icon {
            background: #e9f1ff;
            color: #2563eb;
        }

        @media (max-width: 600px) {
            .filter-tren {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-tren select {
                width: 100%;
            }

            .filter-tren button,
            .filter-reset {
                text-align: center;
            }
        }
    </style>
</head>

<body class="teacher-page">

<aside class="sidebar teacher-sidebar">

    <div class="brand">
        <img
            src="../assets/img/logo-isfi.png"
            alt="Logo SMK ISFI"
            class="brand-logo"
        >

        <div class="brand-text">
            <h2>ABSENKU</h2>
            <p>SMK ISFI Banjarmasin</p>
        </div>
    </div>

    <nav class="menu">

        <a href="dashboard.php" class="active">
            <span class="menu-icon">⌂</span>
            Dashboard
        </a>

        <a href="rekap.php">
            <span class="menu-icon">▤</span>
            Rekap Kehadiran
        </a>

        <a href="riwayat.php">
            <span class="menu-icon">◷</span>
            Riwayat Absensi
        </a>

    </nav>

    <div class="logout">
        <a href="../logout.php">
            <span class="menu-icon">↪</span>
            Keluar
        </a>
    </div>

</aside>

<main class="main">

    <header class="topbar">

        <div>
            <h2>Dashboard Guru</h2>
            <p class="topbar-subtitle">
                Ringkasan informasi kehadiran siswa
            </p>
        </div>

        <div class="user-info">

            <div class="user-avatar">
                <?= htmlspecialchars($inisial_guru) ?>
            </div>

            <div>
                <strong><?= $nama_guru ?></strong>
                <small>Guru</small>
            </div>

        </div>

    </header>

    <section class="welcome">

        <div class="welcome-content">

            <span class="welcome-label">
                SISTEM INFORMASI ABSENSI
            </span>

            <h3>Selamat Datang, Guru!</h3>

            <p>
                Pantau informasi kehadiran dan perkembangan
                absensi siswa dengan mudah melalui sistem
                ABSENKU SMK ISFI Banjarmasin.
            </p>

        </div>

    </section>

    <div class="section-heading">
        <h3>Ringkasan Kehadiran</h3>
        <p>Informasi jumlah siswa dan kehadiran hari ini.</p>
    </div>

    <section class="cards">

        <div class="card card-siswa">

            <div class="card-icon student-icon">
                ♙
            </div>

            <p>Total Siswa</p>

            <h3><?= $total_siswa ?></h3>

            <span class="card-note">
                Seluruh siswa terdaftar
            </span>

        </div>

        <div class="card card-hadir">

            <div class="card-icon">
                ✓
            </div>

            <p>Hadir Hari Ini</p>

            <h3><?= (int) $total_hadir ?></h3>

            <span class="card-note">
                Siswa dengan status hadir
            </span>

        </div>

        <div class="card card-tidak-hadir">

            <div class="card-icon">
                !
            </div>

            <p>Tidak Hadir Hari Ini</p>

            <h3><?= (int) $total_tidak_hadir ?></h3>

            <span class="card-note">
                Izin, sakit, dan alpa
            </span>

        </div>

    </section>

    <section class="trend-panel">

        <div class="panel-heading">

            <div>
                <h3>Tren Kehadiran Siswa</h3>

                <p>
                    Pantau perkembangan catatan kehadiran
                    selama 6 bulan terakhir.
                </p>
            </div>

            <span class="period-label">
                6 Bulan Terakhir
            </span>

        </div>

        <form method="GET" class="filter-tren">

            <div>
                <label for="tingkat">Tingkat Kelas</label>

                <select name="tingkat" id="tingkat">

                    <option value="">Semua Tingkat</option>

                    <?php foreach ($daftar_tingkat as $item): ?>

                        <option
                            value="<?= htmlspecialchars($item) ?>"
                            <?= $tingkat === $item ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($item) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="jurusan">Jurusan</label>

                <select name="jurusan" id="jurusan">

                    <option value="">Semua Jurusan</option>

                    <?php foreach ($daftar_jurusan as $item): ?>

                        <option
                            value="<?= htmlspecialchars($item) ?>"
                            <?= $jurusan === $item ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($item) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit">
                Tampilkan
            </button>

            <a href="dashboard.php" class="filter-reset">
                Reset
            </a>

        </form>

        <div class="chart-container">
            <canvas id="grafikKehadiran"></canvas>
        </div>

    </section>

    <section class="panel">

        <div class="system-info">

            <div class="info-icon">i</div>

            <div>
                <h3>Informasi Kehadiran</h3>

                <p>
                    Gunakan menu Rekap Kehadiran untuk melihat
                    ringkasan kehadiran siswa, serta menu
                    Riwayat Absensi untuk melihat catatan
                    kehadiran berdasarkan tanggal.
                </p>
            </div>

        </div>

    </section>

    <footer class="dashboard-footer">
        &copy; <?= date('Y') ?> ABSENKU - SMK ISFI Banjarmasin
    </footer>

</main>

<script>
const labelBulan = <?= json_encode($label_bulan) ?>;

const dataHadir = <?= json_encode($hadir) ?>;
const dataIzin = <?= json_encode($izin) ?>;
const dataSakit = <?= json_encode($sakit) ?>;
const dataAlpa = <?= json_encode($alpa) ?>;
const dataBelum = <?= json_encode($belum) ?>;

Chart.defaults.font.family = 'Inter, "Segoe UI", sans-serif';

new Chart(document.getElementById('grafikKehadiran'), {

    type: 'line',

    data: {
        labels: labelBulan,

        datasets: [
            {
                label: 'Hadir',
                data: dataHadir,
                borderColor: '#159b85',
                backgroundColor: '#159b85',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            },
            {
                label: 'Izin',
                data: dataIzin,
                borderColor: '#3182ce',
                backgroundColor: '#3182ce',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            },
            {
                label: 'Sakit',
                data: dataSakit,
                borderColor: '#d69e2e',
                backgroundColor: '#d69e2e',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            },
            {
                label: 'Alpa',
                data: dataAlpa,
                borderColor: '#dc5f64',
                backgroundColor: '#dc5f64',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            },
            {
                label: 'Belum Dikonfirmasi',
                data: dataBelum,
                borderColor: '#647b8b',
                backgroundColor: '#647b8b',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        interaction: {
            intersect: false,
            mode: 'index'
        },

        plugins: {
            legend: {
                position: 'bottom'
            }
        },

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                },

                title: {
                    display: true,
                    text: 'Jumlah Catatan Absensi'
                }
            },

            x: {
                title: {
                    display: true,
                    text: 'Bulan'
                }
            }
        }
    }

});
</script>

</body>
</html>

