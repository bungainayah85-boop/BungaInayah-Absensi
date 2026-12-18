<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$query_siswa = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM siswa");
$data_siswa = mysqli_fetch_assoc($query_siswa);
$total_siswa = $data_siswa['total'];

$query_kelas = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM (
        SELECT tingkat, jurusan
        FROM siswa
        GROUP BY tingkat, jurusan
    ) AS daftar_kelas"
);
$data_kelas = mysqli_fetch_assoc($query_kelas);
$total_kelas = $data_kelas['total'];

$query_pengguna = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users");
$data_pengguna = mysqli_fetch_assoc($query_pengguna);
$total_pengguna = $data_pengguna['total'];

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
        DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
        status,
        COUNT(*) AS jumlah
    FROM absensi
    WHERE tanggal >= ? AND tanggal < ?
    GROUP BY DATE_FORMAT(tanggal, '%Y-%m'), status
";

$stmt_tren = mysqli_prepare($koneksi, $sql_tren);

mysqli_stmt_bind_param($stmt_tren, "ss", $awal, $akhir);
mysqli_stmt_execute($stmt_tren);

mysqli_stmt_bind_result(
    $stmt_tren,
    $bulan,
    $status,
    $jumlah
);

while (mysqli_stmt_fetch($stmt_tren)) {
    if (isset($data_tren[$bulan][$status])) {
        $data_tren[$bulan][$status] = (int) $jumlah;
    }
}

mysqli_stmt_close($stmt_tren);

$hadir = [];
$izin = [];
$sakit = [];
$alpa = [];
$belum_dikonfirmasi = [];

foreach ($data_tren as $data) {
    $hadir[] = $data['Hadir'];
    $izin[] = $data['Izin'];
    $sakit[] = $data['Sakit'];
    $alpa[] = $data['Alpa'];
    $belum_dikonfirmasi[] = $data['Belum Dikonfirmasi'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | ABSENKU</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css?v=admin-dashboard-2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="admin-page">

<aside class="sidebar admin-sidebar">
    <div class="brand">
        <img src="../assets/img/logo-isfi.png" alt="Logo SMK ISFI" class="brand-logo">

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

        <a href="siswa.php">
            <span class="menu-icon">♙</span>
            Data Siswa
        </a>

        <a href="kelas.php">
            <span class="menu-icon">▤</span>
            Data Kelas
        </a>

        <a href="pengguna.php">
            <span class="menu-icon">♧</span>
            Data Pengguna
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
            <h2>Dashboard</h2>
            <p class="topbar-subtitle">Ringkasan informasi sistem absensi</p>
        </div>

        <div class="user-info">
            <span class="user-avatar">A</span>
            <div>
                <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></strong>
                <small>Administrator</small>
            </div>
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-content">
            <span class="welcome-label">SISTEM INFORMASI ABSENSI</span>
            <h3>Selamat Datang, Admin!</h3>
            <p>
                Kelola data siswa, kelas, dan pengguna dengan mudah
                melalui sistem ABSENKU SMK ISFI Banjarmasin.
            </p>
        </div>
    </section>

    <section class="section-heading">
        <div>
            <h3>Ringkasan Data</h3>
            <p>Informasi jumlah data yang tersimpan dalam sistem.</p>
        </div>
    </section>

    <section class="cards">

        <div class="card">
            <div class="card-icon student-icon">♙</div>
            <p>Total Data Siswa</p>
            <h3><?= (int) $total_siswa ?></h3>
            <span class="card-note">Siswa terdaftar</span>
        </div>

        <div class="card">
            <div class="card-icon class-icon">▤</div>
            <p>Total Data Kelas</p>
            <h3><?= (int) $total_kelas ?></h3>
            <span class="card-note">Kelompok tingkat dan jurusan</span>
        </div>

        <div class="card">
            <div class="card-icon user-icon">♧</div>
            <p>Total Data Pengguna</p>
            <h3><?= (int) $total_pengguna ?></h3>
            <span class="card-note">Akun yang terdaftar</span>
        </div>

    </section>

    <section class="trend-panel">
        <div class="panel-heading">
            <div>
                <h3>Tren Kehadiran Siswa</h3>
                <p>Rekap jumlah catatan absensi selama enam bulan terakhir.</p>
            </div>
            <span class="period-label">6 Bulan Terakhir</span>
        </div>

        <div class="chart-container">
            <canvas id="grafikKehadiran"></canvas>
        </div>
    </section>

    <section class="panel system-info">
        <div class="info-icon">ℹ</div>
        <div>
            <h3>Informasi Sistem</h3>
            <p>
                Gunakan menu navigasi di sebelah kiri untuk mengelola
                data siswa, melihat kelompok kelas, dan mengatur akun pengguna.
            </p>
        </div>
    </section>

    <footer class="dashboard-footer">
        ABSENKU &copy; <?= date('Y') ?> - SMK ISFI Banjarmasin
    </footer>

</main>

<script>
const labelBulan = <?= json_encode($label_bulan) ?>;

const dataHadir = <?= json_encode($hadir) ?>;
const dataIzin = <?= json_encode($izin) ?>;
const dataSakit = <?= json_encode($sakit) ?>;
const dataAlpa = <?= json_encode($alpa) ?>;
const dataBelum = <?= json_encode($belum_dikonfirmasi) ?>;

const ctx = document.getElementById('grafikKehadiran');

new Chart(ctx, {
    type: 'line',

    data: {
        labels: labelBulan,

        datasets: [
            {
                label: 'Hadir',
                data: dataHadir,
                borderColor: '#2563eb',
                backgroundColor: '#2563eb',
                tension: 0.5,
                cubicInterpolationMode: 'monotone',
                borderWidth: 3,
                pointRadius: 3,
                pointHoverRadius: 6
            },
            {
                label: 'Izin',
                data: dataIzin,
                borderColor: '#60a5fa',
                backgroundColor: '#60a5fa',
                tension: 0.4,
                borderWidth: 2,
                pointRadius: 3
            },
            {
                label: 'Sakit',
                data: dataSakit,
                borderColor: '#93c5fd',
                backgroundColor: '#93c5fd',
                tension: 0.4,
                borderWidth: 2,
                pointRadius: 3
            },
            {
                label: 'Alpa',
                data: dataAlpa,
                borderColor: '#1e40af',
                backgroundColor: '#1e40af',
                tension: 0.4,
                borderWidth: 2,
                pointRadius: 3
            },
            {
                label: 'Belum Dikonfirmasi',
                data: dataBelum,
                borderColor: '#64748b',
                backgroundColor: '#64748b',
                tension: 0.4,
                borderWidth: 2,
                pointRadius: 3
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
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 20,
                    font: {
                        family: 'Arial',
                        size: 11
                    }
                }
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                },
                grid: {
                    color: '#edf1f7'
                },
                title: {
                    display: true,
                    text: 'Jumlah Catatan Absensi'
                }
            },

            x: {
                grid: {
                    display: false
                },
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
